<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PurchaseRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Member;
use App\Models\PurchaseRequest;
use App\Services\PurchaseRequestService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseRequestController extends Controller
{
    public function __construct(
        private readonly PurchaseRequestService $purchaseRequestService,
    ) {}

    /**
     * Display purchase suggestions with status filters.
     */
    public function index(Request $request): View
    {
        $status = $request->string('status', 'open')->value();
        $search = $request->string('search')->trim()->value();

        $requests = PurchaseRequest::query()
            ->with(['member', 'book', 'processor'])
            ->when($status === 'open', fn ($query) => $query->whereIn('status', [
                PurchaseRequestStatus::Baru->value,
                PurchaseRequestStatus::Dipertimbangkan->value,
                PurchaseRequestStatus::Disetujui->value,
            ]))
            ->when($status !== 'open' && $status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%")
                        ->orWhere('isbn', 'like', "%{$search}%")
                        ->orWhereHas('member', fn ($memberQuery) => $memberQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('requested_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.purchase-requests.index', [
            'requests' => $requests,
            'statuses' => PurchaseRequestStatus::cases(),
            'selectedStatus' => $status,
            'search' => $search,
            'books' => Book::query()->orderBy('title')->get(['id', 'title']),
        ]);
    }

    /**
     * Show the purchase suggestion form.
     */
    public function create(Request $request): View
    {
        $selectedMember = null;

        if ($request->filled('member_id')) {
            $selectedMember = Member::query()->find($request->integer('member_id'));
        }

        return view('admin.purchase-requests.create', [
            'selectedMember' => $selectedMember,
            'members' => Member::query()->orderBy('name')->get(['id', 'name', 'member_code']),
        ]);
    }

    /**
     * Store a purchase suggestion and warn about existing catalog titles.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'member_code' => ['nullable', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:150'],
            'publisher' => ['nullable', 'string', 'max:150'],
            'isbn' => ['nullable', 'string', 'max:20'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $member = null;

        if (($validated['member_code'] ?? '') !== '') {
            $member = Member::query()
                ->where('member_code', $validated['member_code'])
                ->orWhere('qr_token', $validated['member_code'])
                ->first();

            if ($member === null) {
                return back()->withInput()->withErrors(['member_code' => 'Anggota tidak ditemukan.']);
            }
        }

        try {
            $result = $this->purchaseRequestService->create($validated, $member, $request->user());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['title' => $exception->getMessage()]);
        }

        $redirect = redirect()
            ->route('admin.purchase-requests.index')
            ->with('status', "Usulan \"{$result['request']->title}\" berhasil disimpan.");

        if ($result['duplicates']->isNotEmpty()) {
            $titles = $result['duplicates']->pluck('title')->take(3)->implode(', ');
            $redirect->with('warning', "Perhatian: judul/ISBN ini sudah ada di katalog ({$titles}). Periksa sebelum membeli.");
        }

        return $redirect;
    }

    /**
     * Move a purchase suggestion to the next workflow status.
     */
    public function transition(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(PurchaseRequestStatus::class)],
            'note' => ['nullable', 'string', 'max:255'],
            'book_id' => ['nullable', 'integer', 'exists:books,id'],
        ]);

        $book = isset($validated['book_id']) ? Book::query()->find($validated['book_id']) : null;

        try {
            $this->purchaseRequestService->transition(
                $purchaseRequest,
                PurchaseRequestStatus::from($validated['status']),
                $request->user(),
                $book,
                $validated['note'] ?? null,
            );
        } catch (DomainException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        return back()->with('status', "Status usulan \"{$purchaseRequest->title}\" berhasil diperbarui.");
    }
}
