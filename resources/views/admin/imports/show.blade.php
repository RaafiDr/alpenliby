<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Detail Impor #{{ $log->id }}</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
            <div>
                <div class="text-xs text-slate-500">Jenis</div>
                <div class="font-medium">{{ $log->type?->label() }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Berkas</div>
                <div class="font-medium break-all">{{ $log->file_name ?? '-' }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Waktu / Petugas</div>
                <div class="font-medium">{{ $log->created_at?->format('d/m/Y H:i') }} &middot; {{ $log->user?->name ?? '-' }}</div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">{{ $log->total_rows }} total</span>
            <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-medium text-emerald-800">{{ $log->success_rows }} berhasil</span>
            <span class="inline-flex rounded-full bg-rose-100 px-3 py-1 text-xs font-medium text-rose-800">{{ $log->failed_rows }} gagal</span>
            @if ($log->failed_rows > 0)
                <a href="{{ route('admin.imports.failed', $log) }}" class="ml-auto inline-flex items-center rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                    Unduh Baris Gagal (CSV)
                </a>
            @endif
        </div>

        @if ($log->failed_rows > 0)
            <div class="overflow-x-auto border border-slate-200 rounded-lg">
                <table class="min-w-full text-sm divide-y divide-slate-200">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-2 text-left">Baris</th>
                            <th class="px-3 py-2 text-left">Data</th>
                            <th class="px-3 py-2 text-left">Kesalahan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($log->failedRows() as $row)
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">{{ $row['row'] ?? '-' }}</td>
                                <td class="px-3 py-2 text-xs font-mono break-all">{{ json_encode($row['data'] ?? [], JSON_UNESCAPED_UNICODE) }}</td>
                                <td class="px-3 py-2 text-xs text-rose-700">
                                    <ul class="list-disc list-inside">
                                        @foreach ($row['errors'] ?? [] as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-sm text-slate-500">Tidak ada baris gagal pada impor ini.</p>
        @endif

        <div class="flex justify-end">
            <a href="{{ route('admin.imports.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali ke Impor</a>
        </div>
    </div>
</x-admin-layout>
