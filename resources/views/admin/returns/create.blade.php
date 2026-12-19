<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Pengembalian Buku</h1>
    </x-slot>

    <div class="space-y-6">
        <div class="max-w-3xl space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <form method="GET" action="{{ route('admin.returns.create') }}" class="space-y-2">
                <x-scanner-input
                    id="code"
                    name="code"
                    label="Scan barcode atau QR token eksemplar"
                    placeholder="Scan barcode atau QR token eksemplar..."
                    value="{{ $code }}"
                    auto-submit
                    required
                    autofocus
                >
                    <x-slot:actions>
                        <x-primary-button type="submit">Cari Pinjaman</x-primary-button>
                    </x-slot:actions>
                </x-scanner-input>
            </form>

            @if ($lookupError)
                <div class="rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
                    {{ $lookupError }}
                </div>
            @endif
        </div>

        @if ($activeItem !== null)
            @if ($activeSanctions->isNotEmpty())
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <div class="font-semibold">Peminjam memiliki sanksi aktif</div>
                    <ul class="mt-1 list-disc list-inside">
                        @foreach ($activeSanctions as $sanction)
                            <li>{{ $sanction->type?->label() }} — {{ $sanction->reason }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
                <div class="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="font-mono text-xs text-indigo-600 font-semibold">{{ $activeItem->copy->barcode }}</div>
                        <h2 class="text-lg font-bold text-slate-900">{{ $activeItem->copy->book?->title }}</h2>
                        <div class="text-sm text-slate-600">
                            Peminjam: <span class="font-medium text-slate-900">{{ $activeItem->loan->member?->name }}</span>
                            ({{ $activeItem->loan->member?->member_code }})
                        </div>
                    </div>
                    <div class="text-sm sm:text-right">
                        <div class="text-xs text-slate-500">Jatuh Tempo</div>
                        <div class="font-semibold {{ $estimate['late_days'] > 0 ? 'text-rose-600' : 'text-slate-900' }}">
                            {{ $activeItem->due_date->format('d/m/Y') }}
                        </div>
                        @if ($estimate['late_days'] > 0)
                            <div class="text-xs text-rose-600 font-medium">
                                Terlambat {{ $estimate['late_days'] }} hari buka &bull; Perkiraan denda Rp{{ number_format($estimate['amount'], 0, ',', '.') }}
                            </div>
                        @else
                            <div class="text-xs text-emerald-600 font-medium">Tepat waktu (tanpa denda)</div>
                        @endif
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.returns.store') }}" x-data="{ status: 'kembali' }" class="space-y-4">
                    @csrf
                    <input type="hidden" name="loan_item_id" value="{{ $activeItem->id }}" />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="return_status" value="Kondisi Saat Kembali" />
                            <select id="return_status" name="return_status" x-model="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="kembali">Baik (Tersedia kembali)</option>
                                <option value="rusak">Rusak (Kirim perbaikan)</option>
                                <option value="hilang">Hilang (Harga buku + biaya admin)</option>
                            </select>
                        </div>

                        <div x-show="status !== 'kembali'" style="display: none;">
                            <x-input-label for="fee_amount" value="Biaya Kerusakan / Administrasi Hilang (Rp)" />
                            <x-text-input id="fee_amount" name="fee_amount" type="number" min="0" step="500" class="mt-1 block w-full" value="0" />
                            @if ($activeItem->copy->book?->price)
                                <p class="mt-1 text-xs text-slate-500">Harga buku tercatat: Rp{{ number_format((float) $activeItem->copy->book->price, 0, ',', '.') }}</p>
                            @endif
                        </div>
                    </div>

                    <div>
                        <x-input-label for="note" value="Catatan (Opsional)" />
                        <x-text-input id="note" name="note" type="text" class="mt-1 block w-full" />
                    </div>

                    <div class="flex items-center gap-2">
                        <input id="pay_now" name="pay_now" type="checkbox" value="1" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                        <label for="pay_now" class="text-sm text-slate-700">Tandai denda langsung lunas jika ada tagihan</label>
                    </div>

                    <div class="pt-2">
                        <x-primary-button>Proses Pengembalian</x-primary-button>
                    </div>
                </form>
            </div>
        @endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Riwayat Pengembalian Terbaru</h2>
                    <p class="text-xs text-slate-500">Daftar buku yang telah diproses pengembaliannya.</p>
                </div>
                <a href="{{ route('admin.loans.index', ['filter' => 'returned']) }}" class="text-xs font-semibold text-sky-600 hover:text-sky-800">
                    Lihat Semua di Daftar Pinjaman &rarr;
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Tgl Kembali</th>
                            <th class="px-4 py-3">Anggota</th>
                            <th class="px-4 py-3">Buku &amp; Barcode</th>
                            <th class="px-4 py-3">Kondisi / Status</th>
                            <th class="px-4 py-3">Denda</th>
                            <th class="px-4 py-3 text-right">Transaksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentReturns as $returnedItem)
                            @php
                                $statusValue = $returnedItem->return_status?->value;
                                $badgeClass = match ($statusValue) {
                                    'kembali' => 'bg-emerald-50 text-emerald-700',
                                    'rusak' => 'bg-amber-50 text-amber-700',
                                    'hilang' => 'bg-rose-50 text-rose-700',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                                $fineAmount = (float) $returnedItem->fines->sum('amount');
                            @endphp
                            <tr>
                                <td class="px-4 py-3 text-slate-700 whitespace-nowrap">
                                    {{ $returnedItem->returned_at?->format('d/m/Y') ?? '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $returnedItem->loan?->member?->name ?? '-' }}</div>
                                    <div class="text-xs font-mono text-slate-500">{{ $returnedItem->loan?->member?->member_code ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $returnedItem->copy?->book?->title ?? '-' }}</div>
                                    <div class="text-xs font-mono text-slate-500">{{ $returnedItem->copy?->barcode ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badgeClass }}">
                                        {{ $returnedItem->return_status?->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($fineAmount > 0)
                                        <span class="font-semibold text-slate-900">Rp{{ number_format($fineAmount, 0, ',', '.') }}</span>
                                        <span class="block text-[11px] text-slate-500">{{ $returnedItem->fines->first()?->status?->label() }}</span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.loans.show', $returnedItem->loan_id) }}" class="text-xs font-medium text-sky-600 hover:underline">
                                        #{{ $returnedItem->loan_id }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada data pengembalian buku.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
