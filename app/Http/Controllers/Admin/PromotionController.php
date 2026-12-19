<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Member;
use App\Services\PromotionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function __construct(
        private readonly PromotionService $promotionService,
    ) {}

    /**
     * Show class promotion filters, candidates, and batch history.
     */
    public function index(Request $request): View
    {
        $className = $request->string('class_name')->trim()->value();
        $academicYear = $request->string('academic_year')->trim()->value();

        $candidates = $this->promotionService->candidates($className, $academicYear);
        $preview = $this->promotionService->preview($candidates);

        $batches = ActivityLog::query()
            ->with('user')
            ->whereIn('action', ['members.promoted', 'members.graduated'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'log' => $log,
                'detail' => $this->promotionService->decodeBatch($log),
                'undone' => $this->promotionService->isUndone($log),
            ]);

        return view('admin.promotions.index', [
            'preview' => $preview,
            'classes' => Member::query()
                ->whereNotNull('class_name')
                ->distinct()
                ->orderBy('class_name')
                ->pluck('class_name'),
            'academicYears' => Member::query()
                ->whereNotNull('academic_year')
                ->distinct()
                ->orderBy('academic_year')
                ->pluck('academic_year'),
            'selectedClass' => $className,
            'selectedYear' => $academicYear,
            'batches' => $batches,
            'blockedCount' => $preview->where('can_deactivate', false)->count(),
        ]);
    }

    /**
     * Promote selected members or graduate (deactivate) them.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:promote,graduate'],
            'member_ids' => ['required', 'array', 'min:1'],
            'member_ids.*' => ['integer', 'exists:members,id'],
            'class_name' => ['nullable', 'string', 'max:50'],
            'academic_year' => ['nullable', 'string', 'max:20'],
            'expired_at' => ['nullable', 'date'],
        ]);

        $members = Member::query()
            ->whereIn('id', $validated['member_ids'])
            ->get();

        try {
            if ($validated['action'] === 'graduate') {
                $this->promotionService->graduate($members, $request->user());

                return redirect()
                    ->route('admin.promotions.index')
                    ->with('status', "{$members->count()} anggota berhasil dinonaktifkan (lulus).");
            }

            $this->promotionService->promote($members, [
                'class_name' => $validated['class_name'] ?? null,
                'academic_year' => $validated['academic_year'] ?? null,
                'expired_at' => $validated['expired_at'] ?? null,
            ], $request->user());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['promotions' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.promotions.index')
            ->with('status', "Kenaikan kelas untuk {$members->count()} anggota berhasil disimpan.");
    }

    /**
     * Undo a promotion/graduation batch while no new transactions exist.
     */
    public function undo(Request $request, ActivityLog $activityLog): RedirectResponse
    {
        try {
            $restored = $this->promotionService->undo($activityLog, $request->user());
        } catch (DomainException $exception) {
            return back()->withErrors(['promotions' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.promotions.index')
            ->with('status', "Batch berhasil dibatalkan. {$restored} anggota dikembalikan ke data sebelumnya.");
    }
}
