<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Impor &amp; Ekspor Data</h1>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Unggah Berkas Impor</h2>
                <p class="text-sm text-slate-500">Unggah Excel/CSV, sistem akan memvalidasi semua baris sebelum menyimpan.</p>
            </div>

            <form method="POST" action="{{ route('admin.imports.preview') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <x-input-label for="type" value="Jenis Impor" />
                    <select id="type" name="type" class="mt-1 block w-full rounded-lg border-slate-300 text-sm" required>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="file" value="Berkas (.xlsx, .xls, .csv)" />
                    <input id="file" name="file" type="file" accept=".xlsx,.xls,.csv,.txt" class="mt-1 block w-full text-sm text-slate-700" required />
                </div>

                <div class="flex justify-end">
                    <x-primary-button>Unggah &amp; Pratinjau</x-primary-button>
                </div>
            </form>

            <div class="border-t border-slate-200 pt-4">
                <h3 class="text-sm font-semibold text-slate-900">Template Impor</h3>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($types as $type)
                        <a href="{{ route('admin.imports.template', $type->value) }}" class="inline-flex items-center rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                            {{ $type->label() }} (.xlsx)
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-3">
            <h2 class="text-base font-semibold text-slate-900">Ekspor Cepat</h2>
            <p class="text-sm text-slate-500">Unduh data master dan transaksi dalam format Excel atau CSV.</p>
            <a href="{{ route('admin.exports.index') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                Buka Halaman Ekspor
            </a>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <h2 class="text-base font-semibold text-slate-900">Riwayat Impor</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm divide-y divide-slate-200">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Waktu</th>
                        <th class="px-4 py-3 text-left">Jenis</th>
                        <th class="px-4 py-3 text-left">Berkas</th>
                        <th class="px-4 py-3 text-right">Total</th>
                        <th class="px-4 py-3 text-right">Berhasil</th>
                        <th class="px-4 py-3 text-right">Gagal</th>
                        <th class="px-4 py-3 text-left">Petugas</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-4 py-3 text-slate-600">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">{{ $log->type?->label() }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $log->file_name ?? '-' }}</td>
                            <td class="px-4 py-3 text-right">{{ $log->total_rows }}</td>
                            <td class="px-4 py-3 text-right text-emerald-700">{{ $log->success_rows }}</td>
                            <td class="px-4 py-3 text-right {{ $log->failed_rows > 0 ? 'text-rose-700 font-semibold' : 'text-slate-500' }}">{{ $log->failed_rows }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $log->user?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.imports.show', $log) }}" class="text-indigo-600 hover:underline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-500">Belum ada riwayat impor.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $logs->links() }}</div>
    </div>
</x-admin-layout>
