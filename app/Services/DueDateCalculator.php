<?php

namespace App\Services;

use App\Models\LibrarySetting;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use InvalidArgumentException;
use RuntimeException;

class DueDateCalculator
{
    private const MAX_ITERATIONS = 3650;

    public function __construct(
        private readonly HolidayService $holidayService,
    ) {}

    /**
     * Calculate the due date from a start date and loan duration in days.
     */
    public function calculate(CarbonInterface $startDate, int $loanDays, ?string $mode = null): Carbon
    {
        if ($loanDays < 1) {
            throw new InvalidArgumentException('Durasi pinjam minimal 1 hari.');
        }

        $resolvedMode = $mode ?? (LibrarySetting::getValue('due_date_mode', 'geser') ?? 'geser');
        $cursor = Carbon::instance($startDate)->startOfDay();

        if ($resolvedMode === 'hari_kerja') {
            return $this->calculateWorkingDaysOnly($cursor, $loanDays);
        }

        return $this->calculateShiftedCalendarDays($cursor, $loanDays);
    }

    /**
     * Shift a date forward to the next open library day.
     */
    public function shiftToOpenDay(CarbonInterface $date): Carbon
    {
        $cursor = Carbon::instance($date)->startOfDay();
        $iterations = 0;

        while ($this->holidayService->isClosedDay($cursor)) {
            $cursor->addDay();
            $iterations++;

            if ($iterations > self::MAX_ITERATIONS) {
                throw new RuntimeException('Tidak dapat menentukan hari buka berikutnya.');
            }
        }

        return $cursor;
    }

    /**
     * Mode A: Add calendar days, then shift forward if the date falls on a closed day or holiday.
     */
    private function calculateShiftedCalendarDays(Carbon $startDate, int $loanDays): Carbon
    {
        $dueDate = $startDate->copy()->addDays($loanDays);
        $iterations = 0;

        while ($this->holidayService->isClosedDay($dueDate)) {
            $dueDate->addDay();
            $iterations++;

            if ($iterations > self::MAX_ITERATIONS) {
                throw new RuntimeException('Tidak dapat menentukan hari buka berikutnya.');
            }
        }

        return $dueDate;
    }

    /**
     * Mode B: Count only library open days as part of the loan duration.
     */
    private function calculateWorkingDaysOnly(Carbon $startDate, int $loanDays): Carbon
    {
        $cursor = $startDate->copy();
        $counted = 0;
        $iterations = 0;

        while ($counted < $loanDays) {
            $cursor->addDay();
            $iterations++;

            if ($iterations > self::MAX_ITERATIONS) {
                throw new RuntimeException('Tidak dapat menentukan hari kerja berikutnya.');
            }

            if (! $this->holidayService->isClosedDay($cursor)) {
                $counted++;
            }
        }

        return $cursor;
    }
}
