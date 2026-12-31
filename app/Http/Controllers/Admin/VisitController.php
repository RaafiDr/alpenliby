<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VisitPurpose;
use App\Http\Controllers\Controller;
use App\Models\Visit;
use App\Services\VisitService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VisitController extends Controller
{
    public function __construct(
        private readonly VisitService $visitService,
    ) {}

    /**
     * Show the entrance kiosk and today's visit log.
     */
    public function index(): View
    {
        $visits = Visit::query()
            ->with('member')
            ->whereDate('visited_at', today())
            ->orderByDesc('visited_at')
            ->paginate(20);

        $summary = Visit::query()
            ->whereDate('visited_at', today())
            ->selectRaw('purpose, COUNT(*) as total')
            ->groupBy('purpose')
            ->pluck('total', 'purpose');

        return view('admin.visits.index', [
            'visits' => $visits,
            'summary' => $summary,
            'purposes' => VisitPurpose::cases(),
            'todayTotal' => $summary->sum(),
            'uniqueMembers' => Visit::query()
                ->whereDate('visited_at', today())
                ->whereNotNull('member_id')
                ->distinct('member_id')
                ->count('member_id'),
        ]);
    }

    /**
     * Record a member visit from a scanned card.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:100'],
            'purpose' => ['required', Rule::enum(VisitPurpose::class)],
        ]);

        try {
            $result = $this->visitService->recordScan(
                $validated['code'],
                VisitPurpose::from($validated['purpose']),
                $request->user(),
            );
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['code' => $exception->getMessage()]);
        }

        $member = $result['member'];
        $message = $result['duplicate']
            ? "Kunjungan {$member->name} sudah tercatat dalam 30 menit terakhir. Tidak ada baris baru."
            : "Kunjungan {$member->name} ({$member->member_code}) berhasil dicatat.";

        if ($result['warning'] !== null) {
            $message .= ' '.$result['warning'];
        }

        return redirect()
            ->route('admin.visits.index')
            ->with('status', $message)
            ->with('visit_warning', $result['warning']);
    }

    /**
     * Record a manual visit for a non-member guest.
     */
    public function storeGuest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'visitor_name' => ['required', 'string', 'max:100'],
            'guest_institution' => ['nullable', 'string', 'max:150'],
            'guest_position' => ['nullable', 'string', 'max:100'],
            'purpose_note' => ['required_without:purpose', 'nullable', 'string', 'max:255'],
            'purpose' => ['nullable', Rule::enum(VisitPurpose::class)],
        ]);

        $purpose = ! empty($validated['purpose'])
            ? VisitPurpose::from($validated['purpose'])
            : VisitPurpose::Lainnya;

        $this->visitService->recordGuest(
            $validated['visitor_name'],
            $purpose,
            $request->user(),
            null,
            $validated['purpose_note'] ?? null,
            $validated['guest_institution'] ?? null,
            $validated['guest_position'] ?? null,
        );

        return redirect()
            ->route('admin.visits.index')
            ->with('status', "Kunjungan tamu {$validated['visitor_name']} berhasil dicatat.");
    }
}
