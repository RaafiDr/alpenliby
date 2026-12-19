<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookCopy;
use App\Models\Member;
use App\Services\DueDateCalculator;
use App\Services\LoanService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GroupLoanController extends Controller
{
    public function __construct(
        private readonly LoanService $loanService,
        private readonly DueDateCalculator $dueDateCalculator,
    ) {}

    /**
     * Display the list of group members that can borrow in bulk.
     */
    public function index(): View
    {
        $members = Member::query()
            ->with('memberType')
            ->where('is_group', true)
            ->orderBy('name')
            ->get();

        return view('admin.group-loans.index', [
            'members' => $members,
        ]);
    }

    /**
     * Show the bulk borrowing desk for a class or group member.
     */
    public function create(Request $request): View
    {
        $selectedMember = null;
        $previewDueDate = null;
        $activeSanctions = collect();

        if ($request->filled('member_id')) {
            $selectedMember = Member::query()->with('memberType')->find($request->integer('member_id'));

            if ($selectedMember !== null && $selectedMember->memberType !== null) {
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
            'storeRoute' => route('admin.group-loans.store'),
            'pageHeading' => 'Peminjaman Kelompok / Massal',
            'groupMode' => true,
        ]);
    }

    /**
     * Store one bulk loan transaction with many copies.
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
            return back()->withInput()->withErrors(['member_code' => 'Anggota kelompok tidak ditemukan.']);
        }

        if (! $member->is_group) {
            return back()->withInput()->withErrors(['member_code' => 'Anggota ini bukan anggota kelompok. Gunakan layar peminjaman reguler.']);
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
            ->with('status', "Peminjaman kelompok #{$loan->id} berhasil disimpan (".count($loan->items).' buku).');
    }
}
