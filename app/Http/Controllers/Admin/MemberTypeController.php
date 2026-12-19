<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MemberTypeRequest;
use App\Models\ActivityLog;
use App\Models\MemberType;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MemberTypeController extends Controller
{
    /**
     * Display a listing of member types.
     */
    public function index(): View
    {
        $memberTypes = MemberType::query()
            ->withCount('members')
            ->orderBy('name')
            ->get();

        return view('admin.member-types.index', [
            'memberTypes' => $memberTypes,
        ]);
    }

    /**
     * Show the form for creating a new member type.
     */
    public function create(): View
    {
        return view('admin.member-types.create');
    }

    /**
     * Store a newly created member type.
     */
    public function store(MemberTypeRequest $request): RedirectResponse
    {
        $memberType = MemberType::query()->create($request->validated());

        ActivityLog::record('member_type.created', "Menambahkan jenis anggota {$memberType->name}.");

        return redirect()
            ->route('admin.member-types.index')
            ->with('status', 'Jenis anggota berhasil ditambahkan.');
    }

    /**
     * Show the form for editing a member type.
     */
    public function edit(MemberType $memberType): View
    {
        return view('admin.member-types.edit', [
            'memberType' => $memberType,
        ]);
    }

    /**
     * Update the specified member type.
     */
    public function update(MemberTypeRequest $request, MemberType $memberType): RedirectResponse
    {
        $memberType->update($request->validated());

        ActivityLog::record('member_type.updated', "Memperbarui jenis anggota {$memberType->name}.");

        return redirect()
            ->route('admin.member-types.index')
            ->with('status', 'Jenis anggota berhasil diperbarui.');
    }

    /**
     * Delete the specified member type if no members use it.
     */
    public function destroy(MemberType $memberType): RedirectResponse
    {
        if ($memberType->members()->withTrashed()->exists()) {
            return back()->withErrors(['member_type' => 'Jenis anggota masih digunakan oleh data anggota dan tidak dapat dihapus.']);
        }

        $name = $memberType->name;
        $memberType->delete();

        ActivityLog::record('member_type.deleted', "Menghapus jenis anggota {$name}.");

        return redirect()
            ->route('admin.member-types.index')
            ->with('status', 'Jenis anggota berhasil dihapus.');
    }
}
