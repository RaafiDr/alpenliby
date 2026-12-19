<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Manajemen Denda</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex items-center justify-between">
            <form method="GET" action="{{ route('admin.fines.index') }}" class="flex items-center gap-2">
                <select name="status" class="rounded-lg border-slate-300 text-sm">
                    <option value="all" @selected($selectedStatus === 'all')>Semua Status</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected($selectedStatus === $statusOption->value)>{{ $statusOption->label() }}</option>
                    @endforeach
                </select>
                <x-secondary-button type="submit">Filter</x-secondary-button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Anggota</th>
                        <th class="px-4 py-3">Buku</th>
                        <th class="px-4 py-3">Alasan &amp; Rincian</th>
                        <th class="px-4 py-3">Nominal</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($fines as $fine)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $fine->member?->name }}</div>
                                <div class="text-xs font-mono text-slate-500">{{ $fine->member?->member_code }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div>{{ $fine->loanItem?->copy?->book?->title }}</div>
                                <div class="text-xs font-mono text-slate-500">{{ $fine->loanItem?->copy?->barcode }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <div class="font-medium text-slate-800">{{ $fine->reason?->label() }}</div>
                                @if ($fine->late_days > 0)
                                    <div>{{ $fine->late_days }} hari &times; Rp{{ number_format((float) $fine->rate_applied, 0, ',', '.') }}</div>
                                @endif
                                @if ($fine->note)
                                    <div class="text-slate-500">{{ $fine->note }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-semibold text-slate-900">
                                Rp{{ number_format((float) $fine->amount, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $fine->status?->value === 'belum_bayar' ? 'bg-rose-50 text-rose-700' : ($fine->status?->value === 'lunas' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-700') }}">
                                    {{ $fine->status?->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-y-2">
                                @if ($fine->status?->value === 'belum_bayar')
                                    <form method="POST" action="{{ route('admin.fines.pay', $fine) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded-md bg-emerald-600 text-white text-xs font-medium hover:bg-emerald-700">
                                            Lunasi
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.fines.waive', $fine) }}" class="inline-flex items-center gap-1 ml-1">
                                        @csrf
                                        <input type="text" name="reason" required placeholder="Alasan bebas..." class="w-32 rounded-md border-slate-300 text-xs py-1" />
                                        <button type="submit" class="px-2.5 py-1 rounded-md border border-slate-300 text-slate-700 text-xs font-medium hover:bg-slate-50">
                                            Bebaskan
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">{{ $fine->paid_at?->format('d/m/Y H:i') ?? 'Selesai' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-500">Tidak ada data denda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $fines->links() }}
        </div>
    </div>
</x-admin-layout>
