<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CopyLocation;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Member;
use App\Services\DueDateCalculator;
use App\Services\FineCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LookupController extends Controller
{
    public function __construct(
        private readonly DueDateCalculator $dueDateCalculator,
        private readonly FineCalculator $fineCalculator,
    ) {}

    /**
     * Show the scan/lookup desk, or smartly redirect topbar searches directly to matching books or members.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $query = trim((string) $request->query('code', ''));

        if ($query !== '') {
            $extractedToken = $this->extractQrToken($query);

            $copy = BookCopy::query()
                ->where('location', '!=', CopyLocation::Dihapus->value)
                ->where(function ($q) use ($query, $extractedToken): void {
                    $q->where('barcode', $query)
                        ->orWhere('qr_token', $extractedToken);
                })
                ->first();

            if ($copy !== null) {
                return redirect()->route('admin.books.show', $copy->book_id);
            }

            $member = Member::query()
                ->where(function ($q) use ($query, $extractedToken): void {
                    $q->where('member_code', $query)
                        ->orWhere('qr_token', $extractedToken);
                })
                ->first();

            if ($member !== null) {
                return redirect()->route('admin.members.show', $member);
            }

            $hasMatchingBook = Book::query()
                ->where(function ($q) use ($query): void {
                    $q->where('title', 'like', "%{$query}%")
                        ->orWhere('author', 'like', "%{$query}%")
                        ->orWhere('isbn', 'like', "%{$query}%")
                        ->orWhere('inventory_number', 'like', "%{$query}%");
                })
                ->exists();

            if ($hasMatchingBook) {
                return redirect()->route('admin.books.index', ['search' => $query]);
            }

            $hasMatchingMember = Member::query()
                ->where(function ($q) use ($query): void {
                    $q->where('name', 'like', "%{$query}%")
                        ->orWhere('member_code', 'like', "%{$query}%")
                        ->orWhere('id_number', 'like', "%{$query}%");
                })
                ->exists();

            if ($hasMatchingMember) {
                return redirect()->route('admin.members.index', ['search' => $query]);
            }

            return redirect()->route('admin.books.index', ['search' => $query]);
        }

        return view('admin.lookup.index');
    }

    /**
     * Look up a book copy or member by primary code (barcode/member_code) or qr_token.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $code = trim((string) $request->query('code', ''));
        $scope = (string) $request->query('scope', 'all');

        if ($code === '') {
            return response()->json(['message' => 'Kode scan tidak boleh kosong.'], 422);
        }

        $extractedToken = $this->extractQrToken($code);

        if ($scope === 'all' || $scope === 'copy') {
            $copy = BookCopy::query()
                ->with(['book.category', 'shelf', 'activeLoanItem.loan.member.memberType'])
                ->where('location', '!=', CopyLocation::Dihapus->value)
                ->where(function ($query) use ($code, $extractedToken): void {
                    $query->where('barcode', $code)
                        ->orWhere('qr_token', $extractedToken);
                })
                ->first();

            if ($copy !== null) {
                $activeLoanPayload = null;

                if ($copy->activeLoanItem !== null) {
                    $copy->activeLoanItem->setRelation('copy', $copy);
                    $estimate = $this->fineCalculator->calculateLateFine($copy->activeLoanItem, today());

                    $activeLoanPayload = [
                        'loan_item_id' => $copy->activeLoanItem->id,
                        'member_name' => $copy->activeLoanItem->loan?->member?->name,
                        'member_code' => $copy->activeLoanItem->loan?->member?->member_code,
                        'due_date' => $copy->activeLoanItem->due_date?->toDateString(),
                        'estimated_late_days' => $estimate['late_days'],
                        'estimated_fine' => $estimate['amount'],
                    ];
                }

                return response()->json([
                    'type' => 'copy',
                    'data' => [
                        'id' => $copy->id,
                        'barcode' => $copy->barcode,
                        'qr_token' => $copy->qr_token,
                        'status' => $copy->status?->value,
                        'status_label' => $copy->status?->label(),
                        'location' => $copy->location?->value,
                        'location_label' => $copy->location?->label(),
                        'condition' => $copy->condition_?->value,
                        'book' => [
                            'id' => $copy->book?->id,
                            'title' => $copy->book?->title,
                            'author' => $copy->book?->author,
                            'isbn' => $copy->book?->isbn,
                            'price' => $copy->book?->price,
                            'is_reference' => $copy->book?->category?->is_reference ?? false,
                        ],
                        'shelf' => $copy->shelf ? [
                            'id' => $copy->shelf->id,
                            'code' => $copy->shelf->code,
                            'name' => $copy->shelf->name,
                        ] : null,
                        'active_loan' => $activeLoanPayload,
                    ],
                ]);
            }
        }

        if ($scope === 'all' || $scope === 'member') {
            $member = Member::query()
                ->with('memberType')
                ->where(function ($query) use ($code, $extractedToken): void {
                    $query->where('member_code', $code)
                        ->orWhere('qr_token', $extractedToken);
                })
                ->first();

            if ($member !== null) {
                $estimatedDueDate = $this->dueDateCalculator->calculate(today(), $member->memberType->loan_days);

                return response()->json([
                    'type' => 'member',
                    'data' => [
                        'id' => $member->id,
                        'member_code' => $member->member_code,
                        'qr_token' => $member->qr_token,
                        'name' => $member->name,
                        'status' => $member->status?->value,
                        'status_label' => $member->status?->label(),
                        'expired_at' => $member->expired_at?->toDateString(),
                        'is_expired' => $member->isExpired(),
                        'member_type' => $member->memberType?->name,
                        'max_loans' => $member->memberType?->max_loans,
                        'active_loans_count' => $member->activeLoanCount(),
                        'unpaid_fines_total' => $member->unpaidFinesTotal(),
                        'estimated_due_date' => $estimatedDueDate->format('d/m/Y'),
                        'suspended_until' => $member->suspended_until?->toDateString(),
                        'active_sanctions' => $member->activeSanctions()
                            ->orderByDesc('start_date')
                            ->get()
                            ->map(fn ($sanction): array => [
                                'id' => $sanction->id,
                                'type' => $sanction->type?->value,
                                'type_label' => $sanction->type?->label(),
                                'reason' => $sanction->reason,
                                'end_date' => $sanction->end_date?->toDateString(),
                            ])
                            ->values(),
                    ],
                ]);
            }
        }

        return response()->json(['message' => 'Data buku atau anggota tidak ditemukan atau sudah dihapus.'], 404);
    }

    /**
     * Extract the QR token if the scanned payload is a /c/{token} or /m/{token} URL.
     */
    private function extractQrToken(string $rawCode): string
    {
        if (preg_match('#/(?:c|m)/([A-Za-z0-9_-]+)$#', $rawCode, $matches) === 1) {
            return $matches[1];
        }

        return $rawCode;
    }
}
