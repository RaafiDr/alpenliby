@php
    $brandName = $branding['name'] ?? config('app.name', 'Alpenliby');
    $brandSubtitle = $branding['subtitle'] ?? '';
    $heroBook = $featuredBooks->first();
    $isNewSort = ($sort ?? 'judul') === 'terbaru';
    $isFiltered = $search !== '' || $selectedCategoryId > 0;

    $coverThemes = [
        ['wrap' => 'bg-gradient-to-br from-[#0ea5e9] to-[#0369a1] text-white', 'spine' => 'bg-[#075985]'],
        ['wrap' => 'bg-gradient-to-br from-[#f97316] to-[#c2410c] text-white', 'spine' => 'bg-[#9a3412]'],
        ['wrap' => 'bg-gradient-to-br from-[#0f172a] to-[#1e293b] text-white', 'spine' => 'bg-[#020617]'],
        ['wrap' => 'bg-gradient-to-br from-[#10b981] to-[#047857] text-white', 'spine' => 'bg-[#065f46]'],
        ['wrap' => 'bg-gradient-to-br from-[#f8fafc] to-[#e2e8f0] text-slate-900 border border-slate-200', 'spine' => 'bg-slate-300'],
    ];

    $buildPayload = fn ($book): array => [
        'id' => $book->id,
        'title' => $book->title,
        'author' => $book->author ?: 'Pengarang tidak tercatat',
        'category' => $book->category?->name ?? 'Umum',
        'is_reference' => (bool) ($book->category?->is_reference ?? false),
        'publisher' => $book->publisher,
        'year' => $book->year,
        'isbn' => $book->isbn,
        'call_number' => $book->call_number,
        'description' => $book->description,
        'cover_url' => $book->coverDisplayUrl(),
        'copies_count' => $book->copies_count,
        'available_copies_count' => $book->available_copies_count,
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Katalog Perpustakaan — {{ $brandName }}</title>
        <x-pwa-head />

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            body {
                font-family: 'Plus Jakarta Sans', 'Figtree', ui-sans-serif, system-ui, sans-serif;
            }
        </style>
    </head>
    <body
        class="bg-white text-slate-900 antialiased min-h-screen flex flex-col"
        x-data="{ selectedBook: null }"
        @keydown.escape.window="selectedBook = null"
    >
        {{-- Top Utility Strip --}}
        <div class="bg-white border-b border-slate-200 text-xs text-slate-600">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-9 flex items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    @auth
                        <span class="inline-flex items-center gap-1.5 font-medium text-slate-800">
                            <svg class="h-3.5 w-3.5 text-slate-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
                            </svg>
                            <span>{{ Auth::user()->name }}</span>
                        </span>
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1 text-slate-500 hover:text-slate-900 transition cursor-pointer">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7" />
                                </svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    @else
                        <span class="inline-flex items-center gap-1.5 text-slate-500">
                            <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
                            </svg>
                            <span>Pengunjung</span>
                        </span>
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-1 font-medium text-slate-700 hover:text-slate-950 transition">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                            <span>Masuk</span>
                        </a>
                    @endauth
                </div>

                <div class="flex items-center gap-1.5">
                    @if ($brandSubtitle !== '')
                        <span class="hidden sm:inline-block text-[11px] text-slate-500 mr-2">{{ $brandSubtitle }}</span>
                    @endif
                    <a href="{{ route('home') }}" class="px-2.5 py-0.5 rounded bg-slate-800 text-white text-[11px] font-medium hover:bg-slate-900 transition">
                        Katalog
                    </a>
                    <a href="{{ route('kiosk.visits.index') }}" class="px-2.5 py-0.5 rounded brand-bg text-white text-[11px] font-medium transition">
                        Kunjungan
                    </a>
                    <a href="{{ route('offline') }}" class="px-2.5 py-0.5 rounded bg-slate-700 text-white text-[11px] font-medium hover:bg-slate-800 transition">
                        Offline
                    </a>
                </div>
            </div>
        </div>

        {{-- Scenic Atmospheric Hero Banner with Overlay Search & Featured Book --}}
        <section class="relative overflow-hidden bg-gradient-to-b from-[#7ca1b8] via-[#415f72] to-[#0f172a] text-white">
            {{-- Crisp Atmospheric Mountain Landscape SVG Backdrop --}}
            <div class="pointer-events-none absolute inset-0 select-none" aria-hidden="true">
                <svg class="w-full h-full object-cover" viewBox="0 0 1440 440" preserveAspectRatio="xMidYMid slice">
                    <defs>
                        <linearGradient id="skyGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#c3d9e6" />
                            <stop offset="55%" stop-color="#8eb0c4" />
                            <stop offset="100%" stop-color="#2c4454" />
                        </linearGradient>
                        <linearGradient id="darkFade" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#0b1520" stop-opacity="0.15" />
                            <stop offset="55%" stop-color="#0b1520" stop-opacity="0.35" />
                            <stop offset="100%" stop-color="#080e16" stop-opacity="0.92" />
                        </linearGradient>
                    </defs>
                    <rect width="1440" height="440" fill="url(#skyGrad)" />
                    {{-- Distant Mountain Ridge --}}
                    <polygon points="0,320 180,190 340,255 560,120 790,235 980,95 1190,210 1440,145 1440,440 0,440" fill="#466071" fill-opacity="0.65" />
                    {{-- Snow / Highlight Facets --}}
                    <polygon points="560,120 620,165 535,195 490,168" fill="#e6f0f6" fill-opacity="0.65" />
                    <polygon points="980,95 1045,152 960,185 910,145" fill="#eef5fa" fill-opacity="0.72" />
                    {{-- Foreground Forest Ridge --}}
                    <polygon points="0,350 140,245 290,310 470,220 680,315 860,210 1070,295 1290,215 1440,275 1440,440 0,440" fill="#172731" />
                    {{-- Dark Bottom Readability Overlay --}}
                    <rect width="1440" height="440" fill="url(#darkFade)" />
                </svg>
            </div>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-8 sm:pb-10 space-y-8 sm:space-y-12">
                {{-- Header Row Inside Hero --}}
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-white shrink-0">
                        <x-brand-mark size="h-9 w-9" />
                        <div>
                            <div class="font-extrabold text-lg sm:text-xl tracking-wide uppercase leading-none">
                                {{ $brandName }}
                            </div>
                            @if ($brandSubtitle !== '')
                                <div class="text-[11px] text-white/80 mt-0.5">{{ $brandSubtitle }}</div>
                            @endif
                        </div>
                    </a>

                    {{-- Unified Pill Search Bar + Category Filter --}}
                    <form
                        method="GET"
                        action="{{ route('home') }}#koleksi"
                        class="flex-1 max-w-2xl bg-white rounded-full shadow-lg flex items-center overflow-hidden px-3 py-1"
                    >
                        <svg class="h-4 w-4 text-slate-400 shrink-0 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.6-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input
                            id="catalog-search"
                            type="text"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari judul buku, pengarang, atau ISBN..."
                            class="flex-1 min-w-0 border-0 bg-transparent px-3 py-1.5 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:ring-0"
                        />
                        <div class="h-5 w-px bg-slate-200 hidden sm:block"></div>
                        <select
                            name="category_id"
                            onchange="this.form.submit()"
                            class="hidden sm:block border-0 bg-transparent text-xs font-medium text-slate-600 pr-7 py-1.5 focus:ring-0 cursor-pointer"
                        >
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected($selectedCategoryId === $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        <button
                            type="submit"
                            class="ml-1 px-3.5 py-1.5 rounded-full brand-bg text-white text-xs font-semibold shrink-0 cursor-pointer transition"
                        >
                            Cari
                        </button>
                    </form>

                    {{-- Right CTA Pill --}}
                    <div class="flex items-center justify-end gap-2 shrink-0">
                        @auth
                            <a
                                href="{{ route('dashboard') }}"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-slate-900/90 hover:bg-slate-950 text-white text-xs font-semibold shadow transition"
                            >
                                <span>{{ Auth::user()->isStaff() ? 'Dashboard' : 'Portal Saya' }}</span>
                                <span class="px-1.5 py-0.5 rounded-full bg-white/20 text-[10px]">{{ number_format($totalAvailableCopies) }}</span>
                            </a>
                        @else
                            <a
                                href="{{ route('login') }}"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-slate-900/90 hover:bg-slate-950 text-white text-xs font-semibold shadow transition"
                            >
                                <span>Koleksi Tersedia</span>
                                <span class="px-1.5 py-0.5 rounded-full bg-white/20 text-[10px]">{{ number_format($totalAvailableCopies) }}</span>
                            </a>
                        @endauth
                    </div>
                </div>

                {{-- Hero Bottom Featured Book + 4 Mini Thumbnails --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-end pt-4">
                    <div class="lg:col-span-7 space-y-2.5">
                        <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-sky-200">
                            <span>{{ $heroBook?->category?->name ?? 'Koleksi Pilihan' }}</span>
                            <span>&bull;</span>
                            <span>{{ number_format($totalBooks) }} Judul &bull; {{ number_format($totalCopies) }} Eksemplar</span>
                        </div>

                        <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-white leading-tight">
                            {{ $heroBook?->title ?? "Selamat Datang di {$brandName}" }}
                        </h1>

                        <p class="text-sm italic text-white/85">
                            oleh {{ $heroBook?->author ?: ($brandSubtitle ?: $brandName) }}
                        </p>

                        <p class="text-xs sm:text-sm text-white/80 max-w-xl leading-relaxed line-clamp-2">
                            {{ $heroBook?->description ?: 'Jelajahi koleksi buku fiksi, sains, referensi pelajaran, dan bacaan populer secara real-time beserta status ketersediaan di rak.' }}
                        </p>

                        @if ($heroBook !== null)
                            <div class="pt-1">
                                <button
                                    type="button"
                                    @click='selectedBook = @json($buildPayload($heroBook))'
                                    class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-white/15 hover:bg-white/25 backdrop-blur-sm border border-white/25 text-xs font-semibold text-white transition cursor-pointer"
                                >
                                    <span>Lihat Detail Buku</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- 4 Mini Book Covers on Bottom-Right --}}
                    @if ($featuredBooks->isNotEmpty())
                        <div class="lg:col-span-5 flex items-end justify-start lg:justify-end gap-2.5 sm:gap-3">
                            @foreach ($featuredBooks as $index => $fBook)
                                @php $fTheme = $coverThemes[$index % count($coverThemes)]; @endphp
                                <button
                                    type="button"
                                    @click='selectedBook = @json($buildPayload($fBook))'
                                    class="group text-left w-16 sm:w-20 aspect-[2/3] rounded shadow-xl overflow-hidden border border-white/25 hover:-translate-y-1 transition shrink-0 cursor-pointer relative"
                                    title="{{ $fBook->title }}"
                                >
                                    @if ($fBook->coverDisplayUrl())
                                        <img
                                            src="{{ $fBook->coverDisplayUrl() }}"
                                            alt="{{ $fBook->title }}"
                                            class="w-full h-full object-cover"
                                        />
                                    @else
                                        <div class="w-full h-full {{ $fTheme['wrap'] }} p-1.5 flex flex-col justify-between relative">
                                            <div class="absolute inset-y-0 left-0 w-1 {{ $fTheme['spine'] }}"></div>
                                            <div class="pl-1 text-[7px] uppercase tracking-wider opacity-75 truncate">
                                                {{ $fBook->category?->name ?? 'Buku' }}
                                            </div>
                                            <div class="pl-1 font-bold text-[9px] leading-tight line-clamp-3">
                                                {{ $fBook->title }}
                                            </div>
                                            <div class="pl-1 text-[7px] opacity-80 truncate">
                                                {{ $fBook->author ?: $brandName }}
                                            </div>
                                        </div>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Horizontal Category Tab Strip --}}
        <div class="bg-white border-b border-slate-200 sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-6 overflow-x-auto text-xs sm:text-sm whitespace-nowrap">
                <a
                    href="{{ route('home') }}#koleksi"
                    class="py-3 border-b-2 transition {{ ! $isFiltered && ! $isNewSort ? 'border-sky-600 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-900' }}"
                >
                    Semua Koleksi
                </a>

                <a
                    href="{{ route('home', array_filter(['sort' => 'terbaru', 'category_id' => $selectedCategoryId > 0 ? $selectedCategoryId : null, 'q' => $search !== '' ? $search : null])) }}#koleksi"
                    class="py-3 border-b-2 transition inline-flex items-center gap-1.5 {{ $isNewSort ? 'border-sky-600 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-900' }}"
                >
                    <span>Buku Baru</span>
                    <span class="px-1.5 py-0.5 rounded-full bg-sky-100 text-sky-700 text-[10px] font-bold">Baru</span>
                </a>

                <span class="h-4 w-px bg-slate-200 shrink-0"></span>

                @foreach ($categories as $category)
                    <a
                        href="{{ route('home', array_filter(['category_id' => $category->id, 'q' => $search !== '' ? $search : null, 'sort' => $isNewSort ? 'terbaru' : null])) }}#koleksi"
                        class="py-3 border-b-2 transition inline-flex items-center gap-1.5 {{ $selectedCategoryId === $category->id ? 'border-sky-600 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-900' }}"
                    >
                        <span>{{ $category->name }}</span>
                        <span class="text-[11px] text-slate-400">({{ $category->books_count }})</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Book Collection Grid (5 Columns on Desktop) or OPAC Search Results --}}
        <main id="koleksi" class="flex-1 bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
                @if ($search !== '')
                    <x-catalog-search-results
                        :books="$books"
                        :search="$search"
                        :search-duration="$searchDuration ?? 0.0"
                        :home-url="route('home') . '#koleksi'"
                        search-route-name="home"
                        :brand-name="$brandName"
                        :cover-themes="$coverThemes"
                        :enable-quick-view="true"
                        :build-payload="$buildPayload"
                    />
                @else
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            <h2 class="text-base font-bold text-slate-900">
                                @if ($selectedCategoryId > 0)
                                    Kategori: {{ $categories->firstWhere('id', $selectedCategoryId)?->name ?? 'Koleksi' }}
                                @elseif ($isNewSort)
                                    Buku Baru (New Arrivals)
                                @else
                                    Koleksi Buku Perpustakaan
                                @endif
                            </h2>
                            <span class="text-xs text-slate-400">({{ $books->total() }} judul)</span>
                        </div>

                        @if ($isFiltered || $isNewSort)
                            <a href="{{ route('home') }}#koleksi" class="text-xs font-medium text-sky-600 hover:text-sky-800">
                                &larr; Tampilkan semua buku
                            </a>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-5 sm:gap-6">
                        @forelse ($books as $index => $book)
                            @php $theme = $coverThemes[$index % count($coverThemes)]; @endphp
                            <article
                                @click='selectedBook = @json($buildPayload($book))'
                                class="group cursor-pointer flex flex-col"
                            >
                                {{-- Book Cover Frame --}}
                                <div class="relative aspect-[2/3] w-full rounded-sm overflow-hidden shadow-md bg-slate-100 border border-slate-200/80 group-hover:-translate-y-1 group-hover:shadow-lg transition">
                                    @if ($book->category?->is_reference)
                                        <span class="absolute top-2 left-2 z-10 px-2 py-0.5 rounded bg-amber-500 text-white text-[10px] font-semibold shadow-sm">
                                            Referensi
                                        </span>
                                    @endif

                                    @if ($book->isNewArrival())
                                        <span class="absolute top-2 right-2 z-10 px-2 py-0.5 rounded bg-sky-600 text-white text-[10px] font-semibold shadow-sm">
                                            Baru
                                        </span>
                                    @endif

                                    @if ($book->coverDisplayUrl())
                                        <img
                                            src="{{ $book->coverDisplayUrl() }}"
                                            alt="{{ $book->title }}"
                                            class="w-full h-full object-cover"
                                        />
                                    @else
                                        <div class="w-full h-full {{ $theme['wrap'] }} p-4 flex flex-col justify-between relative">
                                            <div class="absolute inset-y-0 left-0 w-2 {{ $theme['spine'] }}"></div>
                                            <div class="pl-2 text-[10px] uppercase tracking-wider opacity-75 truncate">
                                                {{ $book->category?->name ?? 'Umum' }}
                                            </div>
                                            <div class="pl-2 my-auto font-bold text-sm sm:text-base leading-snug line-clamp-4">
                                                {{ $book->title }}
                                            </div>
                                            <div class="pl-2 text-[11px] opacity-80 truncate border-t border-current/20 pt-2">
                                                {{ $book->author ?: $brandName }}
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                {{-- Title & Author --}}
                                <div class="mt-2.5 space-y-0.5 flex-1">
                                    <h3 class="text-xs sm:text-sm font-semibold text-slate-900 line-clamp-1 group-hover:text-sky-700 transition">
                                        {{ $book->title }}
                                    </h3>
                                    <p class="text-[11px] text-slate-500 truncate">
                                        {{ $book->author ?: 'Pengarang tidak tercatat' }}
                                    </p>
                                </div>

                                {{-- Bottom Format/Stock Row --}}
                                <div class="mt-1.5 pt-1.5 border-t border-slate-100 flex items-center justify-between gap-2 text-[11px]">
                                    <span class="inline-flex items-center gap-1 text-slate-400 truncate">
                                        <svg class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                        </svg>
                                        <span>{{ $book->copies_count }} eks</span>
                                    </span>

                                    @if ($book->available_copies_count > 0)
                                        <span class="font-bold text-sky-600 shrink-0">{{ $book->available_copies_count }} tersedia</span>
                                    @else
                                        <span class="font-bold text-rose-600 shrink-0">Dipinjam</span>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="col-span-full rounded-xl border border-slate-200 bg-slate-50 p-10 text-center space-y-3">
                                <p class="text-sm font-medium text-slate-600">
                                    Belum ada buku yang cocok dengan pencarian Anda.
                                </p>
                                @if ($isFiltered)
                                    <a href="{{ route('home') }}#koleksi" class="inline-flex items-center px-4 py-2 rounded-full brand-bg text-white text-xs font-medium">
                                        Tampilkan Semua Koleksi
                                    </a>
                                @endif
                            </div>
                        @endforelse
                    </div>
                @endif

                @if ($books->hasPages())
                    <div class="pt-4">
                        {{ $books->links() }}
                    </div>
                @endif
            </div>
        </main>

        {{-- Clean Footer --}}
        <footer class="border-t border-slate-200 bg-slate-50 text-xs text-slate-500">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <x-brand-mark size="h-6 w-6" />
                    <span class="font-semibold text-slate-800">{{ $brandName }}</span>
                    @if ($brandSubtitle !== '')
                        <span>&bull; {{ $brandSubtitle }}</span>
                    @endif
                </div>
                <div class="text-center sm:text-right">
                    @if (! empty($branding['address']) || ! empty($branding['phone']))
                        <span>{{ collect([$branding['address'] ?? null, $branding['phone'] ?? null])->filter()->implode(' • ') }} &bull; </span>
                    @endif
                    <span>&copy; {{ date('Y') }} {{ $brandName }}</span>
                </div>
            </div>
        </footer>

        {{-- Quick-View Book Detail Modal --}}
        <div
            x-show="selectedBook !== null"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
            @click.self="selectedBook = null"
        >
            <div
                x-show="selectedBook !== null"
                x-transition
                class="bg-white rounded-2xl border border-slate-200 max-w-lg w-full p-6 shadow-2xl space-y-5"
            >
                <div class="flex items-start gap-4">
                    <template x-if="selectedBook?.cover_url">
                        <img :src="selectedBook.cover_url" :alt="selectedBook.title" class="h-28 w-20 rounded object-cover border border-slate-200 shrink-0 shadow-sm" />
                    </template>
                    <div class="flex-1 min-w-0">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold brand-soft-badge" x-text="selectedBook?.category"></span>
                        <h3 class="text-xl font-bold text-slate-900 mt-1.5" x-text="selectedBook?.title"></h3>
                        <p class="text-sm text-slate-600" x-text="selectedBook?.author"></p>
                    </div>
                    <button
                        type="button"
                        @click="selectedBook = null"
                        class="h-8 w-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 inline-flex items-center justify-center shrink-0 cursor-pointer"
                        aria-label="Tutup"
                    >
                        &times;
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs bg-slate-50 rounded-xl p-4 border border-slate-200">
                    <div>
                        <div class="text-slate-400">Ketersediaan</div>
                        <div class="font-semibold text-slate-900 mt-0.5">
                            <span x-text="selectedBook?.available_copies_count"></span> dari <span x-text="selectedBook?.copies_count"></span> eksemplar tersedia
                        </div>
                    </div>
                    <div>
                        <div class="text-slate-400">No. Panggil</div>
                        <div class="font-semibold text-slate-900 mt-0.5" x-text="selectedBook?.call_number || '-'"></div>
                    </div>
                    <div>
                        <div class="text-slate-400">Penerbit / Tahun</div>
                        <div class="font-semibold text-slate-900 mt-0.5">
                            <span x-text="selectedBook?.publisher || '-'"></span>
                            <span x-show="selectedBook?.year" x-text="' (' + selectedBook?.year + ')'"></span>
                        </div>
                    </div>
                    <div>
                        <div class="text-slate-400">ISBN</div>
                        <div class="font-semibold text-slate-900 mt-0.5" x-text="selectedBook?.isbn || '-'"></div>
                    </div>
                </div>

                <p x-show="selectedBook?.description" class="text-xs text-slate-600 leading-relaxed" x-text="selectedBook?.description"></p>

                <div class="flex items-center justify-end gap-2.5">
                    <button
                        type="button"
                        @click="selectedBook = null"
                        class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-100 cursor-pointer"
                    >
                        Tutup
                    </button>
                    @auth
                        <a
                            href="{{ Auth::user()->isAnggota() ? route('portal.catalog') : route('admin.books.index') }}"
                            class="px-4 py-2 rounded-lg brand-bg text-white text-xs font-semibold transition"
                        >
                            {{ Auth::user()->isAnggota() ? 'Buka di Portal Anggota' : 'Kelola di Admin' }}
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="px-4 py-2 rounded-lg brand-bg text-white text-xs font-semibold transition"
                        >
                            Masuk untuk Pinjam / Reservasi
                        </a>
                    @endauth
                </div>
            </div>
        </div>

        <x-pwa-banner />
    </body>
</html>
