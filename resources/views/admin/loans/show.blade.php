<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Detail Peminjaman #{{ $loan->id }}</h1>
    </x-slot>

    @if ($activeSanctions->isNotEmpty())
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <div class="font-semibold">Anggota memiliki sanksi aktif</div>
            <ul class="mt-1 list-disc list-inside">
                @foreach ($activeSanctions as $sanction)
                    <li>{{ $sanction->type?->label() }} — {{ $sanction->reason }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <div class="text-xs text-slate-500">Peminjam</div>
                <h2 class="text-xl font-bold text-slate-900">{{ $loan->member?->name }}</h2>
                <div class="text-sm text-slate-600">
                    <span class="font-mono">{{ $loan->member?->member_code }}</span>
                    &bull; {{ $loan->member?->memberType?->name }}
                    &bull; Tanggal Pinjam: {{ $loan->loan_date?->format('d/m/Y') }}
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('admin.loans.receipt-pdf', $loan) }}" target="_blank" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                    Cetak Bukti Pinjam (PDF)
                </a>
                <a href="{{ route('admin.loans.create') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50">
                    + Transaksi Baru
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            @php
                $maxRenewals = (int) ($loan->member?->memberType?->max_renewals ?? 0);
            @endphp
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Barcode</th>
                        <th class="px-4 py-3">Judul Buku</th>
                        <th class="px-4 py-3">Jatuh Tempo</th>
                        <th class="px-4 py-3">Perpanjangan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($loan->items as $item)
                        <tr>
                            <td class="px-4 py-3 font-mono font-semibold">{{ $item->copy?->barcode }}</td>
                            <td class="px-4 py-3">{{ $item->copy?->book?->title }}</td>
                            <td class="px-4 py-3">
                                <div>{{ $item->due_date?->format('d/m/Y') }}</div>
                                @if ($item->due_date_original && $item->due_date_original->format('Y-m-d') !== $item->due_date?->format('Y-m-d'))
                                    <div class="text-[11px] text-slate-500">Awal: {{ $item->due_date_original->format('d/m/Y') }}</div>
                                @endif
                                @if ($item->adjust_note)
                                    <div class="text-[11px] text-amber-600">{{ $item->adjust_note }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $item->renew_count }} / {{ $maxRenewals }} kali
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $item->isActive() ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $item->return_status?->label() }}
                                </span>
                                @if ($item->returned_at)
                                    <span class="text-xs text-slate-500 ml-1">({{ $item->returned_at->format('d/m/Y') }})</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center justify-end gap-3">
                                    @if ($item->isActive())
                                        <a href="{{ route('admin.returns.create', ['code' => $item->copy?->barcode]) }}" class="text-indigo-600 hover:text-indigo-800 font-medium">
                                            Proses Kembali
                                        </a>
                                        @if ($item->renew_count < $maxRenewals)
                                            <form method="POST" action="{{ route('admin.loans.items.renew', $item) }}" onsubmit="return confirm('Perpanjang pinjaman eksemplar ini?')">
                                                @csrf
                                                <button type="submit" class="text-emerald-600 hover:text-emerald-800 font-medium">Perpanjang</button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
