<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShelfRequest;
use App\Models\ActivityLog;
use App\Models\Shelf;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShelfController extends Controller
{
    /**
     * Display a listing of physical shelves.
     */
    public function index(): View
    {
        $shelves = Shelf::query()
            ->withCount('copies')
            ->orderBy('code')
            ->get();

        return view('admin.shelves.index', [
            'shelves' => $shelves,
        ]);
    }

    /**
     * Show the form for creating a new shelf.
     */
    public function create(): View
    {
        return view('admin.shelves.create');
    }

    /**
     * Store a newly created shelf.
     */
    public function store(ShelfRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $shelf = Shelf::query()->create([
            'code' => $validated['code'],
            'name' => $validated['name'] ?? null,
            'room' => $validated['room'] ?? null,
            'note' => $validated['note'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        ActivityLog::record('shelf.created', "Menambahkan rak {$shelf->code}.");

        return redirect()
            ->route('admin.shelves.index')
            ->with('status', 'Rak berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified shelf.
     */
    public function edit(Shelf $shelf): View
    {
        return view('admin.shelves.edit', [
            'shelf' => $shelf,
        ]);
    }

    /**
     * Update the specified shelf.
     */
    public function update(ShelfRequest $request, Shelf $shelf): RedirectResponse
    {
        $validated = $request->validated();
        $shelf->update([
            'code' => $validated['code'],
            'name' => $validated['name'] ?? null,
            'room' => $validated['room'] ?? null,
            'note' => $validated['note'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLog::record('shelf.updated', "Memperbarui rak {$shelf->code}.");

        return redirect()
            ->route('admin.shelves.index')
            ->with('status', 'Rak berhasil diperbarui.');
    }

    /**
     * Remove the specified shelf.
     */
    public function destroy(Shelf $shelf): RedirectResponse
    {
        if ($shelf->copies()->withTrashed()->exists()) {
            return back()->withErrors(['shelf' => 'Rak masih menampung eksemplar buku dan tidak dapat dihapus.']);
        }

        $code = $shelf->code;
        $shelf->delete();

        ActivityLog::record('shelf.deleted', "Menghapus rak {$code}.");

        return redirect()
            ->route('admin.shelves.index')
            ->with('status', 'Rak berhasil dihapus.');
    }
}
