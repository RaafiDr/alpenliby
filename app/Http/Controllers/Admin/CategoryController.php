<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Display a listing of book categories.
     */
    public function index(): View
    {
        $categories = Category::query()
            ->withCount('books')
            ->orderBy('name')
            ->get();

        return view('admin.categories.index', [
            'categories' => $categories,
        ]);
    }

    /**
     * Show the form for creating a new category.
     */
    public function create(): View
    {
        return view('admin.categories.create');
    }

    /**
     * Store a newly created category.
     */
    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = Category::query()->create([
            'name' => $request->validated('name'),
            'is_reference' => $request->boolean('is_reference'),
        ]);

        ActivityLog::record('category.created', "Menambahkan kategori {$category->name}.");

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'Kategori berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified category.
     */
    public function edit(Category $category): View
    {
        return view('admin.categories.edit', [
            'category' => $category,
        ]);
    }

    /**
     * Update the specified category.
     */
    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update([
            'name' => $request->validated('name'),
            'is_reference' => $request->boolean('is_reference'),
        ]);

        ActivityLog::record('category.updated', "Memperbarui kategori {$category->name}.");

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'Kategori berhasil diperbarui.');
    }

    /**
     * Remove the specified category.
     */
    public function destroy(Category $category): RedirectResponse
    {
        if ($category->books()->withTrashed()->exists()) {
            return back()->withErrors(['category' => 'Kategori masih digunakan oleh data buku.']);
        }

        $name = $category->name;
        $category->delete();

        ActivityLog::record('category.deleted', "Menghapus kategori {$name}.");

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'Kategori berhasil dihapus.');
    }
}
