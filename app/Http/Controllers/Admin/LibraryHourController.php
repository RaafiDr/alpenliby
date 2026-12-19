<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateLibraryHoursRequest;
use App\Models\ActivityLog;
use App\Models\LibraryHour;
use App\Models\LibrarySetting;
use App\Services\HolidayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LibraryHourController extends Controller
{
    public function __construct(
        private readonly HolidayService $holidayService,
    ) {}

    /**
     * Show the weekly library operating hours form.
     */
    public function edit(): View
    {
        $existing = LibraryHour::query()->get()->keyBy('weekday');
        $hours = [];

        foreach (LibraryHour::WEEKDAY_NAMES as $weekday => $dayName) {
            $row = $existing->get($weekday);
            $hours[] = [
                'weekday' => $weekday,
                'day_name' => $dayName,
                'is_closed' => $row?->is_closed ?? ($weekday === 0),
                'open_time' => $row?->open_time ? substr($row->open_time, 0, 5) : '08:00',
                'close_time' => $row?->close_time ? substr($row->close_time, 0, 5) : '16:00',
            ];
        }

        return view('admin.hours.edit', [
            'hours' => $hours,
        ]);
    }

    /**
     * Update weekly operating hours and sync closed_weekdays setting.
     */
    public function update(UpdateLibraryHoursRequest $request): RedirectResponse
    {
        $rows = $request->validated('hours');
        $closedWeekdays = [];

        DB::transaction(function () use ($rows, &$closedWeekdays): void {
            foreach ($rows as $row) {
                $weekday = (int) $row['weekday'];
                $isClosed = filter_var($row['is_closed'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($isClosed) {
                    $closedWeekdays[] = (string) $weekday;
                }

                LibraryHour::query()->updateOrCreate(
                    ['weekday' => $weekday],
                    [
                        'is_closed' => $isClosed,
                        'open_time' => $isClosed ? null : $row['open_time'].':00',
                        'close_time' => $isClosed ? null : $row['close_time'].':00',
                    ],
                );
            }

            sort($closedWeekdays);
            LibrarySetting::setValue('closed_weekdays', implode(',', $closedWeekdays));
        });

        $this->holidayService->clearCache();

        ActivityLog::record(
            'library_hours.updated',
            'Memperbarui jam operasional mingguan (hari tutup: '.($closedWeekdays === [] ? 'tidak ada' : implode(',', $closedWeekdays)).').',
        );

        return redirect()
            ->route('admin.hours.edit')
            ->with('status', 'Jam operasional perpustakaan berhasil disimpan.');
    }
}
