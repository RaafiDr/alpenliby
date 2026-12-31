<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReturnStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BookCopy;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Services\DueDateCalculator;
use App\Services\LoanService;
use App\Services\MemberNotifier;
use App\Services\RenewalService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function __construct(
        private readonly LoanService $loanService,
        private readonly DueDateCalculator $dueDateCalculator,
        private readonly RenewalService $renewalService,
        private readonly MemberNotifier $memberNotifier,
    ) {}

    /**
     * Display active, due-soon (H-2), overdue, or all loan items.
     */
    public function index(Request $request): View
    {
        $filter = $request->string('filter', 'active')->value();
        $search = $request->string('search')->trim()->value();
        $dueReminderDays = max(1, (int) (LibrarySetting::getValue('due_reminder_days', '2') ?? '2'));
        $whatsappGatewayConfigured = trim((string) (LibrarySetting::getValue('whatsapp_api_token', '') ?? '')) !== '';

        $items = LoanItem::query()
            ->with(['loan.member.memberType', 'copy.book'])
            ->when($filter === 'active', fn ($q) => $q->where('return_status', ReturnStatus::Dipinjam->value))
            ->when(
                $filter === 'due_soon',
                fn ($q) => $q->where('return_status', ReturnStatus::Dipinjam->value)
                    ->whereBetween('due_date', [today()->toDateString(), today()->addDays($dueReminderDays)->toDateString()]),
            )
            ->when($filter === 'overdue', fn ($q) => $q->where('return_status', ReturnStatus::Dipinjam->value)->whereDate('due_date', '<', today()))
            ->when($filter === 'returned', fn ($q) => $q->where('return_status', '!=', ReturnStatus::Dipinjam->value))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->whereHas('copy', fn ($cq) => $cq->where('barcode', 'like', "%{$search}%"))
                        ->orWhereHas('copy.book', fn ($bq) => $bq->where('title', 'like', "%{$search}%"))
                        ->orWhereHas('loan.member', fn ($mq) => $mq->where('name', 'like', "%{$search}%")->orWhere('member_code', 'like', "%{$search}%"));
                });
            })
            ->when(
                $filter === 'returned',
                fn ($q) => $q->orderByDesc('returned_at')->orderByDesc('id'),
                fn ($q) => $q->orderBy('due_date'),
            )
            ->paginate(20)
            ->withQueryString();

        return view('admin.loans.index', [
            'items' => $items,
            'filter' => $filter,
            'search' => $search,
            'dueReminderDays' => $dueReminderDays,
            'whatsappGatewayConfigured' => $whatsappGatewayConfigured,
        ]);
    }

    /**
     * Show the borrowing circulation desk form.
     */
    public function create(Request $request): View
    {
        $selectedMember = null;
        $previewDueDate = null;
        $activeSanctions = collect();

        if ($request->filled('member_id')) {
            $selectedMember = Member::query()->with('memberType')->find($request->integer('member_id'));

            if ($selectedMember !== null) {
                $previewDueDate = $this->dueDateCalculator->calculate(today(), $selectedMember->memberType->loan_days);
                $activeSanctions = $selectedMember->activeSanctions()
                    ->orderByDesc('start_date')
                    ->get();
            }
        }

        return view('admin.loans.create', [
            'selectedMember' => $selectedMember,
            'previewDueDate' => $previewDueDate,
            'activeSanctions' => $activeSanctions,
        ]);
    }

    /**
     * Store a new loan transaction via LoanService.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'member_code' => ['required', 'string'],
            'copy_codes' => ['required', 'array', 'min:1'],
            'copy_codes.*' => ['required', 'string'],
        ]);

        $memberCode = trim($validated['member_code']);
        $member = Member::query()
            ->with('memberType')
            ->where('member_code', $memberCode)
            ->orWhere('qr_token', $memberCode)
            ->first();

        if ($member === null) {
            return back()->withInput()->withErrors(['member_code' => 'Anggota tidak ditemukan.']);
        }

        $copyIds = [];
        foreach ($validated['copy_codes'] as $rawCode) {
            $trimmed = trim($rawCode);

            if ($trimmed === '') {
                continue;
            }

            $copy = BookCopy::query()
                ->where('barcode', $trimmed)
                ->orWhere('qr_token', $trimmed)
                ->first();

            if ($copy === null) {
                return back()->withInput()->withErrors(['copy_codes' => "Eksemplar dengan kode {$trimmed} tidak ditemukan."]);
            }

            $copyIds[] = $copy->id;
        }

        try {
            $loan = $this->loanService->borrow($member, $copyIds, $request->user());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['loan' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.loans.show', $loan)
            ->with('status', "Transaksi peminjaman #{$loan->id} berhasil disimpan.");
    }

    /**
     * Renew an active loan item.
     */
    public function renew(Request $request, LoanItem $item): RedirectResponse
    {
        try {
            $renewed = $this->renewalService->renew($item, $request->user());
        } catch (DomainException $exception) {
            return back()->withErrors(['renew' => $exception->getMessage()]);
        }

        return back()->with(
            'status',
            "Perpanjangan berhasil. Jatuh tempo baru: {$renewed->due_date?->format('d/m/Y')}.",
        );
    }

    /**
     * Send an immediate due-date reminder via WhatsApp Gateway for an active loan item.
     */
    public function sendWhatsappReminder(LoanItem $item): RedirectResponse
    {
        $item->load(['loan.member', 'copy.book']);
        $member = $item->loan?->member;

        if ($member === null || ! $item->isActive()) {
            return back()->withErrors(['whatsapp' => 'Item pinjaman sudah tidak aktif atau data anggota tidak ditemukan.']);
        }

        $bookTitle = $item->copy?->book?->title ?? $item->copy?->barcode ?? '-';
        $daysLeft = (int) today()->diffInDays($item->due_date, false);
        $message = MemberNotifier::buildDueReminderMessage($member, $bookTitle, $item->due_date, $daysLeft);

        if (! $this->memberNotifier->sendWhatsapp($member, 'Pengingat Jatuh Tempo', $message)) {
            return back()->withErrors(['whatsapp' => 'Gagal mengirim WA otomatis. Pastikan nomor WA anggota terisi dan API Token WhatsApp Gateway di Pengaturan sudah valid.']);
        }

        ActivityLog::record('reminder.whatsapp_sent', "Mengirim pengingat WA jatuh tempo ke {$member->name} ({$member->member_code}).");

        return back()->with('status', "Pengingat WhatsApp berhasil dikirim ke {$member->name}.");
    }

    /**
     * Display details and receipt link for a loan transaction.
     */
    public function show(Loan $loan): View
    {
        $loan->load(['member.memberType', 'user', 'items.copy.book', 'items.fines']);

        return view('admin.loans.show', [
            'loan' => $loan,
            'activeSanctions' => $loan->member?->activeSanctions()
                ->orderByDesc('start_date')
                ->get() ?? collect(),
        ]);
    }

    /**
     * Generate a PDF borrowing receipt for the given loan.
     */
    public function receiptPdf(Loan $loan): Response
    {
        $loan->load(['member.memberType', 'user', 'items.copy.book']);

        $pdf = Pdf::loadView('pdf.loan-receipt', [
            'loan' => $loan,
        ])->setPaper('a5', 'portrait');

        return $pdf->stream("bukti-pinjam-{$loan->id}.pdf");
    }
}
