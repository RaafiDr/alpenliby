<?php

namespace App\Http\Controllers;

use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
use App\Enums\MemberStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\LibraryHour;
use App\Models\Member;
use App\Models\Shelf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PublicCatalogController extends Controller
{
    /**
     * Display the public library catalog (OPAC) with multi-field search, faceted filters, and holdings availability.
     */
    public function index(Request $request): View
    {
        $startedAt = microtime(true);
        $search = $request->string('q')->trim()->value();
        $searchBy = $request->string('search_by')->trim()->value();
        if (! in_array($searchBy, ['semua', 'title', 'author', 'isbn', 'call_number', 'publisher'], true)) {
            $searchBy = 'semua';
        }

        $categoryId = $request->integer('category_id');
        $shelfId = $request->integer('shelf_id');
        $year = $request->integer('year');

        $availability = $request->string('availability')->trim()->value();
        if (! in_array($availability, ['semua', 'tersedia', 'referensi'], true)) {
            $availability = 'semua';
        }

        $sort = $request->string('sort')->trim()->value();
        if (! in_array($sort, ['judul', 'terbaru', 'tahun_desc', 'tersedia'], true)) {
            $sort = 'judul';
        }

        $viewMode = $request->string('view')->trim()->value() === 'list' ? 'list' : 'grid';

        $activeCopiesRelation = function ($query): void {
            $query->with('shelf')
                ->where('location', '!=', CopyLocation::Dihapus->value)
                ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [CopyStatus::Tersedia->value])
                ->orderBy('barcode');
        };

        $books = Book::query()
            ->with([
                'category',
                'copies' => $activeCopiesRelation,
            ])
            ->withCount(['copies', 'availableCopies'])
            ->when($search !== '', function ($query) use ($search, $searchBy): void {
                $query->where(function ($subQuery) use ($search, $searchBy): void {
                    if ($searchBy === 'semua') {
                        $subQuery->where('title', 'like', "%{$search}%")
                            ->orWhere('author', 'like', "%{$search}%")
                            ->orWhere('isbn', 'like', "%{$search}%")
                            ->orWhere('call_number', 'like', "%{$search}%")
                            ->orWhere('publisher', 'like', "%{$search}%");
                    } else {
                        $subQuery->where($searchBy, 'like', "%{$search}%");
                    }
                });
            })
            ->when($categoryId > 0, function ($query) use ($categoryId): void {
                $query->where('category_id', $categoryId);
            })
            ->when($shelfId > 0, function ($query) use ($shelfId): void {
                $query->whereHas('copies', function ($copyQuery) use ($shelfId): void {
                    $copyQuery->where('shelf_id', $shelfId)
                        ->where('location', '!=', CopyLocation::Dihapus->value);
                });
            })
            ->when($year > 0, function ($query) use ($year): void {
                $query->where('year', $year);
            })
            ->when($availability === 'tersedia', function ($query): void {
                $query->whereHas('availableCopies');
            })
            ->when($availability === 'referensi', function ($query): void {
                $query->whereHas('category', function ($categoryQuery): void {
                    $categoryQuery->where('is_reference', true);
                });
            })
            ->when(
                $sort === 'terbaru',
                fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'),
            )
            ->when(
                $sort === 'tahun_desc',
                fn ($query) => $query->orderByDesc('year')->orderBy('title'),
            )
            ->when(
                $sort === 'tersedia',
                fn ($query) => $query->orderByDesc('available_copies_count')->orderBy('title'),
            )
            ->when(
                $sort === 'judul',
                fn ($query) => $query->orderBy('title'),
            )
            ->paginate(15)
            ->withQueryString();

        $searchDuration = max(0.0, microtime(true) - $startedAt);

        $categories = Category::query()
            ->withCount('books')
            ->orderBy('name')
            ->get();

        $shelves = Shelf::query()
            ->where('is_active', true)
            ->withCount([
                'copies' => fn ($query) => $query->where('location', '!=', CopyLocation::Dihapus->value),
            ])
            ->orderBy('code')
            ->orderBy('name')
            ->get();

        $availableYears = Book::query()
            ->whereNotNull('year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');

        $featuredBooks = Book::query()
            ->with([
                'category',
                'copies' => $activeCopiesRelation,
            ])
            ->withCount(['copies', 'availableCopies'])
            ->orderByRaw("CASE WHEN cover_url IS NOT NULL AND cover_url != '' THEN 0 ELSE 1 END")
            ->inRandomOrder()
            ->limit(12)
            ->get();

        $libraryHours = Schema::hasTable('library_hours')
            ? LibraryHour::query()->orderBy('weekday')->get()
            : collect();

        $todayHours = $libraryHours->firstWhere('weekday', (int) now()->dayOfWeek);

        return view('public.catalog', [
            'books' => $books,
            'categories' => $categories,
            'shelves' => $shelves,
            'availableYears' => $availableYears,
            'featuredBooks' => $featuredBooks,
            'libraryHours' => $libraryHours,
            'todayHours' => $todayHours,
            'search' => $search,
            'searchBy' => $searchBy,
            'searchDuration' => $searchDuration,
            'selectedCategoryId' => $categoryId,
            'selectedShelfId' => $shelfId,
            'selectedYear' => $year,
            'availability' => $availability,
            'sort' => $sort,
            'viewMode' => $viewMode,
            'totalBooks' => Book::query()->count(),
            'totalCopies' => BookCopy::query()->where('location', '!=', CopyLocation::Dihapus->value)->count(),
            'totalAvailableCopies' => BookCopy::query()->where('status', CopyStatus::Tersedia->value)->count(),
            'totalMembers' => Member::query()->where('status', MemberStatus::Aktif->value)->count(),
            'totalShelves' => $shelves->count(),
        ]);
    }

    /**
     * Display public book copy details from a QR scan; movement history only for staff.
     */
    public function showCopy(string $qrToken): View
    {
        $copy = BookCopy::query()
            ->with(['book.category', 'shelf'])
            ->where('qr_token', $qrToken)
            ->where('location', '!=', CopyLocation::Dihapus->value)
            ->firstOrFail();

        $user = Auth::user();
        $isStaff = $user !== null && $user->is_active && $user->isStaff();

        $movements = $isStaff
            ? $copy->movements()->with(['fromShelf', 'toShelf', 'member', 'user'])->limit(10)->get()
            : collect();

        return view('public.copy', [
            'copy' => $copy,
            'isStaff' => $isStaff,
            'movements' => $movements,
        ]);
    }

    /**
     * Display member card QR verification without exposing private PII to unauthenticated guests.
     */
    public function showMember(string $qrToken): View
    {
        $member = Member::query()
            ->with('memberType')
            ->where('qr_token', $qrToken)
            ->firstOrFail();

        $user = Auth::user();
        $canViewPrivateDetails = $user !== null
            && $user->is_active
            && ($user->isStaff() || $member->user_id === $user->id);

        return view('public.member', [
            'member' => $member,
            'canViewPrivateDetails' => $canViewPrivateDetails,
        ]);
    }
}
