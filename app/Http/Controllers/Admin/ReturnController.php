<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReturnStatus;
use App\Http\Controllers\Controller;
use App\Models\BookCopy;
use App\Models\LoanItem;
use App\Services\FineCalculator;
use App\Services\ReturnService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReturnController extends Controller
{
    public function __construct(
        private readonly ReturnService $returnService,
        private readonly FineCalculator $fineCalculator,
    ) {}

    /**
     * Show the return processing desk and optional scanned copy lookup.
     */
    public function create(Request $request): View
    {
        $code = trim((string) $request->query('code', ''));
        $activeItem = null;
        $estimate = null;
        $lookupError = null;
        $activeSanctions = collect();

        if ($code !== '') {
            $copy = BookCopy::query()
                ->with(['book', 'activeLoanItem.loan.member.memberType'])
                ->where('barcode', $code)
                ->orWhere('qr_token', $code)
                ->first();

            if ($copy === null) {
                $lookupError = "Eksemplar dengan kode {$code} tidak ditemukan.";
            } elseif ($copy->activeLoanItem === null) {
                $lookupError = "Eksemplar {$copy->barcode} sedang tidak berstatus dipinjam.";
            } else {
                $activeItem = $copy->activeLoanItem;
                $activeItem->setRelation('copy', $copy);
                $estimate = $this->fineCalculator->calculateLateFine($activeItem, today());
                $activeSanctions = $activeItem->loan->member?->activeSanctions()
                    ->orderByDesc('start_date')
                    ->get() ?? collect();
            }
        }

        $recentReturns = LoanItem::query()
            ->with(['loan.member', 'copy.book', 'fines'])
            ->where('return_status', '!=', ReturnStatus::Dipinjam->value)
            ->orderByDesc('returned_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('admin.returns.create', [
            'code' => $code,
            'activeItem' => $activeItem,
            'estimate' => $estimate,
            'lookupError' => $lookupError,
            'activeSanctions' => $activeSanctions,
            'recentReturns' => $recentReturns,
        ]);
    }

    /**
     * Process a book copy return transaction.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'loan_item_id' => ['required', 'integer', 'exists:loan_items,id'],
            'return_status' => ['required', Rule::in([
                ReturnStatus::Kembali->value,
                ReturnStatus::Rusak->value,
                ReturnStatus::Hilang->value,
            ])],
            'fee_amount' => ['nullable', 'numeric', 'min:0'],
            'pay_now' => ['sometimes', 'boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $item = LoanItem::query()->findOrFail($validated['loan_item_id']);
        $conditionStatus = ReturnStatus::from($validated['return_status']);

        try {
            $result = $this->returnService->returnItem(
                $item,
                $request->user(),
                $conditionStatus,
                today(),
                (float) ($validated['fee_amount'] ?? 0),
                $request->boolean('pay_now'),
                $validated['note'] ?? null,
            );
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['return' => $exception->getMessage()]);
        }

        $fine = $result['fine'];
        $reservation = $result['reservation'];
        $message = 'Pengembalian buku berhasil diproses.';

        if ($fine !== null) {
            $formatted = number_format((float) $fine->amount, 0, ',', '.');
            $message .= " Denda tercatat: Rp{$formatted} ({$fine->status->label()}).";
        }

        if ($reservation !== null) {
            $message .= " Eksemplar ditahan untuk reservasi #{$reservation->id} ({$reservation->member?->name}) sampai {$reservation->hold_until?->format('d/m/Y')}.";
        }

        return redirect()
            ->route('admin.returns.create')
            ->with('status', $message);
    }
}
