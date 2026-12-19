<?php

namespace App\Services;

use App\Enums\ReturnStatus;
use App\Models\ActivityLog;
use App\Models\Holiday;
use App\Models\LibraryHour;
use App\Models\LibrarySetting;
use App\Models\LoanItem;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class HolidayService
{
    private const CLOSED_WEEKDAYS_CACHE_KEY = 'library:closed_weekdays';

    public function __construct(
        private readonly MemberNotifier $notifier,
    ) {}

    /**
     * Determine whether the given date falls on a weekly closed day or a holiday.
     */
    public function isClosedDay(CarbonInterface $date): bool
    {
        return $this->isClosedWeekday($date->dayOfWeek) || $this->isHoliday($date);
    }

    /**
     * Determine whether the given weekday (0 = Sunday .. 6 = Saturday) is closed.
     */
    public function isClosedWeekday(int $weekday): bool
    {
        /** @var array<int, int> $closedWeekdays */
        $closedWeekdays = Cache::remember(self::CLOSED_WEEKDAYS_CACHE_KEY, now()->addHours(6), function (): array {
            $hours = LibraryHour::query()->get();

            if ($hours->isNotEmpty()) {
                return $hours
                    ->filter(fn (LibraryHour $hour): bool => $hour->is_closed)
                    ->pluck('weekday')
                    ->map(fn (mixed $day): int => (int) $day)
                    ->values()
                    ->all();
            }

            $raw = LibrarySetting::getValue('closed_weekdays', '0') ?? '0';

            return collect(explode(',', $raw))
                ->map(fn (string $value): string => trim($value))
                ->filter(fn (string $value): bool => $value !== '' && ctype_digit($value))
                ->map(fn (string $value): int => (int) $value)
                ->values()
                ->all();
        });

        return in_array($weekday, $closedWeekdays, true);
    }

    /**
     * Determine whether the given date is registered as a holiday.
     */
    public function isHoliday(CarbonInterface $date): bool
    {
        $year = $date->year;
        $dateKey = $date->toDateString();

        /** @var array<string, bool> $holidays */
        $holidays = Cache::remember($this->yearCacheKey($year), now()->addHours(6), function () use ($year): array {
            return Holiday::query()
                ->whereYear('date', $year)
                ->pluck('date')
                ->mapWithKeys(fn (mixed $holidayDate): array => [
                    Carbon::parse($holidayDate)->toDateString() => true,
                ])
                ->all();
        });

        return isset($holidays[$dateKey]);
    }

    /**
     * Count library open days strictly after $startExclusive up to and including $endInclusive.
     */
    public function countOpenDaysBetween(CarbonInterface $startExclusive, CarbonInterface $endInclusive): int
    {
        $cursor = $startExclusive->copy()->startOfDay()->addDay();
        $end = $endInclusive->copy()->startOfDay();

        if ($cursor->isAfter($end)) {
            return 0;
        }

        $openDays = 0;

        while ($cursor->lessThanOrEqualTo($end)) {
            if (! $this->isClosedDay($cursor)) {
                $openDays++;
            }

            $cursor->addDay();
        }

        return $openDays;
    }

    /**
     * Preview active loans whose due date would shift if the holiday is added.
     *
     * @return Collection<int, array<string, string|int>>
     */
    public function previewAffectedLoans(CarbonInterface $holidayDate): Collection
    {
        $date = Carbon::instance($holidayDate)->startOfDay();

        if ($this->isHoliday($date)) {
            return collect();
        }

        $items = LoanItem::query()
            ->with(['loan.member', 'copy.book'])
            ->where('return_status', ReturnStatus::Dipinjam->value)
            ->whereDate('due_date', '>=', today()->toDateString())
            ->whereDate('due_date', $date->toDateString())
            ->orderBy('due_date')
            ->get();

        $projectedDueDate = $this->projectedDueDateAfterNewHoliday($date);

        return $items->map(fn (LoanItem $item): array => [
            'loan_item_id' => $item->id,
            'member_name' => $item->loan?->member?->name ?? '-',
            'member_code' => $item->loan?->member?->member_code ?? '-',
            'book_title' => $item->copy?->book?->title ?? '-',
            'barcode' => $item->copy?->barcode ?? '-',
            'current_due_date' => $item->due_date?->format('d/m/Y') ?? '-',
            'projected_due_date' => $projectedDueDate->format('d/m/Y'),
        ])->values();
    }

    /**
     * Shift affected active loan due dates after a holiday has been saved.
     *
     * @return Collection<int, LoanItem>
     */
    public function applyDueDateShift(Holiday $holiday, User $actor): Collection
    {
        if ((string) LibrarySetting::getValue('recalc_due_on_holiday', '1') !== '1') {
            return collect();
        }

        $this->clearCache($holiday->date->year);

        $items = LoanItem::query()
            ->with(['loan.member', 'copy.book'])
            ->where('return_status', ReturnStatus::Dipinjam->value)
            ->whereDate('due_date', '>=', today()->toDateString())
            ->whereDate('due_date', $holiday->date->toDateString())
            ->orderBy('due_date')
            ->get();

        if ($items->isEmpty()) {
            return collect();
        }

        /** @var DueDateCalculator $calculator */
        $calculator = app(DueDateCalculator::class);
        $adjusted = collect();

        foreach ($items as $item) {
            $newDueDate = $calculator->shiftToOpenDay($item->due_date);

            if ($newDueDate->equalTo($item->due_date)) {
                continue;
            }

            $note = "Digeser karena libur {$holiday->name} ({$holiday->date->format('d/m/Y')}).";

            $item->update([
                'due_date' => $newDueDate->toDateString(),
                'adjust_note' => $note,
            ]);

            ActivityLog::record(
                'loan.due_date_adjusted',
                "Jatuh tempo eksemplar {$item->copy?->barcode} digeser dari {$item->due_date_original?->format('d/m/Y')} menjadi {$newDueDate->format('d/m/Y')} karena libur {$holiday->name}.",
                $actor->id,
            );

            if ($item->loan?->member !== null) {
                $this->notifier->send(
                    $item->loan->member,
                    'Jatuh Tempo Disesuaikan',
                    "Jatuh tempo buku \"{$item->copy?->book?->title}\" disesuaikan menjadi {$newDueDate->format('d/m/Y')} karena libur {$holiday->name}.",
                );
            }

            $adjusted->push($item->fresh(['loan.member', 'copy.book']));
        }

        return $adjusted;
    }

    /**
     * Project the first open day after a holiday that has not been saved yet.
     */
    private function projectedDueDateAfterNewHoliday(Carbon $holidayDate): Carbon
    {
        $cursor = $holidayDate->copy()->addDay();

        while ($this->isClosedDay($cursor)) {
            $cursor->addDay();
        }

        return $cursor;
    }

    /**
     * Clear cached closed weekdays and holiday dates.
     */
    public function clearCache(?int $year = null): void
    {
        Cache::forget(self::CLOSED_WEEKDAYS_CACHE_KEY);

        if ($year !== null) {
            Cache::forget($this->yearCacheKey($year));

            return;
        }

        $currentYear = now()->year;
        for ($y = $currentYear - 1; $y <= $currentYear + 2; $y++) {
            Cache::forget($this->yearCacheKey($y));
        }
    }

    /**
     * Build the cache key for holidays in a specific year.
     */
    private function yearCacheKey(int $year): string
    {
        return "library:holidays:{$year}";
    }
}
