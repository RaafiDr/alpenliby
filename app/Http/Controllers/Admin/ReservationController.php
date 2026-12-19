<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CopyStatus;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Member;
use App\Models\Reservation;
use App\Services\ReservationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservationService,
    ) {}

    /**
     * Display the reservation queue and the reservation creation form.
     */
    public function index(Request $request): View
    {
        $status = $request->string('status', 'active')->value();

        $reservations = Reservation::query()
            ->with(['member.memberType', 'book', 'copy.book'])
            ->when($status === 'active', fn ($query) => $query->active())
            ->when($status !== 'active' && $status !== 'all', fn ($query) => $query->where('status', $status))
            ->orderByRaw("CASE WHEN status = '".ReservationStatus::SiapDiambil->value."' THEN 0 ELSE 1 END")
            ->orderBy('reserved_at')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $books = Book::query()
            ->whereHas('copies')
            ->whereDoesntHave('copies', fn ($query) => $query->where('status', CopyStatus::Tersedia->value))
            ->withCount('copies')
            ->orderBy('title')
            ->get();

        return view('admin.reservations.index', [
            'reservations' => $reservations,
            'books' => $books,
            'selectedStatus' => $status,
            'statuses' => ReservationStatus::cases(),
        ]);
    }

    /**
     * Store a new FIFO reservation.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'member_code' => ['required', 'string', 'max:50'],
            'book_id' => ['required', 'integer', 'exists:books,id'],
        ]);

        $code = trim($validated['member_code']);

        $member = Member::query()
            ->where('member_code', $code)
            ->orWhere('qr_token', $code)
            ->first();

        if ($member === null) {
            return back()->withInput()->withErrors(['member_code' => 'Anggota tidak ditemukan.']);
        }

        $book = Book::query()->findOrFail((int) $validated['book_id']);

        try {
            $reservation = $this->reservationService->reserve($member, $book, $request->user());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['reservation' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.reservations.index')
            ->with('status', "Reservasi #{$reservation->id} untuk \"{$book->title}\" berhasil dibuat.");
    }

    /**
     * Convert a ready reservation into a loan.
     */
    public function pickup(Request $request, Reservation $reservation): RedirectResponse
    {
        try {
            $loan = $this->reservationService->pickup($reservation, $request->user());
        } catch (DomainException $exception) {
            return back()->withErrors(['reservation' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.loans.show', $loan)
            ->with('status', "Reservasi #{$reservation->id} berhasil diambil; transaksi pinjaman #{$loan->id} dibuat.");
    }

    /**
     * Cancel an active reservation.
     */
    public function cancel(Request $request, Reservation $reservation): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->reservationService->cancel($reservation, $request->user(), $validated['reason'] ?? null);
        } catch (DomainException $exception) {
            return back()->withErrors(['reservation' => $exception->getMessage()]);
        }

        return back()->with('status', "Reservasi #{$reservation->id} dibatalkan.");
    }

    /**
     * Manually expire a ready reservation that was not picked up.
     */
    public function expire(Request $request, Reservation $reservation): RedirectResponse
    {
        try {
            $this->reservationService->expire($reservation, $request->user(), 'Ditandai hangus oleh petugas.');
        } catch (DomainException $exception) {
            return back()->withErrors(['reservation' => $exception->getMessage()]);
        }

        return back()->with('status', "Reservasi #{$reservation->id} ditandai hangus dan antrean dilanjutkan.");
    }
}
