<?php

namespace App\Http\Controllers;

use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
use App\Enums\MemberStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PublicCatalogController extends Controller
{
    /**
     * Display the public library catalog with search and availability counts.
     */
    public function index(Request $request): View
    {
        $startedAt = microtime(true);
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
            ->when($categoryId > 0, function ($query) use ($categoryId): void {
                $query->where('category_id', $categoryId);
            })
            ->when(
                $sort === 'terbaru',
                fn ($query) => $query->orderByDesc('created_at')->orderByDesc('id'),
                fn ($query) => $query->orderBy('title'),
            )
            ->paginate(15)
            ->withQueryString();

        $searchDuration = max(0.0, microtime(true) - $startedAt);

        $categories = Category::query()
            ->withCount('books')
            ->orderBy('name')
            ->get();

        $featuredBooks = Book::query()
            ->with('category')
            ->withCount(['copies', 'availableCopies'])
            ->orderByDesc('available_copies_count')
            ->orderBy('title')
            ->limit(4)
            ->get();

        return view('public.catalog', [
            'books' => $books,
            'categories' => $categories,
            'featuredBooks' => $featuredBooks,
            'search' => $search,
            'searchDuration' => $searchDuration,
            'selectedCategoryId' => $categoryId,
            'sort' => $sort,
            'totalBooks' => Book::query()->count(),
            'totalCopies' => BookCopy::query()->where('location', '!=', CopyLocation::Dihapus->value)->count(),
            'totalAvailableCopies' => BookCopy::query()->where('status', CopyStatus::Tersedia->value)->count(),
            'totalMembers' => Member::query()->where('status', MemberStatus::Aktif->value)->count(),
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
