<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
use App\Models\BookCopy;
use App\Models\Shelf;
use App\Services\StocktakeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StocktakeController extends Controller
{
    public function __construct(
        private readonly StocktakeService $stocktakeService,
    ) {}

    /**
     * Show the shelf stocktake scanner form.
     */
    public function index(Request $request): View
    {
        $selectedShelf = null;

        if ($request->filled('shelf_id')) {
            $selectedShelf = Shelf::query()->find($request->integer('shelf_id'));
        }

        return view('admin.stocktake.index', [
            'shelves' => Shelf::query()->where('is_active', true)->orderBy('code')->get(),
            'selectedShelf' => $selectedShelf,
            'shelfInventoryCount' => $selectedShelf !== null
                ? BookCopy::query()
                    ->where('shelf_id', $selectedShelf->id)
                    ->where('location', CopyLocation::DiRak->value)
                    ->where('status', CopyStatus::Tersedia->value)
                    ->count()
                : 0,
            'result' => session('stocktake'),
        ]);
    }

    /**
     * Compare scanned copies and optionally record shelf moves or lost items.
     */
    public function process(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shelf_id' => ['required', 'integer', 'exists:shelves,id'],
            'codes' => ['required', 'array', 'min:1'],
            'codes.*' => ['required', 'string', 'max:100'],
            'move_wrong_shelf' => ['sometimes', 'boolean'],
            'mark_missing' => ['sometimes', 'boolean'],
        ]);

        $shelf = Shelf::query()->findOrFail($validated['shelf_id']);

        $result = $this->stocktakeService->process(
            $shelf,
            $validated['codes'],
            $request->boolean('move_wrong_shelf'),
            $request->boolean('mark_missing'),
            $request->user(),
        );

        return redirect()
            ->route('admin.stocktake.index', ['shelf_id' => $shelf->id])
            ->with('stocktake', [
                'shelf' => [
                    'id' => $shelf->id,
                    'code' => $shelf->code,
                    'name' => $shelf->name,
                ],
                'scanned' => count($result['scanned']),
                'matched' => $this->rows($result['matched']),
                'wrong_shelf' => $this->rows($result['wrong_shelf']),
                'unavailable' => $this->rows($result['unavailable']),
                'unknown' => $result['unknown'],
                'missing' => $this->rows($result['missing']),
                'moved' => $result['moved'],
                'lost' => $result['lost'],
            ])
            ->with('status', "Stok opname rak {$shelf->code} selesai diproses.");
    }

    /**
     * Map copies to displayable rows.
     *
     * @param  array<int, BookCopy>  $copies
     * @return array<int, array{barcode: string, title: string, shelf: string}>
     */
    private function rows(array $copies): array
    {
        return collect($copies)->map(fn (BookCopy $copy): array => [
            'barcode' => $copy->barcode,
            'title' => $copy->book?->title ?? '-',
            'shelf' => $copy->shelf?->code ?? '-',
        ])->values()->all();
    }
}
