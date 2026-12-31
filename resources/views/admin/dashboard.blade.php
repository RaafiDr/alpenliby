@php
    $trendLabels = $circulationTrend['labels'] ?? [];
    $trendLoans = $circulationTrend['loans'] ?? [];
    $trendReturns = $circulationTrend['returns'] ?? [];
    $trendMax = max(1, (int) ($circulationTrend['max'] ?? 1));

    $chartWidth = 420;
    $chartHeight = 140;
    $padX = 16;
    $padY = 14;
    $plotWidth = $chartWidth - ($padX * 2);
    $plotHeight = $chartHeight - ($padY * 2);
    $pointCount = max(1, count($trendLoans));

    $buildPoints = function (array $series) use ($pointCount, $padX, $padY, $plotWidth, $plotHeight, $trendMax): array {
        $coords = [];
        foreach ($series as $idx => $val) {
            $x = $pointCount > 1
                ? $padX + ($idx / ($pointCount - 1)) * $plotWidth
                : $padX + ($plotWidth / 2);
            $y = $padY + $plotHeight - (($val / $trendMax) * $plotHeight);
            $coords[] = ['x' => round($x, 1), 'y' => round($y, 1)];
        }
        return $coords;
    };

    $loanCoords = $buildPoints($trendLoans);
    $returnCoords = $buildPoints($trendReturns);

    $loanLine = collect($loanCoords)->map(fn (array $p): string => "{$p['x']},{$p['y']}")->implode(' ');
    $returnLine = collect($returnCoords)->map(fn (array $p): string => "{$p['x']},{$p['y']}")->implode(' ');

    $loanArea = count($loanCoords) > 0
        ? $loanLine.' '.end($loanCoords)['x'].','.($padY + $plotHeight).' '.$loanCoords[0]['x'].','.($padY + $plotHeight)
        : '';

    $monthlyLabels = $monthlyLoansTrend['labels'] ?? [];
    $monthlyCounts = $monthlyLoansTrend['counts'] ?? [];
    $monthlyMax = max(1, (int) ($monthlyLoansTrend['max'] ?? 1));

    $donutRadius = 52;
    $donutCircumference = 2 * pi() * $donutRadius;
    $donutOffset = 0;

    $shelfMax = max(1, (int) ($shelfDistribution->max('copies_count') ?? 1));
    $shelfColors = ['bg-blue-600', 'bg-emerald-500', 'bg-amber-500', 'bg-violet-500', 'bg-rose-500'];
@endphp

