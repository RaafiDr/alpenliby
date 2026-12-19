<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">

        <title>Tidak Ada Koneksi — {{ config('app.name', 'Alpenliby') }}</title>

        <x-pwa-head />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10 text-slate-900 antialiased">
        <main class="w-full max-w-md space-y-6 rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.5 16.5a4.5 4.5 0 0 1-.4-8.98 5.5 5.5 0 0 1 10.66.98A3.75 3.75 0 0 1 18 16.5h-9.5ZM3 3l18 18" />
                </svg>
            </div>

            <div class="space-y-2">
                <h1 class="text-xl font-bold text-slate-900">Anda sedang offline</h1>
                <p class="text-sm text-slate-600">
                    Koneksi internet tidak tersedia. Katalog yang pernah dibuka mungkin masih bisa diakses,
                    tetapi peminjaman, pengembalian, denda, dan reservasi memerlukan koneksi online.
                </p>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row sm:justify-center">
                <button
                    type="button"
                    onclick="window.location.reload()"
                    class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    Coba lagi
                </button>
                <a
                    href="{{ route('home') }}"
                    class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Buka katalog
                </a>
            </div>

            <p class="text-xs text-slate-400">
                Transaksi perpustakaan sengaja tidak dijalankan saat offline agar data stok dan jatuh tempo tetap akurat.
            </p>
        </main>
    </body>
</html>
