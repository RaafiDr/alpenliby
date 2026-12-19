<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Verifikasi Kartu Anggota — {{ $branding['name'] ?? config('app.name', 'Alpenliby') }}</title>
        <x-pwa-head />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50 text-slate-900 antialiased min-h-screen py-8 px-4">
        <div class="max-w-lg mx-auto space-y-4">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-medium brand-text">
                <x-brand-mark size="h-6 w-6" />
                <span>&larr; Kembali ke Katalog {{ $branding['name'] ?? '' }}</span>
            </a>

            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        @if ($canViewPrivateDetails && $member->photoDisplayUrl())
                            <img
                                src="{{ $member->photoDisplayUrl() }}"
                                alt="{{ $member->name }}"
                                class="h-14 w-14 rounded-xl object-cover border border-slate-200 shrink-0"
                            />
                        @endif
                        <div>
                            <div class="text-xs text-slate-500 uppercase tracking-wide">Kartu Anggota {{ $branding['name'] ?? 'Perpustakaan' }}</div>
                            <h1 class="text-lg font-bold font-mono text-slate-900 mt-1">{{ $member->member_code }}</h1>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $member->status?->value === 'aktif' && ! $member->isExpired() ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                        {{ $member->isExpired() ? 'Kedaluwarsa' : $member->status?->label() }}
                    </span>
                </div>

                <dl class="space-y-2 text-sm border-t border-slate-100 pt-3">
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Jenis Keanggotaan</dt>
                        <dd class="font-medium text-slate-900">{{ $member->memberType?->name }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-slate-500">Berlaku Hingga</dt>
                        <dd class="font-medium text-slate-900">{{ $member->expired_at?->format('d/m/Y') }}</dd>
                    </div>

                    @if ($canViewPrivateDetails)
                        <div class="flex justify-between pt-2 border-t border-slate-100">
                            <dt class="text-slate-500">Nama</dt>
                            <dd class="font-medium text-slate-900">{{ $member->name }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">No. Identitas</dt>
                            <dd class="font-medium text-slate-900">{{ $member->id_number ?: '-' }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Email</dt>
                            <dd class="font-medium text-slate-900">{{ $member->email ?: '-' }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Telepon</dt>
                            <dd class="font-medium text-slate-900">{{ $member->phone ?: '-' }}</dd>
                        </div>
                    @else
                        <p class="text-xs text-slate-500 pt-2 border-t border-slate-100">
                            Data pribadi anggota disembunyikan. Silakan login sebagai petugas atau pemilik kartu untuk melihat detail lengkap.
                        </p>
                    @endif
                </dl>
            </div>
        </div>

        <x-pwa-banner />
    </body>
</html>
