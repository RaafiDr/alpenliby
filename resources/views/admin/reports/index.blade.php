<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Laporan Perpustakaan</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-5">
        <form method="GET" action="{{ route('admin.reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div class="lg:col-span-2">
                <x-input-label for="type" value="Jenis Laporan (13 Laporan)" />
                <select id="type" name="type" class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach ($catalog as $key => $meta)
                        <option value="{{ $key }}" @selected($report['key'] === $key)>{{ $meta['title'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <x-input-label for="start_date" value="Dari Tanggal" />
                <x-text-input id="start_date" name="start_date" type="date" class="mt-1 block w-full" :value="$report['start_date']" />
            </div>

            <div>
                <x-input-label for="end_date" value="Sampai Tanggal" />
                <x-text-input id="end_date" name="end_date" type="date" class="mt-1 block w-full" :value="$report['end_date']" />
            </div>

            <div class="flex items-center gap-2">
                @if ($report['key'] === 'peminjaman')
                    <select name="granularity" class="rounded-lg border-slate-300 text-sm">
                        <option value="daily" @selected($report['granularity'] === 'daily')>Harian</option>
                        <option value="monthly" @selected($report['granularity'] === 'monthly')>Bulanan</option>
                    </select>
                @endif
                <x-primary-button type="submit">Tampilkan</x-primary-button>
            </div>
        </form>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-3 border-t border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">{{ $report['title'] }}</h2>
                <p class="text-xs text-slate-500">{{ $report['description'] }}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a
                    href="{{ route('admin.reports.pdf', ['type' => $report['key'], 'start_date' => $report['start_date'], 'end_date' => $report['end_date'], 'granularity' => $report['granularity']]) }}"
                    target="_blank"
                    class="px-3 py-2 rounded-lg bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700"
                >
                    Ekspor PDF
                </a>
                <a
                    href="{{ route('admin.reports.excel', ['type' => $report['key'], 'start_date' => $report['start_date'], 'end_date' => $report['end_date'], 'granularity' => $report['granularity']]) }}"
                    class="px-3 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700"
                >
                    Ekspor Excel
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @foreach ($report['summary'] as $label => $value)
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <div class="text-xs text-slate-500 uppercase tracking-wide">{{ $label }}</div>
                    <div class="mt-1 text-lg font-bold text-slate-900">{{ $value }}</div>
                </div>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        @foreach ($report['headings'] as $heading)
                            <th class="px-4 py-3">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($report['rows'] as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td class="px-4 py-3 text-slate-700">{{ $cell }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($report['headings']) }}" class="px-4 py-6 text-center text-slate-500">
                                Tidak ada data untuk periode yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
