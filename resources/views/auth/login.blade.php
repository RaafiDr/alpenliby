@php
    $brandSubtitle = $branding['subtitle'] ?? '';
    $subtitleText = 'Selamat Datang Kembali. Silakan masuk ke akun '.($brandSubtitle !== '' ? $brandSubtitle : 'perpustakaan Anda').'.';
@endphp

<x-auth-split-layout title="Masuk" :subtitle-text="$subtitleText">
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        {{-- Stacked Clean Input Box --}}
        <div class="rounded-md border border-slate-200 divide-y divide-slate-200 overflow-hidden focus-within:border-[#0284c7] focus-within:ring-1 focus-within:ring-[#0284c7] transition">
            <div>
                <label for="email" class="sr-only">{{ __('Email') }}</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="Masukkan email Anda"
                    class="block w-full border-0 bg-white px-3.5 py-3 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0"
                />
            </div>
            <div>
                <label for="password" class="sr-only">{{ __('Password') }}</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Kata sandi"
                    class="block w-full border-0 bg-white px-3.5 py-3 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0"
                />
            </div>
        </div>

        {{-- Remember Me & Forgot Password --}}
        <div class="flex items-center justify-between gap-2 text-[11px] sm:text-xs">
            <label for="remember_me" class="inline-flex items-center gap-1.5 text-slate-500 cursor-pointer select-none">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="h-3.5 w-3.5 rounded border-slate-300 text-[#0284c7] focus:ring-[#0284c7]"
                />
                <span>Ingat saya</span>
            </label>

            @if (Route::has('password.request'))
                <a
                    href="{{ route('password.request') }}"
                    class="text-slate-500 hover:text-[#0284c7] transition"
                >
                    Lupa kata sandi?
                </a>
            @endif
        </div>

        {{-- Dual Action Buttons --}}
        <div class="flex items-center gap-3 pt-1">
            <button
                type="submit"
                class="flex-1 sm:flex-none px-7 py-2.5 rounded-md bg-gradient-to-r from-[#00aeef] to-[#0284c7] hover:opacity-95 text-white text-xs font-semibold shadow-sm transition cursor-pointer"
            >
                Masuk
            </button>

            @if (Route::has('register'))
                <a
                    href="{{ route('register') }}"
                    class="flex-1 sm:flex-none text-center px-6 py-2.5 rounded-md border border-[#0284c7] text-[#0284c7] hover:bg-sky-50 text-xs font-semibold transition"
                >
                    Daftar
                </a>
            @endif
        </div>
    </form>
</x-auth-split-layout>
