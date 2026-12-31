@php
    $brandName = $branding['name'] ?? config('app.name', 'Alpenliby');
    $brandSubtitle = $branding['subtitle'] ?? '';
    $feedback = session('kiosk_feedback');
    $isOpenToday = $todayHours !== null && ! $todayHours->is_closed;
    $openHoursText = ! $isOpenToday
        ? 'Tutup Hari Ini'
        : substr((string) $todayHours->open_time, 0, 5).' - '.substr((string) $todayHours->close_time, 0, 5);
    $hasGuestErrors = $errors->hasAny(['visitor_name', 'guest_institution', 'guest_position', 'purpose_note']);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Portal Kunjungan — {{ $brandName }}</title>

        <x-pwa-head />

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="font-sans antialiased bg-[#f1f5f9] text-slate-900 min-h-screen flex flex-col"
        x-data="{
            activeTab: @js($hasGuestErrors ? 'guest' : 'member'),
            clockText: '',
            showSuccessModal: @js(is_array($feedback)),
            isDuplicateFeedback: @js(is_array($feedback) && (bool) ($feedback['duplicate'] ?? false)),
            countdownPct: 100,
            modalTimer: null,
            countdownInterval: null,
            playFeedbackTone(isDuplicate) {
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    const ctx = new AudioCtx();
                    const notes = isDuplicate ? [440, 392] : [523.25, 659.25, 783.99];
                    notes.forEach((freq, idx) => {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(freq, ctx.currentTime + idx * 0.1);
                        gain.gain.setValueAtTime(0.001, ctx.currentTime + idx * 0.1);
                        gain.gain.exponentialRampToValueAtTime(0.14, ctx.currentTime + idx * 0.1 + 0.02);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + idx * 0.1 + 0.18);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(ctx.currentTime + idx * 0.1);
                        osc.stop(ctx.currentTime + idx * 0.1 + 0.2);
                    });
                } catch (e) {}
            },
            closeSuccessModal() {
                this.showSuccessModal = false;
                if (this.modalTimer) clearTimeout(this.modalTimer);
                if (this.countdownInterval) clearInterval(this.countdownInterval);
                this.$nextTick(() => {
                    const inputEl = document.getElementById('kiosk_visit_code');
                    if (inputEl && this.activeTab === 'member') {
                        inputEl.focus();
                    }
                });
            },
            init() {
                const tick = () => {
                    const now = new Date();
                    this.clockText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                };
                tick();
                setInterval(tick, 1000);

                if (this.showSuccessModal) {
                    this.playFeedbackTone(this.isDuplicateFeedback);
                    const totalMs = 4000;
                    const startedAt = Date.now();
                    this.countdownInterval = setInterval(() => {
                        const elapsed = Date.now() - startedAt;
                        this.countdownPct = Math.max(0, 100 - (elapsed / totalMs) * 100);
                    }, 50);
                    this.modalTimer = setTimeout(() => this.closeSuccessModal(), totalMs);
                }
            }
        }"
        @keydown.escape.window="if (showSuccessModal) closeSuccessModal()"
    >
        {{-- Full-width Deep Navy Topbar matching Admin Dashboard --}}
        <header class="sticky top-0 z-40 h-16 bg-[#071739] text-white border-b border-white/10 px-4 sm:px-6 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('kiosk.visits.index') }}" class="flex items-center gap-2.5 min-w-0">
                    <x-brand-mark size="h-9 w-9" />
                    <div class="min-w-0">
                        <div class="font-bold text-base leading-tight tracking-tight text-white truncate">
                            {{ $brandName }}
                        </div>
                        @if ($brandSubtitle !== '')
                            <div class="text-[11px] leading-tight text-sky-200/80 truncate">{{ $brandSubtitle }}</div>
                        @endif
                    </div>
                </a>
            </div>

            <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                <div class="hidden md:inline-flex items-center gap-2 bg-white/10 border border-white/15 text-white rounded-lg px-3 py-1.5 text-xs font-medium">
                    <span class="h-2 w-2 rounded-full {{ $isOpenToday ? 'bg-emerald-400' : 'bg-rose-400' }}"></span>
                    <span>Jam Layanan: {{ $openHoursText }}</span>
                </div>

                <div class="inline-flex items-center gap-2 bg-white text-slate-800 rounded-lg px-3 py-1.5 text-xs font-semibold shadow-sm">
                    <svg class="h-3.5 w-3.5 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span class="hidden sm:inline">{{ now()->translatedFormat('d M Y') }}</span>
                    <span class="font-mono text-sky-700" x-text="clockText"></span>
                </div>

                <a
                    href="{{ route('home') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-medium text-white transition"
                >
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span>Katalog</span>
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

        {{-- Dashboard-style Page Subheader --}}
        <div class="bg-white border-b border-slate-200">
            <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">Portal Kunjungan Perpustakaan</h1>
                    <p class="text-xs text-slate-500">Absensi mandiri siswa/anggota dan buku tamu pengunjung luar secara real-time</p>
                </div>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-medium">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                    </span>
                </div>
            </div>
        </div>

        <main class="flex-1 max-w-7xl w-full mx-auto p-4 sm:p-6 space-y-5">
            {{-- Row 1: Dashboard-Style Gradient Sparkline KPI Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
                <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#0ea5e9] to-[#0284c7] text-white p-4 shadow-sm flex flex-col justify-between">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-medium text-sky-100">Total Kunjungan Hari Ini</div>
                            <div class="mt-1 text-2xl sm:text-3xl font-bold tracking-tight">{{ number_format($todayTotal) }}</div>
                        </div>
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-white/20 shrink-0">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </span>
                    </div>
                    <div class="mt-2 text-[10px] text-sky-100">Seluruh anggota &amp; tamu tercatat</div>
                    <svg class="mt-1.5 w-full h-6 text-white/35" viewBox="0 0 120 24" fill="none">
                        <path d="M2 20 C20 14, 35 18, 52 10 C70 4, 88 16, 118 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    </svg>
                </div>

                <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#10b981] to-[#059669] text-white p-4 shadow-sm flex flex-col justify-between">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-medium text-emerald-100">Siswa / Anggota Hadir</div>
                            <div class="mt-1 text-2xl sm:text-3xl font-bold tracking-tight">{{ number_format($uniqueMembers) }}</div>
                        </div>
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-white/20 shrink-0">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                    </div>
                    <div class="mt-2 text-[10px] text-emerald-100">Pengunjung anggota unik hari ini</div>
                    <svg class="mt-1.5 w-full h-6 text-white/35" viewBox="0 0 120 24" fill="none">
                        <path d="M2 18 C24 20, 40 8, 62 12 C84 15, 98 6, 118 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    </svg>
                </div>

                <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#f59e0b] to-[#ea580c] text-white p-4 shadow-sm flex flex-col justify-between">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-medium text-amber-100">Tamu Non-Anggota</div>
                            <div class="mt-1 text-2xl sm:text-3xl font-bold tracking-tight">{{ number_format($guestCount ?? 0) }}</div>
                        </div>
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-white/20 shrink-0">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </span>
                    </div>
                    <div class="mt-2 text-[10px] text-amber-100">Tamu instansi &amp; umum hari ini</div>
                    <svg class="mt-1.5 w-full h-6 text-white/35" viewBox="0 0 120 24" fill="none">
                        <path d="M2 15 C25 10, 45 19, 68 9 C88 3, 102 14, 118 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    </svg>
                </div>

                <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-[#6366f1] to-[#4f46e5] text-white p-4 shadow-sm">
                    <div class="text-[11px] font-medium text-indigo-100">Rincian Keperluan Hari Ini</div>
                    <div class="mt-2 grid grid-cols-2 gap-1.5 text-[11px]">
                        @foreach ($purposes as $purpose)
                            <div class="flex items-center justify-between bg-white/15 rounded-md px-2 py-1">
                                <span class="text-indigo-100 truncate">{{ $purpose->label() }}</span>
                                <span class="font-bold text-white ml-1">{{ $summary[$purpose->value] ?? 0 }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Row 2: Main Check-In Panel + Live Attendance Panel --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                {{-- Left Column: Self-Service Check-In Form --}}
                <div class="lg:col-span-7 space-y-4">
                    {{-- Welcome Confirmation Banner --}}
                    @if (is_array($feedback))
                        <div class="rounded-xl border p-4 sm:p-5 shadow-sm flex items-center gap-4 {{ $feedback['duplicate'] ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50 border-emerald-200' }}">
                            <div class="h-12 w-12 rounded-xl {{ $feedback['duplicate'] ? 'bg-amber-500' : 'bg-emerald-600' }} text-white font-bold text-base flex items-center justify-center shrink-0 shadow-sm">
                                {{ $feedback['initials'] }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-[11px] font-bold uppercase tracking-wider {{ $feedback['duplicate'] ? 'text-amber-700' : 'text-emerald-700' }}">
                                    {{ $feedback['duplicate'] ? 'Sudah Tercatat Baru Saja' : 'Selamat Datang di Perpustakaan!' }}
                                </div>
                                <div class="text-base sm:text-lg font-bold text-slate-900 truncate">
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
                        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs sm:text-sm text-rose-800">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Unified Dashboard Card with Member / Guest Tabs --}}
                    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                        {{-- Segmented Tab Header --}}
                        <div class="border-b border-slate-200 bg-slate-50/80 px-4 sm:px-6 pt-3 flex items-center gap-2">
                            <button
                                type="button"
                                @click="activeTab = 'member'"
                                :class="activeTab === 'member'
                                    ? 'bg-white text-slate-900 border-slate-200 border-b-white shadow-sm'
                                    : 'bg-transparent text-slate-500 border-transparent hover:text-slate-800'"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-lg border text-xs sm:text-sm font-semibold -mb-px transition cursor-pointer"
                            >
                                <svg class="h-4 w-4" :class="activeTab === 'member' ? 'brand-text' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span>Anggota / Siswa</span>
                            </button>

                            <button
                                type="button"
                                @click="activeTab = 'guest'"
                                :class="activeTab === 'guest'
                                    ? 'bg-white text-slate-900 border-slate-200 border-b-white shadow-sm'
                                    : 'bg-transparent text-slate-500 border-transparent hover:text-slate-800'"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-t-lg border text-xs sm:text-sm font-semibold -mb-px transition cursor-pointer"
                            >
                                <svg class="h-4 w-4" :class="activeTab === 'guest' ? 'brand-text' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                                <span>Tamu Non-Anggota</span>
                            </button>
                        </div>

                        {{-- Tab 1: Student / Member Self Check-In --}}
                        <div
                            x-show="activeTab === 'member'"
                            class="p-5 sm:p-6 space-y-5"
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
                                    if (trimmed.length < 1 || /^[A-Z]{2,10}-/i.test(trimmed) || trimmed.includes('/')) {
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
                                <h2 class="text-base sm:text-lg font-bold text-slate-900">Absensi Kunjungan Mandiri Anggota</h2>
                                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                                    Pilih keperluan kunjungan dari daftar, lalu pindai QR kartu anggota atau ketik nama Anda.
                                </p>
                            </div>

                            <form x-ref="visitForm" method="POST" action="{{ route('kiosk.visits.store') }}" class="space-y-4" autocomplete="off">
                                @csrf
                                <input type="hidden" name="member_id" x-model="selectedMemberId" />

                                {{-- Step 1: Purpose Dropdown List (same style as Guest previously) --}}
                                <div class="space-y-1.5">
                                    <label for="kiosk_member_purpose" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">
                                        1. Pilih Keperluan
                                    </label>
                                    <select
                                        id="kiosk_member_purpose"
                                        name="purpose"
                                        class="block w-full rounded-lg border-slate-300 bg-slate-50/70 text-sm font-medium text-slate-800 shadow-sm focus:border-sky-500 focus:ring-sky-500 py-2.5"
                                    >
                                        @foreach ($purposes as $purposeOption)
                                            <option value="{{ $purposeOption->value }}" @selected(old('purpose', 'baca') === $purposeOption->value)>
                                                {{ $purposeOption->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                {{-- Step 2: Scan Card or Type Name with Instant Autocomplete --}}
                                <div class="space-y-1.5 relative">
                                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                        2. Pindai QR Kartu / Ketik Nama Anggota
                                    </div>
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
                                        class="py-2.5 text-sm sm:text-base"
                                    >
                                        <x-slot:actions>
                                            <button
                                                type="submit"
                                                class="px-5 py-2.5 rounded-lg brand-bg text-white text-xs sm:text-sm font-semibold shadow-sm cursor-pointer transition"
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
                                            Nama "<span class="font-semibold text-slate-700" x-text="query.trim()"></span>" belum ditemukan di daftar anggota. Periksa ejaan atau pindah ke tab
                                            <button type="button" @click="activeTab = 'guest'" class="font-semibold text-sky-700 hover:underline cursor-pointer">Tamu Non-Anggota</button>.
                                        </div>
                                    </div>

                                    <p class="text-[11px] text-slate-400">
                                        Ketik 1–2 huruf nama Anda lalu pilih dari daftar, atau pindai QR kartu anggota. Scan ulang dalam {{ $dedupeMinutes }} menit tidak akan tercatat ganda.
                                    </p>
                                </div>
                            </form>
                        </div>

                        {{-- Tab 2: Non-Member Guest Check-In --}}
                        <div x-show="activeTab === 'guest'" x-cloak class="p-5 sm:p-6 space-y-5">
                            <div>
                                <h2 class="text-base sm:text-lg font-bold text-slate-900">Buku Tamu Pengunjung Non-Anggota</h2>
                                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                                    Lengkapi identitas tamu, asal instansi, jabatan, dan tulis keperluan kunjungan Anda.
                                </p>
                            </div>

                            <form method="POST" action="{{ route('kiosk.visits.guest') }}" class="space-y-4">
                                @csrf

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div class="sm:col-span-2">
                                        <x-input-label for="kiosk_visitor_name" value="Nama Lengkap Tamu" />
                                        <x-text-input
                                            id="kiosk_visitor_name"
                                            name="visitor_name"
                                            type="text"
                                            class="mt-1 block w-full text-sm"
                                            :value="old('visitor_name')"
                                            required
                                            placeholder="Masukkan nama lengkap tamu..."
                                        />
                                    </div>

                                    <div>
                                        <x-input-label for="kiosk_guest_institution" value="Instansi" />
                                        <x-text-input
                                            id="kiosk_guest_institution"
                                            name="guest_institution"
                                            type="text"
                                            class="mt-1 block w-full text-sm"
                                            :value="old('guest_institution')"
                                            required
                                            placeholder="Contoh: Dinas Pendidikan / SMA N 1..."
                                        />
                                    </div>

                                    <div>
                                        <x-input-label for="kiosk_guest_position" value="Jabatan" />
                                        <x-text-input
                                            id="kiosk_guest_position"
                                            name="guest_position"
                                            type="text"
                                            class="mt-1 block w-full text-sm"
                                            :value="old('guest_position')"
                                            required
                                            placeholder="Contoh: Guru / Pengawas / Wali Murid..."
                                        />
                                    </div>

                                    <div class="sm:col-span-2">
                                        <x-input-label for="kiosk_guest_purpose_note" value="Keperluan Kunjungan" />
                                        <textarea
                                            id="kiosk_guest_purpose_note"
                                            name="purpose_note"
                                            rows="3"
                                            required
                                            placeholder="Tuliskan keperluan kunjungan Anda secara singkat..."
                                            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
                                        >{{ old('purpose_note') }}</textarea>
                                    </div>
                                </div>

                                <div class="flex items-center justify-end gap-2 pt-1">
                                    <button
                                        type="submit"
                                        class="px-5 py-2.5 rounded-lg brand-bg text-white text-xs sm:text-sm font-semibold shadow-sm transition cursor-pointer"
                                    >
                                        Catat Kunjungan Tamu
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Right Column: Live Today Attendance Feed (Dashboard Panel Style) --}}
                <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg brand-soft-badge shrink-0">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Kehadiran Hari Ini</h2>
                                <p class="text-[11px] text-slate-500">12 kunjungan terakhir yang tercatat</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-semibold">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            <span>Live</span>
                        </span>
                    </div>

                    <div class="divide-y divide-slate-100 max-h-[30rem] overflow-y-auto px-5">
                        @forelse ($recentVisits as $visit)
                            <div class="py-3 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-full {{ $visit->member_id ? 'bg-sky-100 text-sky-700' : 'bg-amber-100 text-amber-800' }} text-xs font-bold shrink-0">
                                        {{ $visit->member ? $visit->member->initials() : 'TM' }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-slate-900 truncate">
                                            {{ $visit->displayName() }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 truncate">
                                            @if ($visit->member_id)
                                                {{ $visit->member?->class_name ?: 'Anggota' }}
                                            @else
                                                {{ $visit->guestAffiliation() ?: 'Tamu Non-Anggota' }}
                                            @endif
                                            &bull; <span class="text-slate-700 font-medium">{{ $visit->displayPurpose() }}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-xs font-semibold text-slate-700 font-mono">{{ $visit->visited_at?->format('H:i') }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $visit->method?->label() }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="py-12 text-center text-xs text-slate-400">
                                Belum ada kunjungan tercatat hari ini. Jadilah pengunjung pertama!
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </main>

        @if (is_array($feedback))
            {{-- Animated Check-In Success / Duplicate Confirmation Modal --}}
            <div
                x-show="showSuccessModal"
                x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click.self="closeSuccessModal()"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
            >
                <div
                    x-show="showSuccessModal"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                    class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden"
                >
                    <div class="p-6 text-center space-y-4">
                        <div class="mx-auto h-16 w-16 rounded-full flex items-center justify-center shadow-md {{ $feedback['duplicate'] ? 'bg-amber-100 text-amber-600' : 'bg-emerald-100 text-emerald-600' }}">
                            @if ($feedback['duplicate'])
                                <svg class="h-9 w-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            @else
                                <svg class="h-9 w-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            @endif
                        </div>

                        <div class="space-y-1">
                            <div class="text-xs font-bold uppercase tracking-wider {{ $feedback['duplicate'] ? 'text-amber-600' : 'text-emerald-600' }}">
                                {{ $feedback['duplicate'] ? 'Kunjungan Sudah Tercatat' : 'Absensi Berhasil Dicatat!' }}
                            </div>
                            <h3 class="text-xl font-extrabold text-slate-900 leading-tight">
                                {{ $feedback['name'] }}
                            </h3>
                            <p class="text-xs text-slate-500">
                                <span class="font-mono font-semibold text-slate-700">{{ $feedback['code'] }}</span>
                                @if (! empty($feedback['class_name']))
                                    <span>&bull; {{ $feedback['class_name'] }}</span>
                                @endif
                            </p>
                        </div>

                        <div class="rounded-xl bg-slate-50 border border-slate-200 px-4 py-3 grid grid-cols-2 gap-3 text-left text-xs">
                            <div>
                                <div class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Keperluan</div>
                                <div class="font-semibold text-slate-800 mt-0.5 truncate" title="{{ $feedback['purpose_label'] }}">{{ $feedback['purpose_label'] }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] uppercase tracking-wider text-slate-400 font-semibold">Waktu Hadir</div>
                                <div class="font-mono font-bold text-slate-800 mt-0.5">{{ $feedback['visited_time'] }} WIB</div>
                            </div>
                        </div>

                        @if (! empty($feedback['warning']))
                            <div class="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs font-medium text-rose-700">
                                {{ $feedback['warning'] }}
                            </div>
                        @endif

                        <button
                            type="button"
                            @click="closeSuccessModal()"
                            class="w-full py-2.5 px-4 rounded-xl brand-bg text-white text-sm font-semibold shadow-sm transition cursor-pointer"
                        >
                            OK &bull; Scan Pengunjung Berikutnya
                        </button>
                    </div>

                    {{-- Auto-dismiss Progress Bar --}}
                    <div class="h-1.5 w-full bg-slate-100">
                        <div
                            class="h-full transition-all duration-75 {{ $feedback['duplicate'] ? 'bg-amber-500' : 'bg-emerald-500' }}"
                            :style="'width: ' + countdownPct + '%'"
                        ></div>
                    </div>
                </div>
            </div>
        @endif

        <x-pwa-banner />
    </body>
</html>
