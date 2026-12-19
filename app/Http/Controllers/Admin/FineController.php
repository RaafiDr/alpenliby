<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FineStatus;
use App\Http\Controllers\Controller;
use App\Models\Fine;
use App\Services\ReturnService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FineController extends Controller
{
    public function __construct(
        private readonly ReturnService $returnService,
    ) {}

    /**
     * Display a listing of fines filtered by status.
     */
    public function index(Request $request): View
    {
        $status = $request->string('status', FineStatus::BelumBayar->value)->value();

        $fines = Fine::query()
            ->with(['member', 'loanItem.copy.book'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.fines.index', [
            'fines' => $fines,
            'selectedStatus' => $status,
            'statuses' => FineStatus::cases(),
        ]);
    }

    /**
     * Mark a fine as paid.
     */
    public function pay(Request $request, Fine $fine): RedirectResponse
    {
        try {
            $this->returnService->payFine($fine, $request->user(), $request->input('note'));
        } catch (DomainException $exception) {
            return back()->withErrors(['fine' => $exception->getMessage()]);
        }

        return back()->with('status', "Denda #{$fine->id} berhasil dilunasi.");
    }

    /**
     * Waive a fine with a mandatory reason.
     */
    public function waive(Request $request, Fine $fine): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->returnService->waiveFine($fine, $request->user(), $validated['reason']);
        } catch (DomainException $exception) {
            return back()->withErrors(['fine' => $exception->getMessage()]);
        }

        return back()->with('status', "Denda #{$fine->id} berhasil dibebaskan.");
    }
}
