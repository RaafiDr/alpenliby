<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $copy->book?->title }} — {{ $branding['name'] ?? config('app.name', 'Alpenliby') }}</title>
        <x-pwa-head />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-slate-50 text-slate-900 antialiased min-h-screen py-8 px-4">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center justify-between">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-medium brand-text">
                    <x-brand-mark size="h-6 w-6" />
                    <span>&larr; Kembali ke Katalog {{ $branding['name'] ?? '' }}</span>
                </a>
                @if ($isStaff)
                    <a href="{{ route('admin.books.show', $copy->book) }}" class="text-sm font-medium text-slate-700 hover:text-slate-900">Buka di Admin</a>
                @endif
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="text-xs font-mono text-slate-500">{{ $copy->barcode }}</span>
                        <h1 class="text-xl font-bold text-slate-900 mt-1">{{ $copy->book?->title }}</h1>
                        <p class="text-sm text-slate-600">{{ $copy->book?->author ?: 'Pengarang tidak tercatat' }}</p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $copy->status?->value === 'tersedia' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                        {{ $copy->status?->label() }}
                    </span>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm pt-3 border-t border-slate-100">
                    <div>
                        <dt class="text-slate-500 text-xs">Kategori</dt>
                        <dd class="font-medium text-slate-900">{{ $copy->book?->category?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 text-xs">Rak Penyimpanan</dt>
                        <dd class="font-medium text-slate-900">
                            {{ $copy->shelf ? "{$copy->shelf->code} — {$copy->shelf->name}" : '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 text-xs">Posisi Saat Ini</dt>
                        <dd class="font-medium text-slate-900">{{ $copy->location?->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500 text-xs">No. Panggil / ISBN</dt>
                        <dd class="font-medium text-slate-900">{{ $copy->book?->call_number ?: ($copy->book?->isbn ?: '-') }}</dd>
                    </div>
                </dl>
            </div>

            @if ($isStaff)
                <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-3">
                    <h2 class="text-base font-semibold text-slate-900">Riwayat Pergerakan (Khusus Petugas)</h2>
                    <div class="divide-y divide-slate-100 text-sm">
                        @forelse ($movements as $movement)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div>
                                    <span class="font-medium text-slate-900">{{ $movement->movement_type?->label() }}</span>
                                    @if ($movement->member)
                                        <span class="text-slate-600">— {{ $movement->member->name }}</span>
                                    @endif
                                    @if ($movement->note)
                                        <span class="text-slate-500 text-xs block">{{ $movement->note }}</span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 text-right">
                                    <div>{{ $movement->moved_at?->format('d/m/Y H:i') }}</div>
                                    <div>{{ $movement->user?->name }}</div>
                                </div>
                            </div>
                        @empty
                            <p class="text-slate-500">Belum ada riwayat pergerakan.</p>
                        @endforelse
                    </div>
                </div>
            @endif
        </div>

        <x-pwa-banner />
    </body>
</html>
