<x-app-layout>
    <x-slot name="header">
        <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">
            Pinjaman Saya, Riwayat &amp; Denda
        </h1>
    </x-slot>

    <div class="space-y-5">
            @include('portal._alerts')

            @if ($member === null)
                <div class="bg-white rounded-xl border border-amber-200 p-6 text-sm text-amber-800">
                    Akun portal Anda belum ditautkan ke data anggota perpustakaan.
                </div>
            @else
                <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                    <h3 class="text-base font-semibold text-gray-900">Pinjaman Aktif ({{ $activeLoans->count() }})</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-4 py-3">Judul &amp; Barcode</th>
                                    <th class="px-4 py-3">Tanggal Pinjam</th>
                                    <th class="px-4 py-3">Jatuh Tempo</th>
                                    <th class="px-4 py-3">Perpanjangan</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($activeLoans as $item)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-gray-900">{{ $item->copy?->book?->title }}</div>
                                            <div class="text-xs font-mono text-gray-500">{{ $item->copy?->barcode }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-gray-600">{{ $item->loan?->loan_date?->format('d/m/Y') }}</td>
                                        <td class="px-4 py-3 font-medium {{ $item->due_date->isBefore(today()) ? 'text-rose-600' : 'text-gray-900' }}">
                                            {{ $item->due_date->format('d/m/Y') }}
                                        </td>
                                        <td class="px-4 py-3 text-gray-600">{{ $item->renew_count }} / {{ $member->memberType?->max_renewals }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <form method="POST" action="{{ route('portal.loans.renew', $item) }}">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-medium hover:bg-indigo-700">
                                                    Perpanjang
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">Tidak ada pinjaman aktif.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-semibold text-gray-900">Daftar Denda</h3>
                        <span class="text-sm font-semibold {{ $unpaidFinesTotal > 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                            Belum Lunas: Rp{{ number_format($unpaidFinesTotal, 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-4 py-3">Buku</th>
                                    <th class="px-4 py-3">Alasan</th>
                                    <th class="px-4 py-3">Nominal</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($fines as $fine)
                                    <tr>
                                        <td class="px-4 py-3">{{ $fine->loanItem?->copy?->book?->title ?? '-' }}</td>
                                        <td class="px-4 py-3">{{ $fine->reason?->label() }}</td>
                                        <td class="px-4 py-3 font-medium">Rp{{ number_format((float) $fine->amount, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3">{{ $fine->status?->label() }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-6 text-center text-gray-500">Tidak ada catatan denda.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                    <h3 class="text-base font-semibold text-gray-900">Riwayat Peminjaman Terakhir</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="px-4 py-3">Judul &amp; Barcode</th>
                                    <th class="px-4 py-3">Pinjam</th>
                                    <th class="px-4 py-3">Dikembalikan</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($loanHistory as $item)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-gray-900">{{ $item->copy?->book?->title }}</div>
                                            <div class="text-xs font-mono text-gray-500">{{ $item->copy?->barcode }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-gray-600">{{ $item->loan?->loan_date?->format('d/m/Y') }}</td>
                                        <td class="px-4 py-3 text-gray-600">{{ $item->returned_at?->format('d/m/Y') ?? '-' }}</td>
                                        <td class="px-4 py-3">{{ $item->return_status?->label() }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-6 text-center text-gray-500">Belum ada riwayat pengembalian.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
    </div>
</x-app-layout>
