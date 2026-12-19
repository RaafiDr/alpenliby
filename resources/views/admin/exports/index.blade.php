<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Ekspor Data</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Unduh Data Perpustakaan</h2>
            <p class="text-sm text-slate-500">Pilih format Excel (.xlsx) atau CSV. Nama berkas menyertakan tanggal dan jam unduhan.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach ($types as $key => $label)
                <div class="rounded-lg border border-slate-200 p-4 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-medium text-slate-900">{{ $label }}</div>
                        <div class="text-xs text-slate-500">{{ $key }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.exports.download', ['type' => $key, 'format' => 'xlsx']) }}" class="inline-flex items-center rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700">
                            Excel
                        </a>
                        <a href="{{ route('admin.exports.download', ['type' => $key, 'format' => 'csv']) }}" class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                            CSV
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-admin-layout>
