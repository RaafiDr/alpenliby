<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SanctionStatus;
use App\Enums\SanctionType;
use App\Http\Controllers\Controller;
use App\Models\MemberSanction;
use App\Services\SanctionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SanctionController extends Controller
{
    public function __construct(
        private readonly SanctionService $sanctionService,
    ) {}

    /**
     * Display the progressive sanction list.
     */
    public function index(Request $request): View
    {
        $status = $request->string('status', SanctionStatus::Aktif->value)->value();
        $type = $request->string('type')->value();

        $sanctions = MemberSanction::query()
            ->with(['member.memberType', 'creator'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($type !== '', fn ($query) => $query->where('type', $type))
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.sanctions.index', [
            'sanctions' => $sanctions,
            'selectedStatus' => $status,
            'selectedType' => $type,
            'statuses' => SanctionStatus::cases(),
            'types' => SanctionType::cases(),
        ]);
    }

    /**
     * Revoke an active sanction with a mandatory reason.
     */
    public function revoke(Request $request, MemberSanction $sanction): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:250'],
        ]);

        try {
            $this->sanctionService->revoke($sanction, $request->user(), $validated['reason']);
        } catch (DomainException $exception) {
            return back()->withErrors(['sanction' => $exception->getMessage()]);
        }

        return back()->with('status', "Sanksi #{$sanction->id} berhasil dicabut.");
    }
}