<x-admin-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">Dashboard Perpustakaan</h1>
            <p class="text-xs text-slate-500">Ringkasan sirkulasi, koleksi, denda, dan aktivitas harian</p>
        </div>
    </x-slot>

    {{-- Row 1: 6 Gradient Sparkline KPI Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3.5">
        <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#6366f1] to-[#4f46e5] text-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-[11px] font-medium text-indigo-100">Dipinjam Hari Ini</div>
                    <div class="mt-1 text-2xl font-bold tracking-tight">{{ number_format($borrowedTodayCount) }}</div>
                </div>
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 shrink-0">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 text-[10px] text-indigo-100">Eksemplar keluar hari ini</div>
            <svg class="mt-1.5 w-full h-6 text-white/40" viewBox="0 0 120 24" fill="none">
                <path d="M2 20 C20 14, 35 18, 52 10 C70 4, 88 16, 118 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
            </svg>
        </div>

        <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#10b981] to-[#059669] text-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-[11px] font-medium text-emerald-100">Kembali Hari Ini</div>
                    <div class="mt-1 text-2xl font-bold tracking-tight">{{ number_format($returnedTodayCount) }}</div>
                </div>
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 shrink-0">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 text-[10px] text-emerald-100">Eksemplar dikembalikan</div>
            <svg class="mt-1.5 w-full h-6 text-white/40" viewBox="0 0 120 24" fill="none">
                <path d="M2 18 C24 20, 40 8, 62 12 C84 15, 98 6, 118 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
            </svg>
        </div>

        <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#f59e0b] to-[#ea580c] text-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-[11px] font-medium text-amber-100">Jatuh Tempo</div>
                    <div class="mt-1 text-2xl font-bold tracking-tight">{{ number_format($dueTodayCount) }}</div>
                </div>
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 shrink-0">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 text-[10px] text-amber-100">Jatuh tempo hari ini</div>
            <svg class="mt-1.5 w-full h-6 text-white/40" viewBox="0 0 120 24" fill="none">
                <path d="M2 15 C25 10, 45 19, 68 9 C88 3, 102 14, 118 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
            </svg>
        </div>

        <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#0ea5e9] to-[#0284c7] text-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-[11px] font-medium text-sky-100">Total Eksemplar</div>
                    <div class="mt-1 text-2xl font-bold tracking-tight">{{ number_format($totalCopiesCount) }}</div>
                </div>
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 shrink-0">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 text-[10px] text-sky-100">{{ number_format($totalBooksCount) }} judul koleksi</div>
            <svg class="mt-1.5 w-full h-6 text-white/40" viewBox="0 0 120 24" fill="none">
                <path d="M2 19 C26 16, 48 12, 70 8 C90 5, 105 9, 118 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
            </svg>
        </div>

        <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#ec4899] to-[#db2777] text-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-[11px] font-medium text-pink-100">Anggota Aktif</div>
                    <div class="mt-1 text-2xl font-bold tracking-tight">{{ number_format($activeMembersCount) }}</div>
                </div>
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 shrink-0">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 text-[10px] text-pink-100">Keanggotaan terdaftar</div>
            <svg class="mt-1.5 w-full h-6 text-white/40" viewBox="0 0 120 24" fill="none">
                <path d="M2 20 C22 17, 42 15, 62 11 C82 7, 100 11, 118 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
            </svg>
        </div>

        <a href="{{ route('admin.fines.index') }}" class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#06b6d4] to-[#0891b2] text-white p-4 shadow-sm hover:opacity-95 transition">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <div class="text-[11px] font-medium text-cyan-100">Denda Belum Lunas</div>
                    <div class="mt-1 text-xl font-bold tracking-tight truncate">Rp{{ number_format($unpaidFinesTotal, 0, ',', '.') }}</div>
                </div>
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white/20 shrink-0">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1" />
                    </svg>
                </span>
            </div>
            <div class="mt-2 text-[10px] text-cyan-100">Klik untuk kelola denda &rarr;</div>
            <svg class="mt-1.5 w-full h-6 text-white/40" viewBox="0 0 120 24" fill="none">
                <path d="M2 16 C28 19, 44 10, 66 13 C86 16, 102 6, 118 9" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
            </svg>
        </a>
    </div>

    {{-- Row 1.5: H-2 Due Date WhatsApp Reminder Alert --}}
    @if ($dueSoonItems->isNotEmpty())
        <div class="bg-white rounded-xl border border-amber-200 shadow-sm overflow-hidden">
            <div class="bg-amber-50/80 border-b border-amber-200/80 px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-500 text-white shrink-0">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-amber-950">
                            Alert Jatuh Tempo (H-{{ $dueReminderDays }}) &mdash; {{ $dueSoonItems->count() }} Pinjaman Mendekati Tenggat
                        </h2>
                        <p class="text-[11px] text-amber-800/80">
                            Kirim pengingat WhatsApp ke anggota sebelum melewati batas waktu pengembalian.
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.loans.index', ['filter' => 'due_soon']) }}" class="text-xs font-semibold text-amber-900 hover:underline shrink-0">
                    Lihat Semua (H-{{ $dueReminderDays }}) &rarr;
                </a>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($dueSoonItems as $dueItem)
                    @php
                        $member = $dueItem->loan?->member;
                        $bookTitle = $dueItem->copy?->book?->title ?? $dueItem->copy?->barcode ?? '-';
                        $daysLeft = (int) today()->diffInDays($dueItem->due_date, false);
                        $waMessage = $member !== null
                            ? \App\Services\MemberNotifier::buildDueReminderMessage($member, $bookTitle, $dueItem->due_date, $daysLeft)
                            : '';
                        $waUrl = $member !== null
                            ? \App\Services\MemberNotifier::buildWhatsappWebUrl($member, $waMessage)
                            : null;
                        $badgeText = $daysLeft === 0 ? 'Hari Ini' : ($daysLeft === 1 ? 'Besok (H-1)' : "H-{$daysLeft}");
                    @endphp
                    <div class="px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-bold text-slate-900">{{ $member?->name ?? '-' }}</span>
                                <span class="font-mono text-[11px] text-slate-500">{{ $member?->member_code }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $daysLeft === 0 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $badgeText }} &bull; {{ $dueItem->due_date?->format('d/m/Y') }}
                                </span>
                            </div>
                            <div class="text-slate-600 truncate mt-0.5">{{ $bookTitle }}</div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if ($whatsappGatewayConfigured && $waUrl !== null)
                                <form method="POST" action="{{ route('admin.loans.items.remind-whatsapp', $dueItem) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold transition cursor-pointer">
                                        <span>Kirim Otomatis</span>
                                    </button>
                                </form>
                            @endif

                            @if ($waUrl !== null)
                                <a
                                    href="{{ $waUrl }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-[11px] font-semibold transition"
                                >
                                    <span>Kirim WA</span>
                                </a>
                            @else
                                <span class="text-[11px] text-slate-400">No. WA belum diisi</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Row 2: Dual-Line Circulation Overview, Category Donut Chart, Summary Card --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        {{-- Tren Sirkulasi --}}
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2 mb-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Tren Sirkulasi (10 Hari)</h2>
                    <div class="flex items-center gap-4 mt-1 text-[11px] text-slate-500">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-full bg-blue-600"></span>Peminjaman
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>Pengembalian
                        </span>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-[11px] font-medium text-slate-600">10 Hari Terakhir</span>
            </div>

            <div class="w-full">
                <svg viewBox="0 0 {{ $chartWidth }} {{ $chartHeight + 22 }}" class="w-full h-44 overflow-visible">
                    <defs>
                        <linearGradient id="loanFill" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#2563eb" stop-opacity="0.22" />
                            <stop offset="100%" stop-color="#2563eb" stop-opacity="0.01" />
                        </linearGradient>
                    </defs>

                    @foreach ([0.25, 0.5, 0.75, 1] as $tick)
                        @php $gridY = $padY + $plotHeight - ($tick * $plotHeight); @endphp
                        <line x1="{{ $padX }}" y1="{{ $gridY }}" x2="{{ $chartWidth - $padX }}" y2="{{ $gridY }}" stroke="#e2e8f0" stroke-dasharray="3 3" stroke-width="1" />
                    @endforeach

                    @if ($loanArea !== '')
                        <polygon points="{{ $loanArea }}" fill="url(#loanFill)" />
                    @endif

                    @if ($loanLine !== '')
                        <polyline points="{{ $loanLine }}" fill="none" stroke="#2563eb" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                    @endif

                    @if ($returnLine !== '')
                        <polyline points="{{ $returnLine }}" fill="none" stroke="#10b981" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                    @endif

                    @foreach ($loanCoords as $idx => $pt)
                        <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="3" fill="#ffffff" stroke="#2563eb" stroke-width="2" />
                        @if ($idx % 2 === 0 || $idx === count($loanCoords) - 1)
                            <text x="{{ $pt['x'] }}" y="{{ $chartHeight + 14 }}" text-anchor="middle" class="fill-slate-400 text-[9px]">
                                {{ $trendLabels[$idx] ?? '' }}
                            </text>
                        @endif
                    @endforeach

                    @foreach ($returnCoords as $pt)
                        <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="3" fill="#ffffff" stroke="#10b981" stroke-width="2" />
                    @endforeach
                </svg>
            </div>
        </div>

        {{-- Koleksi per Kategori (Donut Chart) --}}
        <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex flex-col justify-between">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Koleksi per Kategori</h2>

            @if (count($categoryDistribution) > 0)
                <div class="flex flex-col sm:flex-row items-center gap-5 my-auto">
                    <div class="relative w-36 h-36 shrink-0">
                        <svg viewBox="0 0 140 140" class="w-full h-full -rotate-90">
                            <circle cx="70" cy="70" r="{{ $donutRadius }}" fill="none" stroke="#f1f5f9" stroke-width="20" />
                            @foreach ($categoryDistribution as $slice)
                                @php
                                    $segment = ($slice['percent'] / 100) * $donutCircumference;
                                    $dashArray = $segment.' '.$donutCircumference;
                                    $dashOffset = -$donutOffset;
                                    $donutOffset += $segment;
                                @endphp
                                <circle
                                    cx="70"
                                    cy="70"
                                    r="{{ $donutRadius }}"
                                    fill="none"
                                    stroke="{{ $slice['color'] }}"
                                    stroke-width="20"
                                    stroke-dasharray="{{ $dashArray }}"
                                    stroke-dashoffset="{{ $dashOffset }}"
                                />
                            @endforeach
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-lg font-bold text-slate-900 leading-none">{{ $totalBooksCount }}</span>
                            <span class="text-[10px] text-slate-500 mt-0.5">Judul</span>
                        </div>
                    </div>

                    <div class="flex-1 w-full space-y-2.5 text-xs">
                        @foreach ($categoryDistribution as $slice)
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="h-2.5 w-2.5 rounded-full shrink-0" style="background-color: {{ $slice['color'] }}"></span>
                                    <div class="min-w-0">
                                        <div class="font-medium text-slate-800 truncate">{{ $slice['name'] }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $slice['count'] }} judul</div>
                                    </div>
                                </div>
                                <span class="font-bold text-slate-900 shrink-0">{{ $slice['percent'] }}%</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="my-auto py-8 text-center text-xs text-slate-500">
                    Belum ada judul buku untuk dipetakan per kategori.
                </div>
            @endif
        </div>

        {{-- Ringkasan Sirkulasi --}}
        <div class="lg:col-span-3 bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex flex-col justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 mb-3">Ringkasan Sirkulasi</h2>

                <div class="divide-y divide-slate-100 text-xs">
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="h-7 w-7 rounded-lg bg-emerald-50 text-emerald-600 inline-flex items-center justify-center shrink-0">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                </svg>
                            </span>
                            <span class="font-medium text-slate-700">Pinjam Bulan Ini</span>
                        </div>
                        <span class="font-bold text-slate-900">{{ number_format($borrowedThisMonthCount) }}</span>
                    </div>

                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="h-7 w-7 rounded-lg bg-sky-50 text-sky-600 inline-flex items-center justify-center shrink-0">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </span>
                            <span class="font-medium text-slate-700">Kunjungan Hari Ini</span>
                        </div>
                        <span class="font-bold text-slate-900">{{ number_format($visitsTodayCount) }}</span>
                    </div>

                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="h-7 w-7 rounded-lg bg-amber-50 text-amber-600 inline-flex items-center justify-center shrink-0">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </span>
                            <span class="font-medium text-slate-700">Reservasi Aktif</span>
                        </div>
                        <span class="font-bold text-slate-900">{{ number_format($activeReservationsCount) }}</span>
                    </div>

                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="h-7 w-7 rounded-lg bg-indigo-50 text-indigo-600 inline-flex items-center justify-center shrink-0">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z" />
                                </svg>
                            </span>
                            <span class="font-medium text-slate-700">Denda Lunas</span>
                        </div>
                        <span class="font-bold text-slate-900">Rp{{ number_format($paidFinesThisMonth, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="pt-3 mt-2 border-t border-slate-200 flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-700">Pinjaman Aktif</span>
                <span class="text-base font-bold text-emerald-600">{{ number_format($activeLoansCount) }} eks</span>
            </div>
        </div>
    </div>

    {{-- Row 3: Top 5 Buku, Ringkasan Koleksi & Rak, Peringatan Keterlambatan --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        {{-- Top 5 Buku --}}
        <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex flex-col justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 mb-3">Top 5 Buku Terpopuler</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="text-slate-500 border-b border-slate-100">
                            <tr>
                                <th class="pb-2 font-semibold w-6">#</th>
                                <th class="pb-2 font-semibold">Judul Buku</th>
                                <th class="pb-2 font-semibold text-right">Eks</th>
                                <th class="pb-2 font-semibold text-right">Pinjam</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($topBooks as $idx => $bookItem)
                                <tr>
                                    <td class="py-2 text-slate-500">{{ $idx + 1 }}</td>
                                    <td class="py-2 pr-2 font-medium text-slate-800 max-w-[160px] truncate">{{ $bookItem['title'] }}</td>
                                    <td class="py-2 text-right text-slate-600">{{ $bookItem['copies_count'] }}</td>
                                    <td class="py-2 text-right font-semibold text-slate-900">{{ $bookItem['borrow_count'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-slate-400">Belum ada data koleksi buku.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="pt-3 mt-2 border-t border-slate-100 text-center">
                <a href="{{ route('admin.books.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">
                    Lihat Semua Buku &rarr;
                </a>
            </div>
        </div>

        {{-- Ringkasan Koleksi & Rak --}}
        <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex flex-col justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 mb-3">Ringkasan Koleksi &amp; Rak</h2>
                <div class="divide-y divide-slate-100 text-xs">
                    <div class="py-2.5 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="h-7 w-7 rounded-lg bg-blue-50 text-blue-600 inline-flex items-center justify-center font-bold">J</span>
                            <span class="font-medium text-slate-700">Total Judul Buku</span>
                        </div>
                        <span class="font-bold text-slate-900">{{ number_format($totalBooksCount) }}</span>
                    </div>
                    <div class="py-2.5 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="h-7 w-7 rounded-lg bg-rose-50 text-rose-600 inline-flex items-center justify-center font-bold">E</span>
                            <span class="font-medium text-slate-700">Total Eksemplar Fisik</span>
                        </div>
                        <span class="font-bold text-slate-900">{{ number_format($totalCopiesCount) }}</span>
                    </div>
                    <div class="py-2.5 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="h-7 w-7 rounded-lg bg-emerald-50 text-emerald-600 inline-flex items-center justify-center font-bold">T</span>
                            <span class="font-medium text-slate-700">Tersedia di Rak</span>
                        </div>
                        <span class="font-bold text-emerald-700">{{ number_format($availableCopiesCount) }}</span>
                    </div>
                    <div class="py-2.5 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="h-7 w-7 rounded-lg bg-amber-50 text-amber-600 inline-flex items-center justify-center font-bold">P</span>
                            <span class="font-medium text-slate-700">Sedang Dipinjam</span>
                        </div>
                        <span class="font-bold text-amber-700">{{ number_format($borrowedCopiesCount) }}</span>
                    </div>
                    <div class="py-2.5 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="h-7 w-7 rounded-lg bg-indigo-50 text-indigo-600 inline-flex items-center justify-center font-bold">R</span>
                            <span class="font-medium text-slate-700">Rak Penyimpanan</span>
                        </div>
                        <span class="font-bold text-slate-900">{{ number_format($totalShelvesCount) }}</span>
                    </div>
                </div>
            </div>

            <div class="pt-3 mt-2 border-t border-slate-100 text-center">
                <a href="{{ route('admin.reports.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">
                    Lihat Laporan Stok &rarr;
                </a>
            </div>
        </div>

        {{-- Peringatan Keterlambatan --}}
        <div class="lg:col-span-4 rounded-xl bg-[#fff5f6] border border-rose-200/80 shadow-sm p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-2 mb-3">
                    <svg class="h-4 w-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <h2 class="text-sm font-bold text-rose-700">
                        Peringatan Keterlambatan <span class="font-medium text-xs">({{ $overdueCount }} item)</span>
                    </h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="text-rose-900/70 border-b border-rose-200/70">
                            <tr>
                                <th class="pb-2 font-semibold">Buku / Peminjam</th>
                                <th class="pb-2 font-semibold">Jatuh Tempo</th>
                                <th class="pb-2 font-semibold text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-rose-200/50">
                            @forelse ($overdueItems as $item)
                                @php
                                    $lateDays = $item->due_date ? (int) $item->due_date->diffInDays(today()) : 0;
                                @endphp
                                <tr>
                                    <td class="py-2 pr-2">
                                        <div class="font-medium text-slate-900 truncate max-w-[145px]">{{ $item->copy?->book?->title ?? '-' }}</div>
                                        <div class="text-[10px] text-slate-500 truncate max-w-[145px]">{{ $item->loan?->member?->name ?? '-' }}</div>
                                    </td>
                                    <td class="py-2 text-slate-600">{{ $item->due_date?->format('d/m/Y') }}</td>
                                    <td class="py-2 text-right">
                                        <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-semibold {{ $lateDays > 7 ? 'bg-orange-500 text-white' : 'bg-rose-500 text-white' }}">
                                            {{ $lateDays }} hr
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="py-8 text-center text-emerald-700 font-medium">
                                        Tidak ada pinjaman terlambat saat ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="pt-3 mt-2 border-t border-rose-200/70 text-center">
                <a href="{{ route('admin.loans.index', ['filter' => 'overdue']) }}" class="text-xs font-semibold text-blue-600 hover:underline">
                    Lihat Semua Terlambat &rarr;
                </a>
            </div>
        </div>
    </div>

    {{-- Row 4: Monthly Loans Bar Chart, Recent Activities, Shelf Distribution --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        {{-- Tren Peminjaman Bulanan --}}
        <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-bold text-slate-900">Tren Peminjaman Bulanan</h2>
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-[11px] font-medium text-slate-600">7 Bulan</span>
            </div>

            <div class="h-44 flex items-end justify-between gap-2 pt-4 border-b border-slate-200 px-1">
                @foreach ($monthlyCounts as $idx => $count)
                    @php
                        $heightPct = $count > 0 ? max(12, round(($count / $monthlyMax) * 100)) : 6;
                    @endphp
                    <div class="flex-1 flex flex-col items-center justify-end h-full gap-1.5">
                        <span class="text-[10px] font-semibold text-slate-600">{{ $count }}</span>
                        <div
                            class="w-full max-w-[26px] rounded-t-md bg-gradient-to-t from-emerald-600 to-emerald-400 transition-all"
                            style="height: {{ $heightPct }}%"
                            title="{{ $monthlyLabels[$idx] ?? '' }}: {{ $count }} transaksi"
                        ></div>
                    </div>
                @endforeach
            </div>
            <div class="flex items-center justify-between gap-2 pt-2 px-1">
                @foreach ($monthlyLabels as $label)
                    <span class="flex-1 text-center text-[10px] font-medium text-slate-500">{{ $label }}</span>
                @endforeach
            </div>
        </div>

        {{-- Aktivitas Terbaru --}}
        <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900">Aktivitas Terbaru</h2>
                <a href="{{ route('admin.loans.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat Semua</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($recentLogs as $log)
                    <div class="py-2 flex items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="h-7 w-7 rounded-lg bg-sky-50 text-sky-600 inline-flex items-center justify-center shrink-0 font-bold uppercase">
                                {{ \Illuminate\Support\Str::substr($log->action, 0, 1) }}
                            </span>
                            <div class="min-w-0">
                                <div class="font-semibold text-slate-800 truncate">{{ $log->action }}</div>
                                <div class="text-[10px] text-slate-500 truncate">{{ $log->detail ?: ($log->user?->name ?? 'Sistem') }}</div>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-medium text-slate-700">{{ $log->user?->name ?? 'Sistem' }}</div>
                            <div class="text-[10px] text-slate-400">{{ $log->created_at?->format('H:i') }}</div>
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs text-slate-500">Belum ada log aktivitas.</div>
                @endforelse
            </div>
        </div>

        {{-- Distribusi Eksemplar per Rak --}}
        <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200/80 shadow-sm p-5 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900">Distribusi Eksemplar per Rak</h2>
                <span class="text-[11px] text-slate-500">Top 5 Rak</span>
            </div>

            <div class="space-y-3 my-auto">
                @forelse ($shelfDistribution as $idx => $shelf)
                    @php
                        $barPct = $shelf->copies_count > 0 ? max(8, round(($shelf->copies_count / $shelfMax) * 100)) : 4;
                        $barColor = $shelfColors[$idx % count($shelfColors)];
                    @endphp
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-700 truncate max-w-[160px]">{{ $shelf->code }} — {{ $shelf->name }}</span>
                            <span class="font-bold text-slate-900">{{ number_format($shelf->copies_count) }} eks</span>
                        </div>
                        <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $barPct }}%"></div>
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs text-slate-500">Belum ada data rak penyimpanan.</div>
                @endforelse
            </div>

            <div class="pt-3 mt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                <span>Petugas aktif: {{ $activeStaffCount }} / {{ $staffCount }}</span>
                <a href="{{ route('admin.shelves.index') }}" class="font-semibold text-blue-600 hover:underline">Kelola Rak &rarr;</a>
            </div>
        </div>
    </div>
</x-admin-layout>
