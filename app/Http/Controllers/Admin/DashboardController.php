<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
use App\Enums\FineStatus;
use App\Enums\MemberStatus;
use App\Enums\ReturnStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Fine;
use App\Models\LibraryHour;
use App\Models\LibrarySetting;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\Shelf;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the staff/admin dashboard with live circulation and catalog analytics.
     */
    public function __invoke(): View
    {
        $todayHours = LibraryHour::query()->find((int) now()->dayOfWeek);

        $totalBooksCount = Book::query()->count();
        $totalCopiesCount = BookCopy::query()
            ->where('location', '!=', CopyLocation::Dihapus->value)
            ->count();
        $availableCopiesCount = BookCopy::query()
            ->where('status', CopyStatus::Tersedia->value)
            ->count();
        $borrowedCopiesCount = BookCopy::query()
            ->where('status', CopyStatus::Dipinjam->value)
            ->count();

        $overdueCount = LoanItem::query()
            ->where('return_status', ReturnStatus::Dipinjam->value)
            ->whereDate('due_date', '<', today())
            ->count();

        $settings = LibrarySetting::allWithDefaults();
        $dueReminderDays = max(1, (int) ($settings['due_reminder_days'] ?? 2));
        $whatsappGatewayConfigured = trim((string) ($settings['whatsapp_api_token'] ?? '')) !== '';

        $dueSoonItems = LoanItem::query()
            ->with(['loan.member', 'copy.book'])
            ->where('return_status', ReturnStatus::Dipinjam->value)
            ->whereBetween('due_date', [today()->toDateString(), today()->addDays($dueReminderDays)->toDateString()])
            ->orderBy('due_date')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'borrowedTodayCount' => LoanItem::query()
                ->whereHas('loan', fn ($query) => $query->whereDate('loan_date', today()))
                ->count(),
            'returnedTodayCount' => LoanItem::query()
                ->whereDate('returned_at', today())
                ->count(),
            'dueTodayCount' => LoanItem::query()
                ->where('return_status', ReturnStatus::Dipinjam->value)
                ->whereDate('due_date', today())
                ->count(),
            'overdueCount' => $overdueCount,
            'unpaidFinesTotal' => (float) Fine::query()
                ->where('status', FineStatus::BelumBayar->value)
                ->sum('amount'),
            'activeMembersCount' => Member::query()
                ->where('status', MemberStatus::Aktif->value)
                ->count(),
            'totalBooksCount' => $totalBooksCount,
            'totalCopiesCount' => $totalCopiesCount,
            'availableCopiesCount' => $availableCopiesCount,
            'borrowedCopiesCount' => $borrowedCopiesCount,
            'totalShelvesCount' => Shelf::query()->count(),
            'borrowedThisMonthCount' => LoanItem::query()
                ->whereHas('loan', fn ($query) => $query->whereBetween('loan_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()]))
                ->count(),
            'visitsTodayCount' => Visit::query()->whereDate('visited_at', today())->count(),
            'activeReservationsCount' => Reservation::query()->active()->count(),
            'paidFinesThisMonth' => (float) Fine::query()
                ->where('status', FineStatus::Lunas->value)
                ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('amount'),
            'activeLoansCount' => LoanItem::query()
                ->where('return_status', ReturnStatus::Dipinjam->value)
                ->count(),
            'staffCount' => User::query()->whereIn('role', ['admin', 'petugas'])->count(),
            'activeStaffCount' => User::query()->whereIn('role', ['admin', 'petugas'])->where('is_active', true)->count(),
            'todayHours' => $todayHours,
            'settings' => $settings,
            'dueReminderDays' => $dueReminderDays,
            'dueSoonItems' => $dueSoonItems,
            'whatsappGatewayConfigured' => $whatsappGatewayConfigured,
            'circulationTrend' => $this->buildCirculationTrend(),
            'monthlyLoansTrend' => $this->buildMonthlyLoansTrend(),
            'categoryDistribution' => $this->buildCategoryDistribution($totalBooksCount),
            'topBooks' => $this->buildTopBorrowedBooks(),
            'overdueItems' => LoanItem::query()
                ->with(['loan.member', 'copy.book'])
                ->where('return_status', ReturnStatus::Dipinjam->value)
                ->whereDate('due_date', '<', today())
                ->orderBy('due_date')
                ->limit(4)
                ->get(),
            'shelfDistribution' => Shelf::query()
                ->withCount('copies')
                ->orderByDesc('copies_count')
                ->limit(5)
                ->get(),
            'recentLogs' => ActivityLog::query()->with('user')->latest('created_at')->limit(6)->get(),
        ]);
    }

    /**
     * Build a 10-day circulation trend comparing loans vs returns.
     *
     * @return array{labels: array<int, string>, loans: array<int, int>, returns: array<int, int>, max: int}
     */
    private function buildCirculationTrend(): array
    {
        $start = today()->subDays(9);
        $end = today();

        $loanDates = LoanItem::query()
            ->join('loans', 'loan_items.loan_id', '=', 'loans.id')
            ->whereBetween('loans.loan_date', [$start->toDateString(), $end->toDateString()])
            ->pluck('loans.loan_date')
            ->map(fn (mixed $date): string => Carbon::parse($date)->toDateString())
            ->countBy();

        $returnDates = LoanItem::query()
            ->whereNotNull('returned_at')
            ->whereBetween('returned_at', [$start->toDateString(), $end->toDateString()])
            ->pluck('returned_at')
            ->map(fn (mixed $date): string => Carbon::parse($date)->toDateString())
            ->countBy();

        $labels = [];
        $loans = [];
        $returns = [];

        for ($i = 0; $i < 10; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->toDateString();
            $labels[] = $day->format('d M');
            $loans[] = (int) ($loanDates[$key] ?? 0);
            $returns[] = (int) ($returnDates[$key] ?? 0);
        }

        $max = max(1, (int) max(array_merge($loans, $returns, [1])));

        return [
            'labels' => $labels,
            'loans' => $loans,
            'returns' => $returns,
            'max' => $max,
        ];
    }

    /**
     * Build a 7-month loan volume bar chart series.
     *
     * @return array{labels: array<int, string>, counts: array<int, int>, max: int}
     */
    private function buildMonthlyLoansTrend(): array
    {
        $startMonth = now()->startOfMonth()->subMonths(6);
        $endMonth = now()->endOfMonth();

        $monthCounts = Loan::query()
            ->whereBetween('loan_date', [$startMonth->toDateString(), $endMonth->toDateString()])
            ->pluck('loan_date')
            ->map(fn (mixed $date): string => Carbon::parse($date)->format('Y-m'))
            ->countBy();

        $labels = [];
        $counts = [];

        for ($i = 0; $i < 7; $i++) {
            $month = $startMonth->copy()->addMonths($i);
            $key = $month->format('Y-m');
            $labels[] = $month->translatedFormat('M');
            $counts[] = (int) ($monthCounts[$key] ?? 0);
        }

        return [
            'labels' => $labels,
            'counts' => $counts,
            'max' => max(1, (int) max(array_merge($counts, [1]))),
        ];
    }

    /**
     * Build donut chart slices for books grouped by category.
     *
     * @return array<int, array{name: string, count: int, percent: float, color: string}>
     */
    private function buildCategoryDistribution(int $totalBooksCount): array
    {
        $palette = ['#0284c7', '#10b981', '#f59e0b', '#6366f1', '#ec4899'];

        $categories = Category::query()
            ->withCount('books')
            ->orderByDesc('books_count')
            ->limit(4)
            ->get();

        if ($categories->isEmpty() || $totalBooksCount === 0) {
            return [];
        }

        $items = [];
        $accounted = 0;

        foreach ($categories as $index => $category) {
            if ($category->books_count === 0) {
                continue;
            }
            $accounted += $category->books_count;
            $items[] = [
                'name' => $category->name,
                'count' => (int) $category->books_count,
                'percent' => round(($category->books_count / $totalBooksCount) * 100, 1),
                'color' => $palette[$index % count($palette)],
            ];
        }

        $remaining = $totalBooksCount - $accounted;
        if ($remaining > 0) {
            $items[] = [
                'name' => 'Lainnya',
                'count' => $remaining,
                'percent' => round(($remaining / $totalBooksCount) * 100, 1),
                'color' => $palette[4],
            ];
        }

        return $items;
    }

    /**
     * Retrieve the top 5 most borrowed book titles along with available stock counts.
     *
     * @return Collection<int, array{title: string, author: string, copies_count: int, borrow_count: int}>
     */
    private function buildTopBorrowedBooks(): Collection
    {
        $borrowCounts = LoanItem::query()
            ->join('book_copies', 'loan_items.copy_id', '=', 'book_copies.id')
            ->selectRaw('book_copies.book_id, COUNT(*) as borrow_count')
            ->groupBy('book_copies.book_id')
            ->orderByDesc('borrow_count')
            ->limit(5)
            ->pluck('borrow_count', 'book_copies.book_id');

        if ($borrowCounts->isNotEmpty()) {
            $books = Book::query()
                ->withCount('copies')
                ->whereIn('id', $borrowCounts->keys())
                ->get()
                ->keyBy('id');

            return $borrowCounts->map(function (mixed $count, int|string $bookId) use ($books): ?array {
                $book = $books->get((int) $bookId);
                if ($book === null) {
                    return null;
                }

                return [
                    'title' => $book->title,
                    'author' => $book->author ?: '-',
                    'copies_count' => (int) $book->copies_count,
                    'borrow_count' => (int) $count,
                ];
            })->filter()->values();
        }

        return Book::query()
            ->withCount('copies')
            ->orderByDesc('copies_count')
            ->limit(5)
            ->get()
            ->map(fn (Book $book): array => [
                'title' => $book->title,
                'author' => $book->author ?: '-',
                'copies_count' => (int) $book->copies_count,
                'borrow_count' => 0,
            ]);
    }
}
