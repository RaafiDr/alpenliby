<?php

namespace App\Services;

use App\Models\LoanItem;
use Carbon\CarbonInterface;

class FineCalculator
{
    public function __construct(
        private readonly HolidayService $holidayService,
    ) {}

    /**
     * Calculate late open days between due date and return date.
     */
    public function calculateLateDays(CarbonInterface $dueDate, CarbonInterface $returnDate): int
    {
        return $this->holidayService->countOpenDaysBetween($dueDate, $returnDate);
    }

    /**
     * Calculate late fine snapshot details, capped by the book's price if available.
     *
     * @return array{late_days: int, rate_applied: float, amount: float}
     */
    public function calculateLateFine(LoanItem $item, CarbonInterface $returnDate, ?float $dailyRate = null): array
    {
        $lateDays = $this->calculateLateDays($item->due_date, $returnDate);
        $rate = $dailyRate ?? (float) ($item->loan?->member?->memberType?->fine_per_day ?? 0);
        $amount = $lateDays * $rate;

        $bookPrice = $item->copy?->book?->price;

        if ($bookPrice !== null && (float) $bookPrice > 0) {
            $amount = min($amount, (float) $bookPrice);
        }

        return [
            'late_days' => $lateDays,
            'rate_applied' => round($rate, 2),
            'amount' => round($amount, 2),
        ];
    }

    /**
     * Calculate replacement fine for a lost book (book price + admin fee).
     */
    public function calculateLostFine(LoanItem $item, float $adminFee = 0): float
    {
        $bookPrice = (float) ($item->copy?->book?->price ?? 0);

        return round($bookPrice + max(0.0, $adminFee), 2);
    }
}
