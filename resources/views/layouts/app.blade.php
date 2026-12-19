<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $branding['name'] ?? config('app.name', 'Alpenliby') }}</title>

        <x-pwa-head />

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#f1f5f9] text-slate-900">
        @php
            $user = Auth::user();
            $navMember = $user?->isAnggota() ? $user->member()->with('memberType')->first() : null;
            $navClass = fn (bool $active): string => $active
                ? 'flex items-center gap-3 px-3 py-2 rounded-lg transition brand-bg text-white font-medium shadow-sm'
                : 'flex items-center gap-3 px-3 py-2 rounded-lg transition text-slate-300 hover:bg-white/10 hover:text-white';
        @endphp

        <div x-data="{ sidebarOpen: false }" class="min-h-screen flex flex-col">
            {{-- Full-width Deep Navy Topbar matching Admin Shell --}}
            <header class="sticky top-0 z-40 h-16 bg-[#071739] text-white border-b border-white/10 px-4 sm:px-5 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                        <x-brand-mark size="h-9 w-9" />
                        <div class="min-w-0 hidden sm:block">
                            <div class="font-bold text-base leading-tight tracking-tight text-white truncate">
                                {{ $branding['name'] ?? config('app.name', 'Alpenliby') }}
                            </div>
                            @if (! empty($branding['subtitle']))
                                <div class="text-[11px] leading-tight text-sky-200/80 truncate">{{ $branding['subtitle'] }}</div>
                            @endif
                        </div>
                    </a>

                    <button
                        type="button"
                        @click="sidebarOpen = !sidebarOpen"
                        class="lg:hidden p-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white"
                        aria-label="Buka menu"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>

                {{-- Center Quick Catalog Search --}}
                @if ($user?->isAnggota())
                    <form method="GET" action="{{ route('portal.catalog') }}" class="hidden md:flex flex-1 max-w-md mx-2">
                        <div class="relative w-full">
                            <input
                                type="text"
                                name="q"
                                placeholder="Cari judul buku, pengarang, atau ISBN..."
                                class="w-full rounded-lg border-0 bg-white pl-4 pr-10 py-1.5 text-sm text-slate-800 placeholder:text-slate-400 focus:ring-2 focus:ring-sky-400"
                            />
                            <button type="submit" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-800" aria-label="Cari">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.6-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </button>
                        </div>
                    </form>
                @endif

                {{-- Right Controls --}}
                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    <div class="hidden xl:inline-flex items-center gap-2 bg-white text-slate-800 rounded-lg px-3 py-1.5 text-xs font-medium shadow-sm">
                        <svg class="h-3.5 w-3.5 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>{{ now()->translatedFormat('d M Y') }}</span>
                    </div>

                    <a
                        href="{{ route('home') }}"
                        class="hidden sm:inline-flex p-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white transition"
                        title="Lihat Katalog Publik"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                        </svg>
                    </a>

                    <div class="flex items-center gap-2 pl-2 border-l border-white/15">
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 hover:opacity-90">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-sky-500/25 border border-sky-400/40 text-xs font-bold text-white uppercase">
                                {{ \Illuminate\Support\Str::substr($user?->name ?? 'AG', 0, 2) }}
                            </span>
                            <div class="hidden sm:block leading-tight">
                                <div class="text-xs font-semibold text-white">{{ $user?->name }}</div>
                                <div class="text-[10px] text-emerald-300">{{ $user?->role?->label() }}</div>
                            </div>
                        </a>

                        <form method="POST" action="{{ route('logout') }}" class="ml-1">
                            @csrf
                            <button
                                type="submit"
                                class="p-1.5 rounded-lg text-rose-300 hover:bg-rose-500/20 hover:text-rose-200 transition"
                                title="Keluar"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <div class="flex-1 flex min-h-0">
                {{-- Mobile Backdrop --}}
                <div
                    x-show="sidebarOpen"
                    x-cloak
                    @click="sidebarOpen = false"
                    class="fixed inset-0 z-30 bg-slate-900/60 lg:hidden"
                ></div>

                {{-- Deep Navy Sidebar matching Admin Shell --}}
                <aside
                    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                    class="fixed inset-y-0 left-0 top-16 z-40 w-60 bg-[#0a1d44] text-slate-200 transform transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-0 flex flex-col shrink-0"
                >
                    <nav class="flex-1 px-3 py-4 space-y-5 overflow-y-auto text-[13px]">
                        @if ($user?->isAnggota())
                            <div>
                                <a href="{{ route('portal.dashboard') }}" class="{{ $navClass(request()->routeIs('dashboard') || request()->routeIs('portal.dashboard')) }}">
                                    <svg class="h-4 w-4 text-sky-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                    </svg>
                                    <span>Dashboard</span>
                                </a>
                            </div>

                            <div>
                                <p class="px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-sky-300/60">Koleksi &amp; Sirkulasi</p>
                                <div class="space-y-0.5">
                                    <a href="{{ route('portal.catalog') }}" class="{{ $navClass(request()->routeIs('portal.catalog')) }}">
                                        <svg class="h-4 w-4 text-amber-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                        </svg>
                                        <span>Katalog &amp; Reservasi</span>
                                    </a>
                                    <a href="{{ route('portal.loans') }}" class="{{ $navClass(request()->routeIs('portal.loans')) }}">
                                        <svg class="h-4 w-4 text-emerald-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                        </svg>
                                        <span>Pinjaman &amp; Denda</span>
                                    </a>
                                    <a href="{{ route('portal.reservations') }}" class="{{ $navClass(request()->routeIs('portal.reservations')) }}">
                                        <svg class="h-4 w-4 text-teal-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span>Reservasi Saya</span>
                                    </a>
                                </div>
                            </div>

                            <div>
                                <p class="px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-sky-300/60">Keanggotaan</p>
                                <div class="space-y-0.5">
                                    <a href="{{ route('portal.card') }}" class="{{ $navClass(request()->routeIs('portal.card')) }}">
                                        <svg class="h-4 w-4 text-pink-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0" />
                                        </svg>
                                        <span>Kartu Digital</span>
                                    </a>
                                    <a href="{{ route('portal.purchase-requests') }}" class="{{ $navClass(request()->routeIs('portal.purchase-requests')) }}">
                                        <svg class="h-4 w-4 text-indigo-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v16m8-8H4" />
                                        </svg>
                                        <span>Usulan Buku</span>
                                    </a>
                                    <a href="{{ route('kiosk.visits.index') }}" class="{{ $navClass(request()->routeIs('kiosk.visits.*')) }}">
                                        <svg class="h-4 w-4 text-emerald-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Portal Kunjungan</span>
                                    </a>
                                    <a href="{{ route('profile.edit') }}" class="{{ $navClass(request()->routeIs('profile.edit')) }}">
                                        <svg class="h-4 w-4 text-cyan-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        <span>Profil Akun</span>
                                    </a>
                                </div>
                            </div>
                        @else
                            <div>
                                <a href="{{ route('admin.dashboard') }}" class="{{ $navClass(false) }}">
                                    <span>Kembali ke Admin</span>
                                </a>
                                <a href="{{ route('profile.edit') }}" class="{{ $navClass(request()->routeIs('profile.edit')) }}">
                                    <span>Profil Akun</span>
                                </a>
                            </div>
                        @endif
                    </nav>

                    {{-- Bottom Sidebar Member Card Summary Box --}}
                    @if ($user?->isAnggota())
                        <div class="p-3 border-t border-white/10">
                            <div class="rounded-xl bg-[#06122c] border border-white/10 p-3 text-xs space-y-1.5">
                                <div class="flex items-center gap-1.5 font-semibold text-amber-300">
                                    <span class="h-2 w-2 rounded-full {{ $navMember !== null ? 'bg-emerald-400' : 'bg-amber-400' }}"></span>
                                    <span>Info Keanggotaan</span>
                                </div>
                                @if ($navMember !== null)
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-slate-400">Kode</span>
                                        <span class="font-mono font-semibold text-white">{{ $navMember->member_code }}</span>
                                    </div>
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-slate-400">Jenis</span>
                                        <span class="font-semibold text-sky-300">{{ $navMember->memberType?->name ?? '-' }}</span>
                                    </div>
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-slate-400">Berlaku</span>
                                        <span class="font-semibold text-emerald-300">{{ $navMember->expired_at?->format('d/m/Y') ?? '-' }}</span>
                                    </div>
                                @else
                                    <div class="text-[11px] text-slate-400 leading-snug">
                                        Belum tertaut kartu anggota.
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </aside>

                {{-- Main Content --}}
                <div class="flex-1 flex flex-col min-w-0">
                    @isset($header)
                        <div class="bg-white/80 backdrop-blur-sm border-b border-slate-200 px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
                            <div>{{ $header }}</div>
                            @if ($user?->isAnggota())
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ route('portal.catalog') }}" class="px-3 py-1.5 rounded-lg brand-bg text-white text-xs font-medium shadow-sm">
                                        Cari Buku
                                    </a>
                                    <a href="{{ route('portal.card') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50">
                                        Kartu Digital
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endisset

                    <main class="flex-1 p-4 sm:p-5 lg:p-6 max-w-[1440px] w-full mx-auto space-y-5">
                        {{ $slot }}
                    </main>
                </div>
            </div>
        </div>

        <x-pwa-banner />
    </body>
</html>
