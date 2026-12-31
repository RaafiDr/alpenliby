<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' — ' : '' }}{{ $branding['name'] ?? config('app.name', 'Alpenliby') }}</title>

        <x-pwa-head />

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-[#f1f5f9] text-slate-900">
        @php
            $shellMeta = $adminShellMeta ?? [
                'overdue_count' => 0,
                'today_hours_label' => '-',
                'due_date_mode_label' => 'Mode A (Geser)',
                'max_unpaid_fine' => 10000,
            ];
            $navClass = fn (bool $active): string => $active
                ? 'flex items-center gap-3 px-3 py-2 rounded-lg transition brand-bg text-white font-medium shadow-sm'
                : 'flex items-center gap-3 px-3 py-2 rounded-lg transition text-slate-300 hover:bg-white/10 hover:text-white';
        @endphp

        <div x-data="{ sidebarOpen: false }" class="min-h-screen flex flex-col">
            {{-- Full-width Deep Navy Topbar --}}
            <header class="sticky top-0 z-40 h-16 bg-[#071739] text-white border-b border-white/10 px-4 sm:px-5 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 shrink-0">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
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

                {{-- Center Quick Lookup Search --}}
                <form method="GET" action="{{ route('admin.lookup.index') }}" class="hidden md:flex flex-1 max-w-md mx-2">
                    <div class="relative w-full">
                        <input
                            type="text"
                            name="code"
                            value="{{ request()->query('code', request()->query('search', '')) }}"
                            placeholder="Cari judul buku, pengarang, barcode, atau anggota..."
                            class="w-full rounded-lg border-0 bg-white pl-4 pr-10 py-1.5 text-sm text-slate-800 placeholder:text-slate-400 focus:ring-2 focus:ring-sky-400"
                        />
                        <button type="submit" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-800" aria-label="Cari">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.6-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </button>
                    </div>
                </form>

                {{-- Right Controls --}}
                <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                    <div class="hidden xl:inline-flex items-center gap-2 bg-white text-slate-800 rounded-lg px-3 py-1.5 text-xs font-medium shadow-sm">
                        <svg class="h-3.5 w-3.5 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>{{ now()->translatedFormat('d M Y') }}</span>
                    </div>

                    <a
                        href="{{ route('admin.loans.index', ['filter' => 'overdue']) }}"
                        class="relative p-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white transition"
                        title="Pinjaman Terlambat"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        @if ($shellMeta['overdue_count'] > 0)
                            <span class="absolute -top-0.5 -right-0.5 inline-flex h-4 min-w-[16px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">
                                {{ $shellMeta['overdue_count'] }}
                            </span>
                        @endif
                    </a>

                    @can('manage-system')
                        <a
                            href="{{ route('admin.settings.edit') }}"
                            class="hidden sm:inline-flex p-2 rounded-lg text-slate-300 hover:bg-white/10 hover:text-white transition"
                            title="Pengaturan"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </a>
                    @endcan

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
                                {{ \Illuminate\Support\Str::substr(Auth::user()->name, 0, 2) }}
                            </span>
                            <div class="hidden sm:block leading-tight">
                                <div class="text-xs font-semibold text-white">{{ Auth::user()->name }}</div>
                                <div class="text-[10px] text-emerald-300">{{ Auth::user()->role?->label() }}</div>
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

                {{-- Deep Navy Sidebar --}}
                <aside
                    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                    class="fixed inset-y-0 left-0 top-16 z-40 w-60 bg-[#0a1d44] text-slate-200 transform transition-transform duration-200 ease-in-out lg:translate-x-0 lg:static lg:inset-0 flex flex-col shrink-0"
                >
                    <nav class="flex-1 px-3 py-4 space-y-5 overflow-y-auto text-[13px]">
                        <div>
                            <a href="{{ route('admin.dashboard') }}" class="{{ $navClass(request()->routeIs('admin.dashboard')) }}">
                                <svg class="h-4 w-4 text-sky-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                                <span>Dashboard</span>
                            </a>
                        </div>

                        <div>
                            <p class="px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-sky-300/60">Master &amp; Katalog</p>
                            <div class="space-y-0.5">
                                @php
                                    $memberGroup = request()->query('group', '');
                                    $onMembersRoute = request()->routeIs('admin.members.*');
                                @endphp
                                <div x-data="{ membersOpen: @js($onMembersRoute) }" class="space-y-0.5">
                                    <button
                                        type="button"
                                        @click="membersOpen = !membersOpen"
                                        class="w-full {{ $navClass($onMembersRoute) }} justify-between cursor-pointer"
                                    >
                                        <span class="flex items-center gap-3 min-w-0">
                                            <svg class="h-4 w-4 text-pink-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            <span>Anggota</span>
                                        </span>
                                        <svg
                                            class="h-3.5 w-3.5 shrink-0 transition-transform duration-150"
                                            :class="membersOpen ? 'rotate-180' : ''"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>

                                    @php
                                        $memberCounts = $shellMeta['member_counts'] ?? ['all' => 0, 'siswa' => 0, 'guru' => 0, 'karyawan' => 0];
                                    @endphp
                                    <div x-show="membersOpen" x-cloak class="pl-5 space-y-0.5 pt-0.5">
                                        <a href="{{ route('admin.members.index') }}" class="{{ $navClass($onMembersRoute && $memberGroup === '') }} py-1.5 text-xs">
                                            <span class="h-1.5 w-1.5 rounded-full bg-slate-300 shrink-0"></span>
                                            <span>Semua Anggota</span>
                                            <span class="ml-auto font-mono text-[11px] opacity-80">{{ number_format($memberCounts['all']) }}</span>
                                        </a>
                                        <a href="{{ route('admin.members.index', ['group' => 'siswa']) }}" class="{{ $navClass($onMembersRoute && $memberGroup === 'siswa') }} py-1.5 text-xs">
                                            <span class="h-1.5 w-1.5 rounded-full bg-sky-300 shrink-0"></span>
                                            <span>Siswa</span>
                                            <span class="ml-auto font-mono text-[11px] opacity-80">{{ number_format($memberCounts['siswa']) }}</span>
                                        </a>
                                        <a href="{{ route('admin.members.index', ['group' => 'guru']) }}" class="{{ $navClass($onMembersRoute && $memberGroup === 'guru') }} py-1.5 text-xs">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-300 shrink-0"></span>
                                            <span>Guru</span>
                                            <span class="ml-auto font-mono text-[11px] opacity-80">{{ number_format($memberCounts['guru']) }}</span>
                                        </a>
                                        <a href="{{ route('admin.members.index', ['group' => 'karyawan']) }}" class="{{ $navClass($onMembersRoute && $memberGroup === 'karyawan') }} py-1.5 text-xs">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-300 shrink-0"></span>
                                            <span>Karyawan</span>
                                            <span class="ml-auto font-mono text-[11px] opacity-80">{{ number_format($memberCounts['karyawan']) }}</span>
                                        </a>
                                    </div>
                                </div>
                                <a href="{{ route('admin.member-types.index') }}" class="{{ $navClass(request()->routeIs('admin.member-types.*')) }}">
                                    <svg class="h-4 w-4 text-indigo-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0" />
                                    </svg>
                                    <span>Jenis Anggota</span>
                                </a>
                                <a href="{{ route('admin.books.index') }}" class="{{ $navClass(request()->routeIs('admin.books.*')) }}">
                                    <svg class="h-4 w-4 text-amber-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                    <span>Katalog &amp; Eksemplar</span>
                                </a>
                                <a href="{{ route('admin.categories.index') }}" class="{{ $navClass(request()->routeIs('admin.categories.*')) }}">
                                    <svg class="h-4 w-4 text-emerald-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                    </svg>
                                    <span>Kategori Buku</span>
                                </a>
                                <a href="{{ route('admin.shelves.index') }}" class="{{ $navClass(request()->routeIs('admin.shelves.*')) }}">
                                    <svg class="h-4 w-4 text-cyan-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                    </svg>
                                    <span>Rak Penyimpanan</span>
                                </a>
                            </div>
                        </div>

                        <div>
                            <p class="px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-sky-300/60">Sirkulasi</p>
                            <div class="space-y-0.5">
                                <a href="{{ route('admin.loans.create') }}" class="{{ $navClass(request()->routeIs('admin.loans.create')) }}">
                                    <svg class="h-4 w-4 text-emerald-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v16m8-8H4" />
                                    </svg>
                                    <span>Peminjaman Baru</span>
                                </a>
                                <a href="{{ route('admin.returns.create') }}" class="{{ $navClass(request()->routeIs('admin.returns.*')) }}">
                                    <svg class="h-4 w-4 text-sky-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                                    </svg>
                                    <span>Pengembalian</span>
                                </a>
                                <a href="{{ route('admin.lookup.index') }}" class="{{ $navClass(request()->routeIs('admin.lookup.*')) }}">
                                    <svg class="h-4 w-4 text-violet-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4" />
                                    </svg>
                                    <span>Cek Kode &amp; Eksemplar</span>
                                </a>
                                <a href="{{ route('admin.loans.index') }}" class="{{ $navClass(request()->routeIs('admin.loans.index') || request()->routeIs('admin.loans.show')) }}">
                                    <svg class="h-4 w-4 text-amber-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <span>Daftar Pinjaman</span>
                                </a>
                                <a href="{{ route('admin.fines.index') }}" class="{{ $navClass(request()->routeIs('admin.fines.*')) }}">
                                    <svg class="h-4 w-4 text-rose-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Denda</span>
                                </a>
                                <a href="{{ route('admin.reservations.index') }}" class="{{ $navClass(request()->routeIs('admin.reservations.*')) }}">
                                    <svg class="h-4 w-4 text-teal-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span>Reservasi</span>
                                </a>
                                <a href="{{ route('admin.sanctions.index') }}" class="{{ $navClass(request()->routeIs('admin.sanctions.*')) }}">
                                    <svg class="h-4 w-4 text-orange-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <span>Sanksi</span>
                                </a>
                            </div>
                        </div>

                        <div>
                            <p class="px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-sky-300/60">Operasional Lanjutan</p>
                            <div class="space-y-0.5">
                                <a href="{{ route('admin.visits.index') }}" class="{{ $navClass(request()->routeIs('admin.visits.*')) }}">
                                    <span>Kunjungan</span>
                                </a>
                                <a href="{{ route('admin.purchase-requests.index') }}" class="{{ $navClass(request()->routeIs('admin.purchase-requests.*')) }}">
                                    <span>Usulan Pengadaan</span>
                                </a>
                                <a href="{{ route('admin.group-loans.index') }}" class="{{ $navClass(request()->routeIs('admin.group-loans.*')) }}">
                                    <span>Peminjaman Kelompok</span>
                                </a>
                                <a href="{{ route('admin.stocktake.index') }}" class="{{ $navClass(request()->routeIs('admin.stocktake.*')) }}">
                                    <span>Stok Opname</span>
                                </a>
                                <a href="{{ route('admin.promotions.index') }}" class="{{ $navClass(request()->routeIs('admin.promotions.*')) }}">
                                    <span>Kenaikan Kelas</span>
                                </a>
                                <a href="{{ route('admin.imports.index') }}" class="{{ $navClass(request()->routeIs('admin.imports.*')) }}">
                                    <span>Impor Data</span>
                                </a>
                                <a href="{{ route('admin.exports.index') }}" class="{{ $navClass(request()->routeIs('admin.exports.*')) }}">
                                    <span>Ekspor Data</span>
                                </a>
                                <a href="{{ route('admin.reports.index') }}" class="{{ $navClass(request()->routeIs('admin.reports.*')) }}">
                                    <span>Laporan (13)</span>
                                </a>
                            </div>
                        </div>

                        @can('manage-system')
                            <div>
                                <p class="px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-sky-300/60">Administrasi</p>
                                <div class="space-y-0.5">
                                    <a href="{{ route('admin.users.index') }}" class="{{ $navClass(request()->routeIs('admin.users.*')) }}">
                                        <span>Pengguna &amp; Petugas</span>
                                    </a>
                                    <a href="{{ route('admin.hours.edit') }}" class="{{ $navClass(request()->routeIs('admin.hours.*')) }}">
                                        <span>Jam Operasional</span>
                                    </a>
                                    <a href="{{ route('admin.holidays.index') }}" class="{{ $navClass(request()->routeIs('admin.holidays.*')) }}">
                                        <span>Hari Libur</span>
                                    </a>
                                    <a href="{{ route('admin.settings.edit') }}" class="{{ $navClass(request()->routeIs('admin.settings.*')) }}">
                                        <span>Pengaturan Aturan</span>
                                    </a>
                                    <a href="{{ route('admin.readiness.index') }}" class="{{ $navClass(request()->routeIs('admin.readiness.*')) }}">
                                        <span>Kesiapan &amp; Backup</span>
                                    </a>
                                </div>
                            </div>
                        @endcan
                    </nav>

                    {{-- Bottom Sidebar Live Status Box --}}
                    <div class="p-3 border-t border-white/10">
                        <div class="rounded-xl bg-[#06122c] border border-white/10 p-3 text-xs space-y-1.5">
                            <div class="flex items-center gap-1.5 font-semibold text-amber-300">
                                <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                                <span>Info Operasional</span>
                            </div>
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="text-slate-400">Jam Buka</span>
                                <span class="font-semibold text-white">{{ $shellMeta['today_hours_label'] }}</span>
                            </div>
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="text-slate-400">Jatuh Tempo</span>
                                <span class="font-semibold text-sky-300">{{ $shellMeta['due_date_mode_label'] }}</span>
                            </div>
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="text-slate-400">Batas Denda</span>
                                <span class="font-semibold text-emerald-300">Rp{{ number_format($shellMeta['max_unpaid_fine'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </aside>

                {{-- Main Content --}}
                <div class="flex-1 flex flex-col min-w-0">
                    @isset($header)
                        <div class="bg-white/80 backdrop-blur-sm border-b border-slate-200 px-4 sm:px-6 py-3 flex items-center justify-between">
                            <div>{{ $header }}</div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.loans.create') }}" class="px-3 py-1.5 rounded-lg brand-bg text-white text-xs font-medium shadow-sm">
                                    + Pinjam
                                </a>
                                <a href="{{ route('admin.returns.create') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50">
                                    Pengembalian
                                </a>
                            </div>
                        </div>
                    @endisset

                    <main class="flex-1 p-4 sm:p-5 lg:p-6 max-w-[1440px] w-full mx-auto space-y-5">
                        @if (session('status'))
                            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                                {{ session('status') }}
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

                        {{ $slot }}
                    </main>
                </div>
            </div>
        </div>

        <x-pwa-banner />
    </body>
</html>
