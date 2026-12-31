<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Daftar Pinjaman</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <form method="GET" action="{{ route('admin.loans.index') }}" class="flex flex-wrap items-center gap-2">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari barcode, judul, anggota..."
                    class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <select name="filter" class="rounded-lg border-slate-300 text-sm">
                    <option value="active" @selected($filter === 'active')>Sedang Dipinjam</option>
                    <option value="due_soon" @selected($filter === 'due_soon')>Mendekati Jatuh Tempo (H-{{ $dueReminderDays ?? 2 }})</option>
                    <option value="overdue" @selected($filter === 'overdue')>Terlambat</option>
                    <option value="returned" @selected($filter === 'returned')>Sudah Dikembalikan</option>
                    <option value="all" @selected($filter === 'all')>Semua Riwayat</option>
                </select>
                <x-secondary-button type="submit">Filter</x-secondary-button>
            </form>

            <a href="{{ route('admin.loans.create') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                + Peminjaman Baru
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Transaksi</th>
                        <th class="px-4 py-3">Anggota</th>
                        <th class="px-4 py-3">Buku &amp; Barcode</th>
                        <th class="px-4 py-3">Jatuh Tempo</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        @php
                            $isOverdue = $item->isActive() && $item->due_date->isBefore(today());
                            $daysLeft = $item->due_date !== null ? (int) today()->diffInDays($item->due_date, false) : 99;
                            $isDueSoon = $item->isActive() && ! $isOverdue && $daysLeft <= ($dueReminderDays ?? 2);
                            $member = $item->loan?->member;
                            $bookTitle = $item->copy?->book?->title ?? $item->copy?->barcode ?? '-';
                            $waUrl = ($item->isActive() && ($isDueSoon || $isOverdue) && $member !== null)
                                ? \App\Services\MemberNotifier::buildWhatsappWebUrl(
                                    $member,
                                    \App\Services\MemberNotifier::buildDueReminderMessage($member, $bookTitle, $item->due_date, $daysLeft),
                                )
                                : null;
                        @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.loans.show', $item->loan) }}" class="font-medium text-indigo-600 hover:underline">#{{ $item->loan_id }}</a>
                                <div class="text-xs text-slate-500">{{ $item->loan->loan_date?->format('d/m/Y') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $member?->name }}</div>
                                <div class="text-xs font-mono text-slate-500">{{ $member?->member_code }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $item->copy?->book?->title }}</div>
                                <div class="text-xs font-mono text-slate-500">{{ $item->copy?->barcode }}</div>
                            </td>
                            <td class="px-4 py-3 {{ $isOverdue ? 'text-rose-600 font-semibold' : ($isDueSoon ? 'text-amber-700 font-semibold' : 'text-slate-700') }}">
                                {{ $item->due_date?->format('d/m/Y') }}
                                @if ($isOverdue)
                                    <span class="block text-[11px]">Lewat jatuh tempo</span>
                                @elseif ($isDueSoon)
                                    <span class="block text-[11px]">{{ $daysLeft === 0 ? 'Jatuh tempo hari ini' : ($daysLeft === 1 ? 'Besok (H-1)' : "H-{$daysLeft}") }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $item->isActive() ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $item->return_status?->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if ($item->isActive())
                                    <div class="inline-flex items-center justify-end gap-2">
                                        @if ($waUrl !== null)
                                            <a
                                                href="{{ $waUrl }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="inline-flex items-center px-2.5 py-1 rounded-md bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-xs font-semibold transition"
                                                title="Kirim pengingat lewat WhatsApp"
                                            >
                                                WA
                                            </a>
                                        @endif
                                        @if (($whatsappGatewayConfigured ?? false) && $waUrl !== null)
                                            <form method="POST" action="{{ route('admin.loans.items.remind-whatsapp', $item) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center px-2.5 py-1 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition cursor-pointer" title="Kirim via WhatsApp Gateway">
                                                    Auto WA
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('admin.returns.create', ['code' => $item->copy?->barcode]) }}" class="text-indigo-600 hover:text-indigo-800 font-medium">Kembalikan</a>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">{{ $item->returned_at?->format('d/m/Y') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-500">Tidak ada data pinjaman.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $items->links() }}
        </div>
    </div>
</x-admin-layout>
