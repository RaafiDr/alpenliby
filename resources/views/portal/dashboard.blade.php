<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">Dashboard Anggota</h1>
            <p class="text-xs text-slate-500">Ringkasan pinjaman aktif, reservasi, denda, dan status kartu perpustakaan</p>
        </div>
    </x-slot>

    @include('portal._alerts')

    @if ($member === null)
        <div class="bg-white rounded-xl border border-amber-200 p-6 text-sm text-amber-800 shadow-sm">
            Akun portal Anda belum ditautkan ke data kartu anggota perpustakaan. Silakan hubungi petugas perpustakaan untuk menautkan akun ini.
        </div>
    @else
        {{-- Row 1: 6 Gradient Sparkline KPI Cards matching Admin Dashboard --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3.5">
            <a href="{{ route('portal.loans') }}" class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#6366f1] to-[#4f46e5] text-white p-4 shadow-sm hover:opacity-95 transition">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-[11px] font-medium text-indigo-100">Pinjaman Aktif</div>
                        <div class="mt-1 text-2xl font-bold tracking-tight">
                            {{ $activeLoans->count() }}
                            <span class="text-xs font-normal text-indigo-100">/ {{ $member->memberType?->max_loans }}</span>
                        </div>
                    </div>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 shrink-0">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                    </span>
                </div>
                <div class="mt-2 text-[10px] text-indigo-100">Lihat &amp; perpanjang &rarr;</div>
                <svg class="mt-1.5 w-full h-6 text-white/40" viewBox="0 0 120 24" fill="none">
                    <path d="M2 20 C20 14, 35 18, 52 10 C70 4, 88 16, 118 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>
            </a>

            <a href="{{ route('portal.reservations') }}" class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#10b981] to-[#059669] text-white p-4 shadow-sm hover:opacity-95 transition">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-[11px] font-medium text-emerald-100">Reservasi Aktif</div>
                        <div class="mt-1 text-2xl font-bold tracking-tight">{{ $activeReservations->count() }}</div>
                    </div>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 shrink-0">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </span>
                </div>
                <div class="mt-2 text-[10px] text-emerald-100">Antrean &amp; siap ambil &rarr;</div>
                <svg class="mt-1.5 w-full h-6 text-white/40" viewBox="0 0 120 24" fill="none">
                    <path d="M2 18 C24 20, 40 8, 62 12 C84 15, 98 6, 118 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>
            </a>

            <a href="{{ route('portal.loans') }}" class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#06b6d4] to-[#0891b2] text-white p-4 shadow-sm hover:opacity-95 transition">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-[11px] font-medium text-cyan-100">Denda Belum Lunas</div>
                        <div class="mt-1 text-xl font-bold tracking-tight truncate">Rp{{ number_format($unpaidFinesTotal, 0, ',', '.') }}</div>
                    </div>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 shrink-0">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8" />
                        </svg>
                    </span>
                </div>
                <div class="mt-2 text-[10px] text-cyan-100">Rincian tagihan denda &rarr;</div>
                <svg class="mt-1.5 w-full h-6 text-white/40" viewBox="0 0 120 24" fill="none">
                    <path d="M2 16 C28 19, 44 10, 66 13 C86 16, 102 6, 118 9" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>
            </a>

            <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#0ea5e9] to-[#0284c7] text-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-[11px] font-medium text-sky-100">Total Pinjaman</div>
                        <div class="mt-1 text-2xl font-bold tracking-tight">{{ number_format($totalLoansCount) }}</div>
                    </div>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 shrink-0">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                </div>
                <div class="mt-2 text-[10px] text-sky-100">{{ number_format($returnedLoansCount) }} sudah dikembalikan</div>
                <svg class="mt-1.5 w-full h-6 text-white/40" viewBox="0 0 120 24" fill="none">
                    <path d="M2 19 C26 16, 48 12, 70 8 C90 5, 105 9, 118 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>
            </div>

            <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#ec4899] to-[#db2777] text-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-[11px] font-medium text-pink-100">Kunjungan Saya</div>
                        <div class="mt-1 text-2xl font-bold tracking-tight">{{ number_format($visitsCount) }}</div>
                    </div>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 shrink-0">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </span>
                </div>
                <div class="mt-2 text-[10px] text-pink-100">Kehadiran di perpustakaan</div>
                <svg class="mt-1.5 w-full h-6 text-white/40" viewBox="0 0 120 24" fill="none">
                    <path d="M2 20 C22 17, 42 15, 62 11 C82 7, 100 11, 118 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>
            </div>

            <a href="{{ route('portal.card') }}" class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#f59e0b] to-[#ea580c] text-white p-4 shadow-sm hover:opacity-95 transition">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="text-[11px] font-medium text-amber-100">Status Kartu</div>
                        <div class="mt-1 text-xl font-bold tracking-tight">{{ $member->status?->label() }}</div>
                    </div>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 shrink-0">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0" />
                        </svg>
                    </span>
                </div>
                <div class="mt-2 text-[10px] text-amber-100">s.d. {{ $member->expired_at?->format('d/m/Y') }}</div>
                <svg class="mt-1.5 w-full h-6 text-white/40" viewBox="0 0 120 24" fill="none">
                    <path d="M2 15 C25 10, 45 19, 68 9 C88 3, 102 14, 118 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                </svg>
            </a>
        </div>

        {{-- Row 2: Active Loans, Member Summary, Reservations & Sanctions --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            {{-- Active Loans & Upcoming Due Dates --}}
            <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Jatuh Tempo Terdekat &amp; Pinjaman Aktif</h2>
                            <p class="text-[11px] text-slate-500">Pantau tenggat pengembalian atau perpanjang pinjaman Anda</p>
                        </div>
                        <a href="{{ route('portal.loans') }}" class="text-xs font-semibold text-blue-600 hover:underline shrink-0">Lihat Semua &rarr;</a>
                    </div>

                    <div class="divide-y divide-slate-100 text-sm">
                        @forelse ($activeLoans->take(5) as $item)
                            @php($isLate = $item->due_date->isBefore(today()))
                            <div class="py-2.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-900 truncate">{{ $item->copy?->book?->title }}</div>
                                    <div class="text-xs font-mono text-slate-500">{{ $item->copy?->barcode }}</div>
                                </div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <div class="text-right">
                                        <div class="text-xs font-bold {{ $isLate ? 'text-rose-600' : 'text-slate-800' }}">
                                            {{ $item->due_date->format('d/m/Y') }}
                                        </div>
                                        <div class="text-[10px] {{ $isLate ? 'text-rose-500' : 'text-slate-400' }}">
                                            {{ $isLate ? 'Terlambat' : 'Jatuh tempo' }}
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('portal.loans.renew', $item) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg brand-bg text-white text-[11px] font-medium">
                                            Perpanjang
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="py-8 text-center text-xs text-slate-500">
                                Anda tidak memiliki pinjaman aktif saat ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="pt-3 mt-2 border-t border-slate-100 text-center">
                    <a href="{{ route('portal.catalog') }}" class="text-xs font-semibold text-blue-600 hover:underline">
                        Cari Buku di Katalog &rarr;
                    </a>
                </div>
            </div>

            {{-- Member Summary Card --}}
            <div class="lg:col-span-3 bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex flex-col justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 mb-3">Ringkasan Keanggotaan</h2>
                    <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                        @if ($member->photoDisplayUrl())
                            <img src="{{ $member->photoDisplayUrl() }}" alt="{{ $member->name }}" class="h-12 w-12 rounded-xl object-cover border border-slate-200 shrink-0" />
                        @else
                            <div class="h-12 w-12 rounded-xl bg-sky-100 text-sky-700 font-bold text-sm flex items-center justify-center shrink-0">
                                {{ $member->initials() }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="font-bold text-xs text-slate-900 truncate">{{ $member->name }}</div>
                            <div class="font-mono text-[11px] text-sky-700 font-semibold">{{ $member->member_code }}</div>
                            <div class="text-[10px] text-slate-500">{{ $member->memberType?->name }} {{ $member->class_name ? "• {$member->class_name}" : '' }}</div>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-100 text-xs mt-1">
                        <div class="py-2 flex items-center justify-between">
                            <span class="text-slate-500">Kuota Pinjam</span>
                            <span class="font-bold text-slate-900">{{ $member->memberType?->max_loans }} buku</span>
                        </div>
                        <div class="py-2 flex items-center justify-between">
                            <span class="text-slate-500">Masa Pinjam</span>
                            <span class="font-bold text-slate-900">{{ $member->memberType?->loan_days }} hari</span>
                        </div>
                        <div class="py-2 flex items-center justify-between">
                            <span class="text-slate-500">Maks. Perpanjang</span>
                            <span class="font-bold text-slate-900">{{ $member->memberType?->max_renewals }} kali</span>
                        </div>
                    </div>
                </div>

                <div class="pt-3 mt-2 border-t border-slate-100 text-center">
                    <a href="{{ route('portal.card') }}" class="text-xs font-semibold text-blue-600 hover:underline">
                        Buka Kartu Digital &rarr;
                    </a>
                </div>
            </div>

            {{-- Reservations & Active Sanctions --}}
            <div class="lg:col-span-3 rounded-xl {{ $activeSanctions->isNotEmpty() ? 'bg-[#fff5f6] border-rose-200/80' : 'bg-white border-slate-200/80' }} border shadow-sm p-5 flex flex-col justify-between">
                <div class="space-y-3">
                    <h2 class="text-sm font-bold {{ $activeSanctions->isNotEmpty() ? 'text-rose-700' : 'text-slate-900' }}">
                        Reservasi &amp; Sanksi
                    </h2>

                    @if ($activeSanctions->isNotEmpty())
                        <div class="space-y-1.5">
                            @foreach ($activeSanctions as $sanction)
                                <div class="rounded-lg bg-rose-100/70 border border-rose-200 px-3 py-2 text-xs text-rose-800">
                                    <div class="font-bold">{{ $sanction->type?->label() }}</div>
                                    <div>{{ $sanction->reason }}</div>
                                    @if ($sanction->end_date)
                                        <div class="text-[10px] mt-0.5">s.d. {{ $sanction->end_date->format('d/m/Y') }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-lg bg-emerald-50 border border-emerald-200/70 px-3 py-2 text-xs text-emerald-700 font-medium">
                            Tidak ada sanksi aktif.
                        </div>
                    @endif

                    <div class="divide-y divide-slate-100 text-xs pt-1">
                        @forelse ($activeReservations->take(3) as $reservation)
                            <div class="py-2">
                                <div class="font-semibold text-slate-800 truncate">{{ $reservation->book?->title }}</div>
                                <div class="text-[10px] text-slate-500">
                                    {{ $reservation->status?->label() }}
                                    @if ($reservation->hold_until)
                                        &bull; batas ambil {{ $reservation->hold_until->format('d/m/Y') }}
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="py-4 text-center text-xs text-slate-400">
                                Belum ada reservasi aktif.
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="pt-3 mt-2 border-t border-slate-100 text-center">
                    <a href="{{ route('portal.reservations') }}" class="text-xs font-semibold text-blue-600 hover:underline">
                        Kelola Reservasi &rarr;
                    </a>
                </div>
            </div>
        </div>

        {{-- Row 3: Recent Loan History --}}
        <div class="bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Riwayat Peminjaman Terbaru</h2>
                <a href="{{ route('portal.loans') }}" class="text-xs font-semibold text-blue-600 hover:underline">Selengkapnya &rarr;</a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="text-left text-slate-500 font-semibold border-b border-slate-200">
                        <tr>
                            <th class="pb-2">Judul Buku</th>
                            <th class="pb-2">Tgl Pinjam</th>
                            <th class="pb-2">Jatuh Tempo</th>
                            <th class="pb-2">Tgl Kembali</th>
                            <th class="pb-2 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentHistory as $history)
                            <tr>
                                <td class="py-2.5 pr-3">
                                    <div class="font-semibold text-slate-900">{{ $history->copy?->book?->title }}</div>
                                    <div class="font-mono text-[10px] text-slate-400">{{ $history->copy?->barcode }}</div>
                                </td>
                                <td class="py-2.5 text-slate-600">{{ $history->loan?->loan_date?->format('d/m/Y') ?? '-' }}</td>
                                <td class="py-2.5 text-slate-600">{{ $history->due_date?->format('d/m/Y') ?? '-' }}</td>
                                <td class="py-2.5 text-slate-600">{{ $history->returned_at?->format('d/m/Y') ?? '-' }}</td>
                                <td class="py-2.5 text-right">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $history->isActive() ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">
                                        {{ $history->return_status?->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400">Belum ada riwayat peminjaman.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-app-layout>
