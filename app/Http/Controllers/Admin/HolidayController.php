<?php

namespace App\Http\Controllers\Admin;

use App\Enums\HolidaySource;
use App\Enums\HolidayType;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Holiday;
use App\Services\HolidayService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function __construct(
        private readonly HolidayService $holidayService,
    ) {}

    /**
     * Display a listing of holidays by year.
     */
    public function index(Request $request): View
    {
        $year = $request->integer('year', now()->year);

        $holidays = Holiday::query()
            ->whereYear('date', $year)
            ->orderBy('date')
            ->get();

        return view('admin.holidays.index', [
            'holidays' => $holidays,
            'year' => $year,
            'types' => HolidayType::cases(),
        ]);
    }

    /**
     * Preview active loans whose due dates would shift for a new holiday.
     */
    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
        ]);

        $affected = $this->holidayService->previewAffectedLoans(Carbon::parse($validated['date']));

        return response()->json([
            'count' => $affected->count(),
            'items' => $affected,
            'message' => $affected->isEmpty()
                ? 'Tidak ada pinjaman aktif yang terdampak oleh libur ini.'
                : $affected->count().' pinjaman akan digeser jatuh temponya.',
        ]);
    }

    /**
     * Store a newly added holiday and clear holiday cache.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'unique:holidays,date'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(HolidayType::class)],
        ]);

        $holiday = Holiday::query()->create([
            'date' => $validated['date'],
            'name' => $validated['name'],
            'type' => $validated['type'],
            'source' => HolidaySource::Manual,
        ]);

        $this->holidayService->clearCache(Carbon::parse($holiday->date)->year);

        $adjusted = $this->holidayService->applyDueDateShift($holiday, $request->user());

        ActivityLog::record('holiday.created', "Menambahkan hari libur {$holiday->date->format('d/m/Y')}: {$holiday->name}.");

        $message = 'Hari libur berhasil ditambahkan.';

        if ($adjusted->isNotEmpty()) {
            $message .= " {$adjusted->count()} jatuh tempo pinjaman aktif digeser otomatis.";
        }

        return redirect()
            ->route('admin.holidays.index', ['year' => Carbon::parse($holiday->date)->year])
            ->with('status', $message);
    }

    /**
     * Delete a holiday and clear holiday cache.
     */
    public function destroy(Holiday $holiday): RedirectResponse
    {
        $year = $holiday->date->year;
        $label = "{$holiday->date->format('d/m/Y')} ({$holiday->name})";

        $holiday->delete();
        $this->holidayService->clearCache($year);

        ActivityLog::record('holiday.deleted', "Menghapus hari libur {$label}.");

        return redirect()
            ->route('admin.holidays.index', ['year' => $year])
            ->with('status', 'Hari libur berhasil dihapus.');
    }
}
