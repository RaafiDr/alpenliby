<?php

namespace App\Http\Controllers\Portal;

use App\Enums\FineStatus;
use App\Enums\ReturnStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\Reservation;
use App\Services\CodeGenerator;
use App\Services\PurchaseRequestService;
use App\Services\RenewalService;
use App\Services\ReservationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function __construct(
        private readonly RenewalService $renewalService,
        private readonly ReservationService $reservationService,
        private readonly PurchaseRequestService $purchaseRequestService,
        private readonly CodeGenerator $codeGenerator,
    ) {}

    /**
     * Display the member portal summary dashboard.
     */
    public function dashboard(Request $request): View
    {
        $member = $this->resolveMember($request);

        if ($member === null) {
            return view('portal.dashboard', ['member' => null]);
        }

        $activeLoans = $member->loanItems()
            ->with('copy.book')
            ->where('return_status', ReturnStatus::Dipinjam->value)
            ->orderBy('due_date')
            ->get();

        $activeReservations = $member->reservations()
            ->with('book')
            ->active()
            ->orderBy('reserved_at')
            ->get();

        $activeSanctions = $member->activeSanctions()
            ->orderByDesc('start_date')
            ->get();

        $totalLoansCount = $member->loanItems()->count();
        $returnedLoansCount = $member->loanItems()
            ->where('return_status', '!=', ReturnStatus::Dipinjam->value)
            ->count();
        $recentHistory = $member->loanItems()
            ->with(['loan', 'copy.book'])
            ->latest('id')
            ->limit(5)
            ->get();

        return view('portal.dashboard', [
            'member' => $member,
            'activeLoans' => $activeLoans,
            'activeReservations' => $activeReservations,
            'activeSanctions' => $activeSanctions,
            'unpaidFinesTotal' => $member->unpaidFinesTotal(),
            'totalLoansCount' => $totalLoansCount,
            'returnedLoansCount' => $returnedLoansCount,
            'visitsCount' => $member->visits()->count(),
            'recentHistory' => $recentHistory,
        ]);
    }

    /**
     * Display the member catalog search with reserve action when copies are unavailable.
     */
    public function catalog(Request $request): View
    {
        $startedAt = microtime(true);
        $member = $this->resolveMember($request);
        $search = $request->string('q')->trim()->value();
        $categoryId = $request->integer('category_id');
        $sort = $request->string('sort')->trim()->value() === 'terbaru' ? 'terbaru' : 'judul';

        $books = Book::query()
            ->with('category')
            ->withCount(['copies', 'availableCopies'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%")
                        ->orWhere('call_number', 'like', "%{$search}%")
                        ->orWhere('publisher', 'like', "%{$search}%");
                });
            })
            ->when($categoryId > 0, fn ($query) => $query->where('category_id', $categoryId))
            ->when(
                $sort === 'terbaru',
                fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'),
                fn ($query) => $query->orderBy('title'),
            )
            ->paginate(12)
            ->withQueryString();

        $searchDuration = max(0.0, microtime(true) - $startedAt);

        $activeReservedBookIds = $member !== null
            ? $member->reservations()->active()->pluck('book_id')->all()
            : [];

        return view('portal.catalog', [
            'member' => $member,
            'books' => $books,
            'categories' => Category::query()->orderBy('name')->get(),
            'search' => $search,
            'searchDuration' => $searchDuration,
            'selectedCategoryId' => $categoryId,
            'sort' => $sort,
            'activeReservedBookIds' => $activeReservedBookIds,
        ]);
    }

    /**
     * Display active loans, loan history, and fines for the authenticated member.
     */
    public function loans(Request $request): View
    {
        $member = $this->resolveMember($request);

        if ($member === null) {
            return view('portal.loans', ['member' => null]);
        }

        $activeLoans = $member->loanItems()
            ->with(['loan', 'copy.book'])
            ->where('return_status', ReturnStatus::Dipinjam->value)
            ->orderBy('due_date')
            ->get();

        $loanHistory = $member->loanItems()
            ->with(['loan', 'copy.book'])
            ->where('return_status', '!=', ReturnStatus::Dipinjam->value)
            ->orderByDesc('returned_at')
            ->limit(25)
            ->get();

        $fines = $member->fines()
            ->with('loanItem.copy.book')
            ->orderByDesc('id')
            ->get();

        return view('portal.loans', [
            'member' => $member,
            'activeLoans' => $activeLoans,
            'loanHistory' => $loanHistory,
            'fines' => $fines,
            'unpaidFinesTotal' => (float) $fines->where('status', FineStatus::BelumBayar)->sum('amount'),
        ]);
    }

    /**
     * Self-renew an active loan item owned by the authenticated member.
     */
    public function renewLoan(Request $request, LoanItem $loanItem): RedirectResponse
    {
        Gate::authorize('renew', $loanItem);

        try {
            $renewed = $this->renewalService->renew($loanItem, $request->user());
        } catch (DomainException $exception) {
            return back()->withErrors(['portal' => $exception->getMessage()]);
        }

        return back()->with('status', "Pinjaman diperpanjang hingga {$renewed->due_date->format('d/m/Y')}.");
    }

    /**
     * Display reservations placed by the authenticated member.
     */
    public function reservations(Request $request): View
    {
        $member = $this->resolveMember($request);

        $reservations = $member !== null
            ? $member->reservations()->with(['book', 'copy'])->orderByDesc('reserved_at')->get()
            : collect();

        return view('portal.reservations', [
            'member' => $member,
            'reservations' => $reservations,
        ]);
    }

    /**
     * Place a FIFO reservation for an unavailable book from the member portal.
     */
    public function storeReservation(Request $request, Book $book): RedirectResponse
    {
        $member = $this->resolveMember($request);

        if ($member === null) {
            return back()->withErrors(['portal' => 'Akun Anda belum tertaut ke data anggota perpustakaan.']);
        }

        try {
            $this->reservationService->reserve($member, $book, $request->user());
        } catch (DomainException $exception) {
            return back()->withErrors(['portal' => $exception->getMessage()]);
        }

        return redirect()
            ->route('portal.reservations')
            ->with('status', "Reservasi untuk \"{$book->title}\" berhasil dibuat.");
    }

    /**
     * Cancel an active reservation owned by the authenticated member.
     */
    public function cancelReservation(Request $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('cancel', $reservation);

        try {
            $this->reservationService->cancel($reservation, $request->user(), 'Dibatalkan oleh anggota lewat portal.');
        } catch (DomainException $exception) {
            return back()->withErrors(['portal' => $exception->getMessage()]);
        }

        return back()->with('status', 'Reservasi berhasil dibatalkan.');
    }

    /**
     * Display the digital member card (QR & barcode) and active sanction status.
     */
    public function card(Request $request): View
    {
        $member = $this->resolveMember($request);

        if ($member === null) {
            return view('portal.card', ['member' => null]);
        }

        $qrUrl = route('public.member.show', $member->qr_token);

        return view('portal.card', [
            'member' => $member,
            'qrUrl' => $qrUrl,
            'barcodeUri' => $this->codeGenerator->barcodeDataUri($member->member_code),
            'qrUri' => $this->codeGenerator->qrDataUri($qrUrl, 160),
            'sanctions' => $member->sanctions()->orderByDesc('start_date')->get(),
        ]);
    }

    /**
     * Display the member's book purchase suggestions and submission form.
     */
    public function purchaseRequests(Request $request): View
    {
        $member = $this->resolveMember($request);

        $requests = $member !== null
            ? $member->purchaseRequests()->with('book')->orderByDesc('requested_at')->get()
            : collect();

        return view('portal.purchase-requests', [
            'member' => $member,
            'requests' => $requests,
        ]);
    }

    /**
     * Submit a new book purchase suggestion from the member portal.
     */
    public function storePurchaseRequest(Request $request): RedirectResponse
    {
        $member = $this->resolveMember($request);

        if ($member === null) {
            return back()->withErrors(['portal' => 'Akun Anda belum tertaut ke data anggota perpustakaan.']);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:150'],
            'publisher' => ['nullable', 'string', 'max:150'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = $this->purchaseRequestService->create($validated, $member, $request->user());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['portal' => $exception->getMessage()]);
        }

        $redirect = redirect()
            ->route('portal.purchase-requests')
            ->with('status', 'Usulan pengadaan buku berhasil dikirim.');

        if ($result['duplicates']->isNotEmpty()) {
            $titles = $result['duplicates']->pluck('title')->implode(', ');
            $redirect->with('warning', "Catatan: Judul/ISBN mirip sudah ada di katalog ({$titles}).");
        }

        return $redirect;
    }

    /**
     * Resolve the member profile linked to the authenticated portal user.
     */
    private function resolveMember(Request $request): ?Member
    {
        return $request->user()?->member()->with('memberType')->first();
    }
}
