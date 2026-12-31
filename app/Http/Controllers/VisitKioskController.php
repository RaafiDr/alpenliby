<?php

namespace App\Http\Controllers;

use App\Enums\VisitMethod;
use App\Enums\VisitPurpose;
use App\Models\LibraryHour;
use App\Models\LibrarySetting;
use App\Models\Member;
use App\Models\Visit;
use App\Services\VisitService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VisitKioskController extends Controller
{
    public function __construct(
        private readonly VisitService $visitService,
    ) {}

    /**
     * Display the standalone self-service visit kiosk for students and guests.
     */
    public function index(): View
    {
        $summary = Visit::query()
            ->whereDate('visited_at', today())
            ->selectRaw('purpose, COUNT(*) as total')
            ->groupBy('purpose')
            ->pluck('total', 'purpose');

        $recentVisits = Visit::query()
            ->with('member')
            ->whereDate('visited_at', today())
            ->orderByDesc('visited_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        $todayHours = LibraryHour::query()->find((int) now()->dayOfWeek);

        return view('kiosk.visits', [
            'purposes' => VisitPurpose::cases(),
            'summary' => $summary,
            'todayTotal' => (int) $summary->sum(),
            'uniqueMembers' => Visit::query()
                ->whereDate('visited_at', today())
                ->whereNotNull('member_id')
                ->distinct('member_id')
                ->count('member_id'),
            'guestCount' => Visit::query()
                ->whereDate('visited_at', today())
                ->whereNull('member_id')
                ->count(),
            'recentVisits' => $recentVisits,
            'todayHours' => $todayHours,
            'dedupeMinutes' => (int) (LibrarySetting::getValue('visit_dedupe_minutes', '30') ?? '30'),
        ]);
    }

    /**
     * Return privacy-safe member name suggestions as soon as 1+ characters are typed.
     */
    public function searchMembers(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if ($query === '' || preg_match('/^[A-Z]{2,10}-/', strtoupper($query)) === 1 || str_contains($query, '/')) {
            return response()->json([]);
        }

        $members = Member::query()
            ->with('memberType')
            ->where('name', 'like', "%{$query}%")
            ->orderByRaw('CASE WHEN LOWER(name) LIKE ? THEN 0 ELSE 1 END', [mb_strtolower($query).'%'])
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->map(fn (Member $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'initials' => $member->initials(),
                'class_name' => $member->class_name,
                'member_type' => $member->memberType?->name ?? 'Anggota',
            ])
            ->values();

        return response()->json($members);
    }

    /**
     * Record a self-service member visit via QR scan or selected member name.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'member_id' => ['nullable', 'integer', 'exists:members,id'],
            'code' => ['required_without:member_id', 'nullable', 'string', 'max:100'],
            'purpose' => ['required', Rule::enum(VisitPurpose::class)],
        ]);

        $purpose = VisitPurpose::from($validated['purpose']);

        try {
            if (! empty($validated['member_id'])) {
                $member = Member::query()->findOrFail((int) $validated['member_id']);
                $result = $this->visitService->recordMemberVisit(
                    $member,
                    $purpose,
                    VisitMethod::Manual,
                    $request->user(),
                );
            } else {
                $result = $this->visitService->recordScan(
                    (string) ($validated['code'] ?? ''),
                    $purpose,
                    $request->user(),
                );
            }
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['code' => $exception->getMessage()]);
        }

        $member = $result['member'];
        $visit = $result['visit'];

        return redirect()
            ->route('kiosk.visits.index')
            ->with('kiosk_feedback', [
                'is_guest' => false,
                'name' => $member->name,
                'initials' => $member->initials(),
                'code' => $member->member_code,
                'class_name' => $member->class_name,
                'purpose_label' => $purpose->label(),
                'visited_time' => $visit->visited_at?->format('H:i') ?? now()->format('H:i'),
                'duplicate' => $result['duplicate'],
                'warning' => $result['warning'],
            ]);
    }

    /**
     * Record a self-service visit for a non-member guest.
     */
    public function storeGuest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'visitor_name' => ['required', 'string', 'max:100'],
            'guest_institution' => ['required', 'string', 'max:150'],
            'guest_position' => ['required', 'string', 'max:100'],
            'purpose_note' => ['required', 'string', 'max:255'],
        ]);

        $visit = $this->visitService->recordGuest(
            $validated['visitor_name'],
            VisitPurpose::Lainnya,
            $request->user(),
            null,
            $validated['purpose_note'],
            $validated['guest_institution'],
            $validated['guest_position'],
        );

        return redirect()
            ->route('kiosk.visits.index')
            ->with('kiosk_feedback', [
                'is_guest' => true,
                'name' => $visit->visitor_name,
                'initials' => 'TM',
                'code' => 'Tamu Non-Anggota',
                'class_name' => $visit->guestAffiliation(),
                'purpose_label' => $visit->displayPurpose(),
                'visited_time' => $visit->visited_at?->format('H:i') ?? now()->format('H:i'),
                'duplicate' => false,
                'warning' => null,
            ]);
    }
}
