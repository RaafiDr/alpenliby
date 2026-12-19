@props([
    'title' => 'Masuk',
    'subtitleText' => '',
])

@php
    $brandName = $branding['name'] ?? config('app.name', 'Alpenliby');
    $brandSubtitle = $branding['subtitle'] ?? '';
    $logoSrc = ! empty($branding['logo_url']) ? $branding['logo_url'] : asset('images/logo-alazhar.png');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} — {{ $brandName }}</title>

        <x-pwa-head />

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            body {
                font-family: 'Plus Jakarta Sans', 'Figtree', ui-sans-serif, system-ui, sans-serif;
            }
        </style>
    </head>
    <body class="min-h-screen antialiased relative overflow-x-hidden flex items-center justify-center p-4 sm:p-8 bg-gradient-to-br from-[#00aeef] via-[#0284c7] to-[#1d4ed8]">
        {{-- Subtle Outer Bookshelf Silhouette Backdrop --}}
        <div class="pointer-events-none fixed inset-0 opacity-20 overflow-hidden select-none" aria-hidden="true">
            <svg class="w-full h-full object-cover" viewBox="0 0 1200 800" preserveAspectRatio="xMidYMid slice" fill="none">
                <g fill="white" fill-opacity="0.22">
                    <rect x="30" y="420" width="44" height="360" rx="4" transform="rotate(-6 30 420)" />
                    <rect x="82" y="400" width="52" height="380" rx="4" transform="rotate(-2 82 400)" />
                    <rect x="144" y="435" width="38" height="345" rx="4" />
                    <rect x="190" y="410" width="58" height="370" rx="4" />
                    <rect x="920" y="390" width="50" height="390" rx="4" transform="rotate(3 920 390)" />
                    <rect x="980" y="415" width="44" height="365" rx="4" />
                    <rect x="1034" y="380" width="60" height="400" rx="4" transform="rotate(-4 1034 380)" />
                    <rect x="1105" y="410" width="54" height="370" rx="4" transform="rotate(5 1105 410)" />
                </g>
            </svg>
        </div>

        {{-- Centered Split Auth Card --}}
        <div class="relative z-10 w-full max-w-[920px] bg-white rounded-xl shadow-2xl overflow-hidden grid grid-cols-1 md:grid-cols-12 min-h-[540px]">
            {{-- Left Column: White Auth Form Panel --}}
            <div class="md:col-span-5 bg-white p-8 sm:p-10 flex flex-col justify-between">
                <div class="space-y-6">
                    {{-- Top-left Brand Emblem --}}
                    <div class="flex items-center justify-between">
                        <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 group" title="Kembali ke Katalog">
                            <img
                                src="{{ $logoSrc }}"
                                alt="{{ $brandName }}"
                                class="h-11 w-11 rounded-full object-contain border border-sky-100 bg-white p-0.5 shadow-sm group-hover:scale-105 transition"
                            />
                        </a>

                        <a href="{{ route('home') }}" class="md:hidden text-xs font-medium text-[#0284c7] hover:underline">
                            Katalog &rarr;
                        </a>
                    </div>

                    {{-- Title & Greeting --}}
                    <div class="space-y-1">
                        <h1 class="text-xl font-bold tracking-tight text-slate-900">
                            {{ $brandName }}
                        </h1>
                        <p class="text-xs text-slate-500 leading-relaxed">
                            {{ $subtitleText !== '' ? $subtitleText : 'Silakan masuk ke akun '.($brandSubtitle !== '' ? $brandSubtitle : 'perpustakaan Anda').'.' }}
                        </p>
                    </div>

                    {{-- Session Status --}}
                    <x-auth-session-status class="text-xs" :status="session('status')" />

                    @if ($errors->any())
                        <div class="rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    {{ $slot }}
                </div>

                {{-- Bottom Terms Note --}}
                <div class="pt-6 text-[10px] leading-relaxed text-slate-400">
                    Dengan masuk atau mendaftar, Anda menyetujui<br />
                    <span class="font-semibold text-slate-600">Tata Tertib &amp; Kebijakan Layanan {{ $brandName }}</span>.
                </div>
            </div>

            {{-- Right Column: Blue Bookshelf Panel with Floating Logo Card --}}
            <div class="hidden md:flex md:col-span-7 relative overflow-hidden flex-col justify-between p-8 bg-gradient-to-br from-[#00aeef] via-[#0284c7] to-[#1e40af]">
                {{-- Bookshelf Illustration Layer --}}
                <div class="pointer-events-none absolute inset-0 opacity-30" aria-hidden="true">
                    <svg class="w-full h-full" viewBox="0 0 600 560" preserveAspectRatio="xMidYMax slice" fill="none">
                        <g fill="white">
                            <rect x="18" y="210" width="46" height="350" rx="3" fill-opacity="0.24" transform="rotate(-7 18 210)" />
                            <rect x="74" y="190" width="52" height="370" rx="3" fill-opacity="0.18" transform="rotate(-3 74 190)" />
                            <rect x="134" y="225" width="40" height="335" rx="3" fill-opacity="0.28" />
                            <rect x="182" y="205" width="58" height="355" rx="3" fill-opacity="0.16" />
                            <rect x="248" y="230" width="42" height="330" rx="3" fill-opacity="0.22" />
                            <rect x="298" y="195" width="54" height="365" rx="3" fill-opacity="0.25" />
                            <rect x="360" y="220" width="48" height="340" rx="3" fill-opacity="0.18" />
                            <rect x="416" y="185" width="60" height="375" rx="3" fill-opacity="0.24" transform="rotate(4 416 185)" />
                            <rect x="484" y="210" width="52" height="350" rx="3" fill-opacity="0.20" transform="rotate(8 484 210)" />
                            <rect x="0" y="540" width="600" height="20" fill-opacity="0.30" />
                        </g>
                    </svg>
                </div>

                {{-- Top-right Navigation --}}
                <nav class="relative z-10 flex items-center justify-end gap-6 text-xs font-medium text-white/95">
                    <a href="{{ route('home') }}" class="hover:text-white hover:underline underline-offset-4 transition">Katalog</a>
                    <a href="{{ route('home') }}#koleksi" class="hover:text-white hover:underline underline-offset-4 transition">Koleksi</a>
                    <a href="{{ route('home') }}#kategori" class="hover:text-white hover:underline underline-offset-4 transition">Kategori</a>
                    <a href="{{ route('offline') }}" class="hover:text-white hover:underline underline-offset-4 transition">Offline</a>
                </nav>

                {{-- Centered Floating Square White Card --}}
                <div class="relative z-10 flex-1 flex items-center justify-center py-6">
                    <div class="w-48 h-48 rounded-2xl bg-white shadow-2xl flex flex-col items-center justify-center p-5 text-center">
                        <img
                            src="{{ $logoSrc }}"
                            alt="{{ $brandName }}"
                            class="w-32 h-32 object-contain"
                        />
                        <span class="mt-1.5 text-[11px] font-bold tracking-wide text-slate-700 truncate max-w-full">
                            {{ $brandName }}
                        </span>
                    </div>
                </div>

                <div class="relative z-10 text-right text-[11px] text-white/80">
                    {{ $brandSubtitle !== '' ? $brandSubtitle : 'Sistem Manajemen Perpustakaan' }}
                </div>
            </div>
        </div>

        <x-pwa-banner />
    </body>
</html>
