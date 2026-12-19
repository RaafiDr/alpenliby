<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Rak Penyimpanan</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex justify-end">
            <a href="{{ route('admin.shelves.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                + Tambah Rak
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama Rak</th>
                        <th class="px-4 py-3">Ruangan / Lantai</th>
                        <th class="px-4 py-3">Eksemplar</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($shelves as $shelf)
                        <tr>
                            <td class="px-4 py-3 font-mono font-semibold text-slate-900">{{ $shelf->code }}</td>
                            <td class="px-4 py-3">{{ $shelf->name ?: '-' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $shelf->room ?: '-' }}</td>
                            <td class="px-4 py-3">{{ $shelf->copies_count }}</td>
                            <td class="px-4 py-3">
                                @if ($shelf->is_active)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700">Aktif</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <a href="{{ route('admin.shelves.edit', $shelf) }}" class="text-indigo-600 hover:text-indigo-800 font-medium">Ubah</a>
                                <form method="POST" action="{{ route('admin.shelves.destroy', $shelf) }}" class="inline" onsubmit="return confirm('Hapus rak ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:text-rose-800 font-medium">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada rak.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
