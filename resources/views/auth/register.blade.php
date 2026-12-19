@php
    $brandSubtitle = $branding['subtitle'] ?? '';
    $subtitleText = 'Buat akun baru untuk mengakses layanan '.($brandSubtitle !== '' ? $brandSubtitle : 'perpustakaan Anda').'.';
@endphp

<x-auth-split-layout title="Daftar" :subtitle-text="$subtitleText">
    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        {{-- Stacked Clean Input Box --}}
        <div class="rounded-md border border-slate-200 divide-y divide-slate-200 overflow-hidden focus-within:border-[#0284c7] focus-within:ring-1 focus-within:ring-[#0284c7] transition">
            <div>
                <label for="name" class="sr-only">{{ __('Name') }}</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder="Nama lengkap"
                    class="block w-full border-0 bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0"
                />
            </div>
            <div>
                <label for="email" class="sr-only">{{ __('Email') }}</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autocomplete="username"
                    placeholder="Alamat email"
                    class="block w-full border-0 bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0"
                />
            </div>
            <div>
                <label for="password" class="sr-only">{{ __('Password') }}</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="new-password"
                    placeholder="Kata sandi"
                    class="block w-full border-0 bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0"
                />
            </div>
            <div>
                <label for="password_confirmation" class="sr-only">{{ __('Confirm Password') }}</label>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="Konfirmasi kata sandi"
                    class="block w-full border-0 bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0"
                />
            </div>
        </div>

        {{-- Dual Action Buttons --}}
        <div class="flex items-center gap-3 pt-1">
            <button
                type="submit"
                class="flex-1 sm:flex-none px-7 py-2.5 rounded-md bg-gradient-to-r from-[#00aeef] to-[#0284c7] hover:opacity-95 text-white text-xs font-semibold shadow-sm transition cursor-pointer"
            >
                Daftar
            </button>

            <a
                href="{{ route('login') }}"
                class="flex-1 sm:flex-none text-center px-5 py-2.5 rounded-md border border-[#0284c7] text-[#0284c7] hover:bg-sky-50 text-xs font-semibold transition"
            >
                Sudah punya akun
            </a>
        </div>
    </form>
</x-auth-split-layout>
