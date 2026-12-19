@php
    $brandName = $branding['name'] ?? config('app.name', 'Alpenliby');
    $brandSubtitle = $branding['subtitle'] ?? '';
    $feedback = session('kiosk_feedback');
    $openHoursText = ($todayHours === null || $todayHours->is_closed)
        ? 'Tutup Hari Ini'
        : substr((string) $todayHours->open_time, 0, 5).' - '.substr((string) $todayHours->close_time, 0, 5);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Kiosk Kunjungan Mandiri — {{ $brandName }}</title>

        <x-pwa-head />

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="font-sans antialiased bg-[#f1f5f9] text-slate-900 min-h-screen flex flex-col"
        x-data="{
            purpose: @js(old('purpose', 'baca')),
            guestOpen: @js($errors->has('visitor_name')),
            clockText: '',
            init() {
                const tick = () => {
                    const now = new Date();
                    this.clockText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                };
                tick();
                setInterval(tick, 1000);
            }
        }"
    >
        {{-- Deep Navy Kiosk Topbar matching Admin & Portal Shell --}}
        <header class="sticky top-0 z-40 h-16 bg-[#071739] text-white border-b border-white/10 px-4 sm:px-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('kiosk.visits.index') }}" class="flex items-center gap-2.5 min-w-0">
                    <x-brand-mark size="h-9 w-9" />
                    <div class="min-w-0">
                        <div class="font-bold text-base leading-tight tracking-tight text-white truncate">
                            {{ $brandName }} &bull; Portal Kunjungan
                        </div>
                        @if ($brandSubtitle !== '')
                            <div class="text-[11px] leading-tight text-sky-200/80 truncate">{{ $brandSubtitle }}</div>
                        @endif
                    </div>
                </a>
            </div>

            <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                <div class="hidden sm:inline-flex items-center gap-2 bg-white/10 border border-white/15 text-white rounded-lg px-3 py-1.5 text-xs font-medium">
                    <span class="h-2 w-2 rounded-full {{ ($todayHours === null || $todayHours->is_closed) ? 'bg-rose-400' : 'bg-emerald-400' }}"></span>
                    <span>Jam Buka: {{ $openHoursText }}</span>
                </div>

                <div class="inline-flex items-center gap-2 bg-white text-slate-800 rounded-lg px-3 py-1.5 text-xs font-semibold shadow-sm">
                    <svg class="h-3.5 w-3.5 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ now()->translatedFormat('d M Y') }}</span>
                    <span class="font-mono text-sky-700" x-text="clockText"></span>
                </div>

                <a
                    href="{{ route('home') }}"
                    class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-medium text-white transition"
                >
                    Katalog
                </a>

                @auth
                    <a
                        href="{{ route('dashboard') }}"
                        class="hidden sm:inline-flex px-3 py-1.5 rounded-lg brand-bg text-white text-xs font-medium transition"
                    >
                        Dashboard
                    </a>
                @endauth
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto p-4 sm:p-6 space-y-5">
            {{-- Top Gradient KPI Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#0ea5e9] to-[#0284c7] text-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-xs font-medium text-sky-100">Total Kunjungan Hari Ini</div>
                            <div class="mt-1 text-3xl font-bold tracking-tight">{{ number_format($todayTotal) }}</div>
                        </div>
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-white/20">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </span>
                    </div>
                    <div class="mt-1.5 text-[11px] text-sky-100">Tercatat otomatis pada {{ now()->translatedFormat('l, d F Y') }}</div>
                </div>

                <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#10b981] to-[#059669] text-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-xs font-medium text-emerald-100">Siswa / Anggota Hadir</div>
                            <div class="mt-1 text-3xl font-bold tracking-tight">{{ number_format($uniqueMembers) }}</div>
                        </div>
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-white/20">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                    </div>
                    <div class="mt-1.5 text-[11px] text-emerald-100">Pengunjung anggota unik hari ini</div>
                </div>

                <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#6366f1] to-[#4f46e5] text-white p-4 shadow-sm">
                    <div class="text-xs font-medium text-indigo-100">Rincian Keperluan Hari Ini</div>
                    <div class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1 text-xs">
                        @foreach ($purposes as $purpose)
                            <div class="flex items-center justify-between bg-white/10 rounded px-2 py-1">
                                <span class="text-indigo-100">{{ $purpose->label() }}</span>
                                <span class="font-bold text-white">{{ $summary[$purpose->value] ?? 0 }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Main Kiosk Area --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                {{-- Left Column: Self-Service Check-In Form --}}
                <div class="lg:col-span-7 space-y-5">
                    {{-- Welcome Confirmation Banner --}}
                    @if (is_array($feedback))
                        <div class="rounded-2xl border p-5 shadow-sm flex items-center gap-4 {{ $feedback['duplicate'] ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50 border-emerald-200' }}">
                            <div class="h-14 w-14 rounded-2xl {{ $feedback['duplicate'] ? 'bg-amber-500' : 'bg-emerald-600' }} text-white font-bold text-lg flex items-center justify-center shrink-0 shadow-sm">
                                {{ $feedback['initials'] }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-semibold uppercase tracking-wider {{ $feedback['duplicate'] ? 'text-amber-700' : 'text-emerald-700' }}">
                                    {{ $feedback['duplicate'] ? 'Sudah Tercatat Baru Saja' : 'Selamat Datang di Perpustakaan!' }}
                                </div>
                                <div class="text-lg font-bold text-slate-900 truncate">
                                    {{ $feedback['name'] }}
                                </div>
                                <div class="text-xs text-slate-600 flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-0.5">
                                    <span class="font-mono font-semibold">{{ $feedback['code'] }}</span>
                                    @if (! empty($feedback['class_name']))
                                        <span>&bull; {{ $feedback['class_name'] }}</span>
                                    @endif
                                    <span>&bull; Keperluan: <strong>{{ $feedback['purpose_label'] }}</strong></span>
                                    <span>&bull; Pukul <strong>{{ $feedback['visited_time'] }}</strong></span>
                                </div>
                                @if (! empty($feedback['warning']))
                                    <div class="mt-1.5 text-xs font-medium text-rose-700">
                                        {{ $feedback['warning'] }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Student / Member Scan Card --}}
                    <div
                        class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 sm:p-7 space-y-5"
                        x-data="{
                            query: @js(old('code', '')),
                            selectedMemberId: @js(old('member_id', '')),
                            suggestions: [],
                            activeIndex: -1,
                            searching: false,
                            searched: false,
                            searchTimer: null,
                            searchUrl: @js(route('kiosk.visits.search')),
                            onQueryInput(val) {
                                this.query = val;
                                this.selectedMemberId = '';
                                this.activeIndex = -1;
                                clearTimeout(this.searchTimer);
                                const trimmed = val.trim();
                                if (trimmed.length < 1 || trimmed.toUpperCase().startsWith('AG-') || trimmed.includes('/')) {
                                    this.suggestions = [];
                                    this.searched = false;
                                    return;
                                }
                                this.searchTimer = setTimeout(() => this.fetchSuggestions(trimmed), 120);
                            },
                            async fetchSuggestions(term) {
                                this.searching = true;
                                try {
                                    const res = await fetch(`${this.searchUrl}?q=${encodeURIComponent(term)}`, {
                                        headers: { 'Accept': 'application/json' },
                                    });
                                    if (res.ok) {
                                        this.suggestions = await res.json();
                                    }
                                } catch (e) {
                                    this.suggestions = [];
                                } finally {
                                    this.searching = false;
                                    this.searched = true;
                                }
                            },
                            chooseMember(item) {
                                this.selectedMemberId = String(item.id);
                                this.query = item.name;
                                this.suggestions = [];
                                this.searched = false;
                                const inputEl = document.getElementById('kiosk_visit_code');
                                if (inputEl) {
                                    inputEl.value = item.name;
                                }
                                this.$nextTick(() => this.$refs.visitForm.requestSubmit());
                            },
                            handleKeydown(event) {
                                if (this.suggestions.length === 0) {
                                    return;
                                }
                                if (event.key === 'ArrowDown') {
                                    event.preventDefault();
                                    this.activeIndex = (this.activeIndex + 1) % this.suggestions.length;
                                } else if (event.key === 'ArrowUp') {
                                    event.preventDefault();
                                    this.activeIndex = this.activeIndex <= 0 ? this.suggestions.length - 1 : this.activeIndex - 1;
                                } else if (event.key === 'Enter' && this.activeIndex >= 0) {
                                    event.preventDefault();
                                    this.chooseMember(this.suggestions[this.activeIndex]);
                                } else if (event.key === 'Escape') {
                                    this.suggestions = [];
                                }
                            }
                        }"
                        @click.outside="suggestions = []"
                    >
                        <div>
                            <h1 class="text-xl font-bold text-slate-900">Absensi Kunjungan Mandiri Siswa</h1>
                            <p class="text-sm text-slate-500 mt-1">
                                Pilih keperluan, lalu pindai QR kartu anggota atau ketik nama Anda.
                            </p>
                        </div>

                        <form x-ref="visitForm" method="POST" action="{{ route('kiosk.visits.store') }}" class="space-y-5" autocomplete="off">
                            @csrf
                            <input type="hidden" name="purpose" :value="purpose" />
                            <input type="hidden" name="member_id" x-model="selectedMemberId" />

                            {{-- Step 1: Purpose Tap Buttons --}}
                            <div class="space-y-2">
                                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">1. Pilih Keperluan</div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                    @foreach ($purposes as $purposeOption)
                                        <button
                                            type="button"
                                            @click="purpose = '{{ $purposeOption->value }}'"
                                            :class="purpose === '{{ $purposeOption->value }}'
                                                ? 'brand-bg text-white border-transparent shadow-sm'
                                                : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                                            class="px-3 py-3 rounded-xl border text-xs sm:text-sm font-semibold transition text-center cursor-pointer"
                                        >
                                            {{ $purposeOption->label() }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Step 2: Scan Card or Type Name with Instant Autocomplete --}}
                            <div class="space-y-2 relative">
                                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">2. Pindai QR Kartu / Ketik Nama Anggota</div>
                                <x-scanner-input
                                    id="kiosk_visit_code"
                                    name="code"
                                    placeholder="Pindai QR kartu atau ketik nama Anda (min. 1 huruf)..."
                                    :value="old('code', '')"
                                    @input="onQueryInput($event.target.value)"
                                    @keydown="handleKeydown($event)"
                                    auto-submit
                                    required
                                    autofocus
                                    class="py-3 text-base"
                                >
                                    <x-slot:actions>
                                        <button
                                            type="submit"
                                            class="px-6 py-2.5 rounded-lg brand-bg text-white text-sm font-semibold shadow-sm cursor-pointer transition"
                                        >
                                            Catat Hadir
                                        </button>
                                    </x-slot:actions>
                                </x-scanner-input>

                                {{-- Live Member Name Autocomplete Dropdown --}}
                                <div
                                    x-show="suggestions.length > 0 || (searched && !searching && query.trim().length >= 2 && !query.includes('/'))"
                                    x-cloak
                                    class="mt-1 rounded-xl border border-slate-200 bg-white shadow-lg overflow-hidden divide-y divide-slate-100 z-30"
                                >
                                    <template x-for="(item, index) in suggestions" :key="item.id">
                                        <button
                                            type="button"
                                            @click="chooseMember(item)"
                                            :class="index === activeIndex ? 'bg-sky-50' : 'hover:bg-slate-50'"
                                            class="w-full px-4 py-2.5 flex items-center justify-between gap-3 text-left transition cursor-pointer"
                                        >
                                            <div class="flex items-center gap-3 min-w-0">
                                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-sky-100 text-sky-700 text-xs font-bold shrink-0" x-text="item.initials"></span>
                                                <div class="min-w-0">
                                                    <div class="text-sm font-semibold text-slate-900 truncate" x-text="item.name"></div>
                                                    <div class="text-xs text-slate-500 truncate">
                                                        <span x-text="item.member_type"></span>
                                                        <span x-show="item.class_name" x-text="' • ' + item.class_name"></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <span class="text-xs font-semibold text-sky-700 shrink-0">Pilih &rarr;</span>
                                        </button>
                                    </template>

                                    <div
                                        x-show="suggestions.length === 0 && searched && !searching && query.trim().length >= 2"
                                        class="px-4 py-3 text-xs text-slate-500"
                                    >
                                        Nama "<span class="font-semibold text-slate-700" x-text="query.trim()"></span>" belum ditemukan di daftar anggota. Periksa ejaan atau gunakan form <strong>Tamu Non-Anggota</strong> di bawah.
                                    </div>
                                </div>

                                <p class="text-[11px] text-slate-400">
                                    Ketik 1–2 huruf nama Anda lalu pilih dari daftar, atau pindai QR kartu anggota. Scan ulang dalam {{ $dedupeMinutes }} menit tidak akan tercatat ganda.
                                </p>
                            </div>
                        </form>

                        {{-- Non-Member Guest Collapsible Section --}}
                        <div class="border-t border-slate-200 pt-4">
                            <button
                                type="button"
                                @click="guestOpen = !guestOpen"
                                class="inline-flex items-center gap-2 text-xs font-semibold text-sky-700 hover:text-sky-900 cursor-pointer"
                            >
                                <span>Pengunjung Non-Anggota / Tamu Luar?</span>
                                <span x-text="guestOpen ? 'Tutup' : 'Isi Form Tamu &rarr;'"></span>
                            </button>

                            <form
                                x-show="guestOpen"
                                x-cloak
                                method="POST"
                                action="{{ route('kiosk.visits.guest') }}"
                                class="mt-4 grid grid-cols-1 sm:grid-cols-12 gap-3 bg-slate-50 rounded-xl p-4 border border-slate-200"
                            >
                                @csrf
                                <div class="sm:col-span-5">
                                    <x-input-label for="kiosk_visitor_name" value="Nama Tamu" />
                                    <x-text-input
                                        id="kiosk_visitor_name"
                                        name="visitor_name"
                                        type="text"
                                        class="mt-1 block w-full text-sm"
                                        :value="old('visitor_name')"
                                        required
                                        placeholder="Nama lengkap tamu..."
                                    />
                                </div>
                                <div class="sm:col-span-4">
                                    <x-input-label for="kiosk_guest_purpose" value="Keperluan" />
                                    <select id="kiosk_guest_purpose" name="purpose" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500">
                                        @foreach ($purposes as $purposeOption)
                                            <option value="{{ $purposeOption->value }}" @selected(old('purpose', 'baca') === $purposeOption->value)>
                                                {{ $purposeOption->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-3 flex items-end">
                                    <button
                                        type="submit"
                                        class="w-full px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition cursor-pointer"
                                    >
                                        Catat Tamu
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Right Column: Live Today Attendance Feed (Privacy-safe) --}}
                <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Kehadiran Hari Ini</h2>
                            <p class="text-[11px] text-slate-500">12 kunjungan terakhir yang tercatat</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 text-[11px] font-semibold">
                            Live
                        </span>
                    </div>

                    <div class="divide-y divide-slate-100 max-h-[28rem] overflow-y-auto">
                        @forelse ($recentVisits as $visit)
                            <div class="py-2.5 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-sky-100 text-sky-700 text-xs font-bold shrink-0">
                                        {{ $visit->member ? $visit->member->initials() : 'TM' }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-slate-900 truncate">
                                            {{ $visit->displayName() }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 truncate">
                                            {{ $visit->member?->class_name ?: ($visit->member_id ? 'Anggota' : 'Tamu') }}
                                            &bull; {{ $visit->purpose?->label() }}
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-xs font-semibold text-slate-700">{{ $visit->visited_at?->format('H:i') }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $visit->method?->label() }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="py-10 text-center text-xs text-slate-400">
                                Belum ada kunjungan tercatat hari ini. Jadilah pengunjung pertama!
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </main>

        <x-pwa-banner />
    </body>
</html>
