<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Pratinjau Impor {{ $type->label() }}</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="text-sm text-slate-600">
                Berkas: <strong>{{ $fileName }}</strong> &middot;
                {{ $validation['total'] }} baris &middot;
                <span class="text-emerald-700">{{ $validation['valid'] }} valid</span> &middot;
                <span class="text-rose-700">{{ $validation['failed'] }} gagal</span>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.imports.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
                @if ($validation['valid'] > 0)
                    <form method="POST" action="{{ route('admin.imports.commit') }}">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}" />
                        <x-primary-button>Simpan {{ $validation['valid'] }} Baris Valid</x-primary-button>
                    </form>
                @endif
            </div>
        </div>

        <p class="text-xs text-slate-500">
            Hanya baris valid yang akan disimpan. Baris gagal tetap tercatat dan bisa diunduh setelah proses.
        </p>

        <div class="overflow-x-auto border border-slate-200 rounded-lg">
            <table class="min-w-full text-sm divide-y divide-slate-200">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-3 py-2 text-left">Baris</th>
                        <th class="px-3 py-2 text-left">Status</th>
                        <th class="px-3 py-2 text-left">Data / Masalah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach (array_slice($validation['rows'], 0, 200) as $row)
                        <tr class="{{ $row['errors'] !== [] ? 'bg-rose-50/50' : '' }}">
                            <td class="px-3 py-2 font-mono text-xs">{{ $row['row'] }}</td>
                            <td class="px-3 py-2">
                                @if ($row['errors'] === [])
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">Valid</span>
                                @else
                                    <span class="inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-xs font-medium text-rose-800">Gagal</span>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-xs text-slate-700">
                                <div class="font-mono break-all">
                                    @foreach ($row['data'] as $key => $value)
                                        <span class="text-slate-500">{{ $key }}=</span>{{ $value }}@if (! $loop->last) &middot; @endif
                                    @endforeach
                                </div>
                                @if ($row['errors'] !== [])
                                    <ul class="mt-1 list-disc list-inside text-rose-700">
                                        @foreach ($row['errors'] as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($validation['total'] > 200)
            <p class="text-xs text-slate-500">Menampilkan 200 baris pertama dari {{ $validation['total'] }} baris.</p>
        @endif
    </div>
</x-admin-layout>
