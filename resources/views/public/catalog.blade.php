@php
    $brandName = $branding['name'] ?? config('app.name', 'Alpenliby');
    $brandSubtitle = $branding['subtitle'] ?? '';
    $heroBook = $featuredBooks->first();
    $isNewSort = ($sort ?? 'judul') === 'terbaru';
    $isFiltered = $search !== ''
        || $selectedCategoryId > 0
        || ($selectedShelfId ?? 0) > 0
        || ($selectedYear ?? 0) > 0
        || ($availability ?? 'semua') !== 'semua';

    $currentQuery = array_filter([
        'q' => $search !== '' ? $search : null,
        'search_by' => ($searchBy ?? 'semua') !== 'semua' ? $searchBy : null,
        'category_id' => $selectedCategoryId > 0 ? $selectedCategoryId : null,
        'shelf_id' => ($selectedShelfId ?? 0) > 0 ? $selectedShelfId : null,
        'year' => ($selectedYear ?? 0) > 0 ? $selectedYear : null,
        'availability' => ($availability ?? 'semua') !== 'semua' ? $availability : null,
        'sort' => ($sort ?? 'judul') !== 'judul' ? $sort : null,
        'view' => ($viewMode ?? 'grid') !== 'grid' ? $viewMode : null,
    ], fn ($value): bool => $value !== null);

    $buildFilterUrl = fn (array $overrides = []): string => route(
        'home',
        array_filter(array_merge($currentQuery, $overrides), fn ($value): bool => $value !== null && $value !== '' && $value !== 0),
    ).'#koleksi';

    $coverThemes = [
        ['wrap' => 'bg-gradient-to-br from-[#0ea5e9] to-[#0369a1] text-white', 'spine' => 'bg-[#075985]'],
        ['wrap' => 'bg-gradient-to-br from-[#f97316] to-[#c2410c] text-white', 'spine' => 'bg-[#9a3412]'],
        ['wrap' => 'bg-gradient-to-br from-[#0f172a] to-[#1e293b] text-white', 'spine' => 'bg-[#020617]'],
        ['wrap' => 'bg-gradient-to-br from-[#10b981] to-[#047857] text-white', 'spine' => 'bg-[#065f46]'],
        ['wrap' => 'bg-gradient-to-br from-[#f8fafc] to-[#e2e8f0] text-slate-900 border border-slate-200', 'spine' => 'bg-slate-300'],
    ];

    $buildPayload = function ($book): array {
        $copies = $book->relationLoaded('copies')
            ? $book->copies->map(fn ($copy): array => [
                'barcode' => $copy->barcode,
                'shelf_code' => $copy->shelf?->code,
                'shelf_name' => $copy->shelf?->name,
                'room' => $copy->shelf?->room,
                'status' => $copy->status?->value ?? (string) $copy->status,
                'status_label' => $copy->status?->label() ?? ucfirst((string) $copy->status),
                'condition_label' => $copy->condition_?->label() ?? ucfirst((string) $copy->condition_),
                'qr_url' => $copy->qr_token ? route('public.copy.show', $copy->qr_token) : null,
            ])->values()->all()
            : [];

        $shelfSummary = collect($copies)
            ->map(fn (array $c): ?string => $c['shelf_name'] ? ($c['shelf_code'] ? "{$c['shelf_code']} — {$c['shelf_name']}" : $c['shelf_name']) : null)
            ->filter()
            ->unique()
            ->values()
            ->implode(', ');

        return [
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
            'shelf_summary' => $shelfSummary !== '' ? $shelfSummary : 'Belum ditentukan',
            'copies' => $copies,
        ];
    };

    $todayIsOpen = isset($todayHours) && $todayHours !== null && ! $todayHours->is_closed;
    $todayHoursText = $todayIsOpen
        ? substr((string) $todayHours->open_time, 0, 5).' – '.substr((string) $todayHours->close_time, 0, 5)
        : 'Tutup Hari Ini';

    $searchByLabels = [
        'semua' => 'Semua Field',
        'title' => 'Judul',
        'author' => 'Pengarang',
        'isbn' => 'ISBN',
        'call_number' => 'No. Panggil',
        'publisher' => 'Penerbit',
    ];

    $selectedCategoryName = $selectedCategoryId > 0
        ? $categories->firstWhere('id', $selectedCategoryId)?->name
        : null;

    $selectedShelfObj = ($selectedShelfId ?? 0) > 0
        ? $shelves->firstWhere('id', $selectedShelfId)
        : null;

    $activeFilterCount = collect([
        $selectedCategoryId > 0,
        ($selectedShelfId ?? 0) > 0,
        ($selectedYear ?? 0) > 0,
        ($availability ?? 'semua') !== 'semua',
    ])->filter()->count();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>OPAC Katalog Perpustakaan — {{ $brandName }}</title>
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
        class="bg-slate-50 text-slate-900 antialiased min-h-screen flex flex-col"
        x-data="{
            selectedBook: null,
            drawerOpen: false,
            mobileFilterOpen: false,
            citationCopied: false,
            tampungItems: (() => {
                try {
                    const raw = localStorage.getItem('alpenliby_tampung_items');
                    const parsed = raw ? JSON.parse(raw) : [];
                    return Array.isArray(parsed) ? parsed : [];
                } catch {
                    return [];
                }
            })(),
            syncTampungStorage() {
                try {
                    localStorage.setItem('alpenliby_tampung_items', JSON.stringify(this.tampungItems));
                    localStorage.setItem('alpenliby_tampung_ids', JSON.stringify(this.tampungItems.map((i) => Number(i.id))));
                } catch {}
                window.dispatchEvent(new CustomEvent('tampung-updated', { detail: { items: this.tampungItems } }));
            },
            isInTampung(id) {
                return this.tampungItems.some((item) => Number(item.id) === Number(id));
            },
            toggleTampung(book) {
                if (!book || !book.id) return;
                if (this.isInTampung(book.id)) {
                    this.tampungItems = this.tampungItems.filter((item) => item.id !== book.id);
                } else {
                    this.tampungItems = [
                        {
                            id: book.id,
                            title: book.title,
                            author: book.author,
                            call_number: book.call_number || '-',
                            shelf_summary: book.shelf_summary || '-',
                            publisher: book.publisher || '',
                            year: book.year || '',
                            available_copies_count: book.available_copies_count ?? 0,
                            copies_count: book.copies_count ?? 0,
                        },
                        ...this.tampungItems,
                    ];
                }
                this.syncTampungStorage();
            },
            removeTampung(id) {
                this.tampungItems = this.tampungItems.filter((item) => item.id !== id);
                this.syncTampungStorage();
            },
            clearTampung() {
                this.tampungItems = [];
                this.syncTampungStorage();
            },
            formatApaCitation(book) {
                if (!book) return '';
                const author = book.author && book.author !== 'Pengarang tidak tercatat' ? book.author : 'Anonim';
                const year = book.year ? `(${book.year}).` : '(t.t.).';
                const publisher = book.publisher ? ` ${book.publisher}.` : '';
                return `${author}. ${year} ${book.title}.${publisher}`;
            },
            copyCitation(book) {
                const text = this.formatApaCitation(book);
                if (!text) return;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(() => {
                        this.citationCopied = true;
                        setTimeout(() => { this.citationCopied = false; }, 2200);
                    }).catch(() => {});
                }
            }
        }"
        @keydown.escape.window="selectedBook = null; drawerOpen = false; mobileFilterOpen = false"
        @tampung-updated.window="if ($event.detail && Array.isArray($event.detail.items)) { tampungItems = $event.detail.items; }"
    >
        {{-- Top Utility & Operational Status Strip --}}
        <div class="bg-white border-b border-slate-200 text-xs text-slate-600">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-10 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-slate-800 font-semibold shrink-0">
                        <svg class="h-3.5 w-3.5 brand-text" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        <span>OPAC Katalog Publik</span>
                    </span>

                    @if (isset($libraryHours) && $libraryHours->isNotEmpty())
                        <span class="hidden md:inline-block h-3.5 w-px bg-slate-200"></span>
                        <span class="hidden md:inline-flex items-center gap-1.5 text-[11px] text-slate-500 truncate">
                            <span class="h-2 w-2 rounded-full {{ $todayIsOpen ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            <span class="font-medium {{ $todayIsOpen ? 'text-emerald-700' : 'text-slate-600' }}">
                                {{ $todayIsOpen ? 'Layanan Buka' : 'Layanan Tutup' }}
                            </span>
                            @if ($todayIsOpen)
                                <span>&bull; {{ $todayHoursText }}</span>
                            @endif
                        </span>
                    @endif
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                    @if ($brandSubtitle !== '')
                        <span class="hidden lg:inline-block text-[11px] text-slate-500 mr-2">{{ $brandSubtitle }}</span>
                    @endif

                    <button
                        type="button"
                        @click="drawerOpen = true"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 text-[11px] font-semibold transition cursor-pointer"
                    >
                        <svg class="h-3.5 w-3.5 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                        </svg>
                        <span>Tampung</span>
                        <span
                            x-show="tampungItems.length > 0"
                            x-cloak
                            x-text="tampungItems.length"
                            class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold"
                        ></span>
                    </button>

                    <a href="{{ route('home') }}" class="px-2.5 py-1 rounded bg-slate-800 text-white text-[11px] font-medium hover:bg-slate-900 transition">
                        Katalog
                    </a>
                    <a href="{{ route('kiosk.visits.index') }}" class="px-2.5 py-1 rounded brand-bg text-white text-[11px] font-medium transition">
                        Kunjungan
                    </a>
                    <a href="{{ route('offline') }}" class="hidden sm:inline-block px-2.5 py-1 rounded bg-slate-700 text-white text-[11px] font-medium hover:bg-slate-800 transition">
                        Offline
                    </a>
                </div>
            </div>
        </div>

        {{-- Library Photo Hero Banner with Professional OPAC Search & Featured Book --}}
        <section class="relative overflow-hidden bg-slate-900 text-white">
            <div class="pointer-events-none absolute inset-0 select-none" aria-hidden="true">
                <img
                    src="{{ asset('images/catalog-banner.jpg') }}"
                    alt="Suasana {{ $brandName }}"
                    class="w-full h-full object-cover object-center"
                />
                <div class="absolute inset-0 bg-gradient-to-b from-slate-950/55 via-slate-950/60 to-slate-950/90"></div>
            </div>

            <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-5 pb-9 sm:pb-11 space-y-7 sm:space-y-9">
                {{-- Header Row Inside Hero --}}
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <a href="{{ route('home') }}" class="flex items-center gap-3 text-white shrink-0">
                        <x-brand-mark size="h-10 w-10" />
                        <div>
                            <div class="font-extrabold text-lg sm:text-xl tracking-wide uppercase leading-none">
                                {{ $brandName }}
                            </div>
                            @if ($brandSubtitle !== '')
                                <div class="text-[11px] text-white/80 mt-0.5">{{ $brandSubtitle }}</div>
                            @endif
                        </div>
                    </a>

                    {{-- Multi-Field Professional OPAC Search Bar --}}
                    <div class="flex-1 max-w-3xl space-y-2">
                        <form
                            method="GET"
                            action="{{ route('home') }}#koleksi"
                            class="bg-white rounded-xl sm:rounded-full shadow-xl flex flex-wrap sm:flex-nowrap items-center overflow-hidden p-1.5 gap-1"
                        >
                            <select
                                name="search_by"
                                aria-label="Cari berdasarkan"
                                class="border-0 bg-slate-100 rounded-lg sm:rounded-full text-xs font-semibold text-slate-700 pl-3 pr-7 py-2 focus:ring-0 cursor-pointer shrink-0"
                            >
                                @foreach ($searchByLabels as $key => $label)
                                    <option value="{{ $key }}" @selected(($searchBy ?? 'semua') === $key)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>

                            <div class="flex-1 flex items-center min-w-[180px] pl-1">
                                <svg class="h-4 w-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m1.6-5.15a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                <input
                                    id="catalog-search"
                                    type="text"
                                    name="q"
                                    value="{{ $search }}"
                                    placeholder="Cari judul buku, pengarang, ISBN, no. panggil, atau penerbit..."
                                    class="w-full border-0 bg-transparent px-2.5 py-1.5 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:ring-0"
                                />
                            </div>

                            <div class="h-5 w-px bg-slate-200 hidden md:block"></div>

                            <select
                                name="category_id"
                                aria-label="Filter kategori"
                                class="hidden md:block border-0 bg-transparent text-xs font-medium text-slate-600 pr-7 py-1.5 focus:ring-0 cursor-pointer max-w-[165px]"
                            >
                                <option value="">Semua Kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected($selectedCategoryId === $category->id)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>

                            @if (($selectedShelfId ?? 0) > 0)
                                <input type="hidden" name="shelf_id" value="{{ $selectedShelfId }}">
                            @endif
                            @if (($selectedYear ?? 0) > 0)
                                <input type="hidden" name="year" value="{{ $selectedYear }}">
                            @endif
                            @if (($availability ?? 'semua') !== 'semua')
                                <input type="hidden" name="availability" value="{{ $availability }}">
                            @endif
                            @if (($viewMode ?? 'grid') !== 'grid')
                                <input type="hidden" name="view" value="{{ $viewMode }}">
                            @endif

                            <button
                                type="submit"
                                class="px-4 py-2 rounded-lg sm:rounded-full brand-bg text-white text-xs font-semibold shrink-0 cursor-pointer transition shadow-sm"
                            >
                                Cari Koleksi
                            </button>
                        </form>

                        {{-- Quick OPAC Discovery Chips --}}
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-white/85 px-1">
                            <span class="text-white/65">Akses cepat:</span>
                            <a href="{{ $buildFilterUrl(['availability' => 'tersedia']) }}" class="px-2.5 py-0.5 rounded-full bg-white/15 hover:bg-white/25 transition">
                                Tersedia di Rak
                            </a>
                            <a href="{{ $buildFilterUrl(['sort' => 'terbaru']) }}" class="px-2.5 py-0.5 rounded-full bg-white/15 hover:bg-white/25 transition">
                                Koleksi Terbaru
                            </a>
                            <a href="{{ $buildFilterUrl(['availability' => 'referensi']) }}" class="px-2.5 py-0.5 rounded-full bg-white/15 hover:bg-white/25 transition">
                                Buku Referensi
                            </a>
                            <a href="{{ $buildFilterUrl(['view' => 'list']) }}" class="px-2.5 py-0.5 rounded-full bg-white/15 hover:bg-white/25 transition">
                                Mode Bibliografi
                            </a>
                        </div>
                    </div>

                    {{-- Right CTA Pill --}}
                    <div class="hidden xl:flex items-center justify-end gap-2 shrink-0">
                        <a
                            href="#koleksi"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-slate-900/90 hover:bg-slate-950 text-white text-xs font-semibold shadow transition"
                        >
                            <span>Koleksi Tersedia</span>
                            <span class="px-1.5 py-0.5 rounded-full bg-emerald-400/20 text-emerald-200 text-[10px] font-bold">{{ number_format($totalAvailableCopies) }}</span>
                        </a>
                    </div>
                </div>

                {{-- Hero Bottom Welcome Greeting + Auto-Rotating Featured Book Covers --}}
                @php
                    $featuredSlides = $featuredBooks
                        ->values()
                        ->map(fn ($fBook, $idx): array => [
                            'payload' => $buildPayload($fBook),
                            'theme' => $coverThemes[$idx % count($coverThemes)],
                        ])
                        ->chunk(4)
                        ->map(fn ($chunk): array => $chunk->values()->all())
                        ->values()
                        ->all();
                @endphp
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-end pt-2">
                    {{-- Left Welcome Greeting --}}
                    <div class="lg:col-span-7 space-y-2.5">
                        <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-sky-200">
                            <span>Katalog Perpustakaan Digital</span>
                            <span>&bull;</span>
                            <span>{{ number_format($totalBooks) }} Judul &bull; {{ number_format($totalCopies) }} Eksemplar</span>
                        </div>

                        <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-white leading-tight">
                            Selamat Datang di {{ $brandName }}
                        </h1>

                        <p class="text-sm font-medium text-sky-100/95">
                            {{ $brandSubtitle !== '' ? $brandSubtitle : 'Perpustakaan Sekolah' }} &mdash; Ruang Literasi &amp; Sumber Pengetahuan
                        </p>

                        <p class="text-xs sm:text-sm text-white/85 max-w-xl leading-relaxed">
                            Telusuri koleksi buku, cek status ketersediaan eksemplar secara real-time, dan temukan nomor panggil serta lokasi rak di perpustakaan kami dengan mudah.
                        </p>

                        <div class="pt-1 flex flex-wrap items-center gap-2.5">
                            <a
                                href="#koleksi"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white text-slate-900 hover:bg-slate-100 text-xs font-semibold transition shadow"
                            >
                                <span>Jelajahi Koleksi</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                            <a
                                href="{{ route('kiosk.visits.index') }}"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white/15 hover:bg-white/25 backdrop-blur-sm border border-white/25 text-xs font-semibold text-white transition"
                            >
                                <span>Isi Buku Kunjungan</span>
                            </a>
                        </div>
                    </div>

                    {{-- Right Auto-Rotating 4 Book Covers Carousel --}}
                    @if (! empty($featuredSlides))
                        <div
                            class="lg:col-span-5 flex flex-col items-start lg:items-end gap-2.5"
                            x-data="{
                                slides: @js($featuredSlides),
                                currentSlide: 0,
                                paused: false,
                                timer: null,
                                init() {
                                    if (this.slides.length > 1) {
                                        this.timer = setInterval(() => {
                                            if (!this.paused) {
                                                this.next();
                                            }
                                        }, 4000);
                                    }
                                },
                                next() {
                                    this.currentSlide = (this.currentSlide + 1) % this.slides.length;
                                },
                                prev() {
                                    this.currentSlide = (this.currentSlide - 1 + this.slides.length) % this.slides.length;
                                }
                            }"
                            @mouseenter="paused = true"
                            @mouseleave="paused = false"
                        >
                            <div class="flex items-end justify-start lg:justify-end gap-2.5 sm:gap-3 min-h-[118px] sm:min-h-[132px]">
                                <template x-for="item in slides[currentSlide]" :key="item.payload.id">
                                    <button
                                        type="button"
                                        @click="selectedBook = item.payload"
                                        class="group text-left w-16 sm:w-20 aspect-[2/3] rounded shadow-xl overflow-hidden border border-white/30 hover:-translate-y-1.5 transition duration-200 shrink-0 cursor-pointer relative bg-slate-800"
                                        :title="item.payload.title + ' — ' + item.payload.author"
                                    >
                                        <template x-if="item.payload.cover_url">
                                            <img
                                                :src="item.payload.cover_url"
                                                :alt="item.payload.title"
                                                class="w-full h-full object-cover"
                                            />
                                        </template>
                                        <template x-if="!item.payload.cover_url">
                                            <div class="w-full h-full p-1.5 flex flex-col justify-between relative" :class="item.theme.wrap">
                                                <div class="absolute inset-y-0 left-0 w-1" :class="item.theme.spine"></div>
                                                <div class="pl-1 text-[7px] uppercase tracking-wider opacity-75 truncate" x-text="item.payload.category"></div>
                                                <div class="pl-1 font-bold text-[9px] leading-tight line-clamp-3" x-text="item.payload.title"></div>
                                                <div class="pl-1 text-[7px] opacity-80 truncate" x-text="item.payload.author"></div>
                                            </div>
                                        </template>
                                    </button>
                                </template>
                            </div>

                            {{-- Carousel Controls & Indicator Dots --}}
                            <div x-show="slides.length > 1" x-cloak class="flex items-center gap-2 text-[11px] text-white/80">
                                <button
                                    type="button"
                                    @click="prev()"
                                    class="h-6 w-6 rounded-full bg-white/15 hover:bg-white/30 inline-flex items-center justify-center transition cursor-pointer"
                                    aria-label="Koleksi sebelumnya"
                                >
                                    &lsaquo;
                                </button>
                                <div class="flex items-center gap-1.5">
                                    <template x-for="(_, idx) in slides" :key="'dot-' + idx">
                                        <button
                                            type="button"
                                            @click="currentSlide = idx"
                                            class="h-1.5 rounded-full transition-all cursor-pointer"
                                            :class="currentSlide === idx ? 'w-5 bg-white' : 'w-1.5 bg-white/40 hover:bg-white/70'"
                                            :aria-label="'Slide ' + (idx + 1)"
                                        ></button>
                                    </template>
                                </div>
                                <button
                                    type="button"
                                    @click="next()"
                                    class="h-6 w-6 rounded-full bg-white/15 hover:bg-white/30 inline-flex items-center justify-center transition cursor-pointer"
                                    aria-label="Koleksi berikutnya"
                                >
                                    &rsaquo;
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Library Collection KPI Summary Strip --}}
        <section class="bg-white border-b border-slate-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 px-3.5 py-2.5">
                        <div class="h-9 w-9 rounded-lg brand-soft-badge flex items-center justify-center shrink-0">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-base sm:text-lg font-extrabold text-slate-900 leading-tight">{{ number_format($totalBooks) }}</div>
                            <div class="text-[11px] text-slate-500 truncate">Total Judul Buku</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 px-3.5 py-2.5">
                        <div class="h-9 w-9 rounded-lg bg-sky-50 text-sky-700 flex items-center justify-center shrink-0">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-base sm:text-lg font-extrabold text-slate-900 leading-tight">{{ number_format($totalCopies) }}</div>
                            <div class="text-[11px] text-slate-500 truncate">Total Eksemplar Fisik</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 px-3.5 py-2.5">
                        <div class="h-9 w-9 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-base sm:text-lg font-extrabold text-emerald-700 leading-tight">{{ number_format($totalAvailableCopies) }}</div>
                            <div class="text-[11px] text-slate-500 truncate">Tersedia di Rak</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 px-3.5 py-2.5">
                        <div class="h-9 w-9 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-base sm:text-lg font-extrabold text-slate-900 leading-tight">{{ number_format($categories->count()) }} / {{ number_format($totalShelves ?? 0) }}</div>
                            <div class="text-[11px] text-slate-500 truncate">Kategori &amp; Rak Aktif</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Horizontal Category Tab Strip --}}
        <div class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-6 overflow-x-auto text-xs sm:text-sm whitespace-nowrap">
                <a
                    href="{{ route('home') }}#koleksi"
                    class="py-3 border-b-2 transition {{ ! $isFiltered && ! $isNewSort ? 'border-sky-600 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-900' }}"
                >
                    Semua Koleksi
                </a>

                <a
                    href="{{ $buildFilterUrl(['sort' => 'terbaru']) }}"
                    class="py-3 border-b-2 transition inline-flex items-center gap-1.5 {{ $isNewSort ? 'border-sky-600 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-900' }}"
                >
                    <span>Buku Baru</span>
                    <span class="px-1.5 py-0.5 rounded-full bg-sky-100 text-sky-700 text-[10px] font-bold">Baru</span>
                </a>

                <span class="h-4 w-px bg-slate-200 shrink-0"></span>

                @foreach ($categories as $category)
                    <a
                        href="{{ $buildFilterUrl(['category_id' => $category->id]) }}"
                        class="py-3 border-b-2 transition inline-flex items-center gap-1.5 {{ $selectedCategoryId === $category->id ? 'border-sky-600 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-900' }}"
                    >
                        <span>{{ $category->name }}</span>
                        <span class="text-[11px] text-slate-400">({{ $category->books_count }})</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Main OPAC Workspace: Faceted Sidebar + Catalog Results --}}
        <main id="koleksi" class="flex-1 bg-slate-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7">
                @if ($search !== '')
                    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-6 shadow-sm space-y-6">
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

                        @if ($books->hasPages())
                            <div class="pt-2">
                                {{ $books->links() }}
                            </div>
                        @endif
                    </div>
                @else
                    <div class="flex flex-col lg:flex-row items-start gap-6">
                        {{-- Mobile Filter Trigger --}}
                        <div class="w-full lg:hidden flex items-center justify-between gap-3">
                            <button
                                type="button"
                                @click="mobileFilterOpen = !mobileFilterOpen"
                                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 shadow-sm cursor-pointer"
                            >
                                <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                </svg>
                                <span>Filter Katalog</span>
                                @if ($activeFilterCount > 0)
                                    <span class="px-1.5 py-0.5 rounded-full brand-bg text-white text-[10px]">{{ $activeFilterCount }}</span>
                                @endif
                            </button>

                            @if ($isFiltered || ($sort ?? 'judul') !== 'judul')
                                <a href="{{ route('home') }}#koleksi" class="text-xs font-semibold text-sky-600 hover:text-sky-800">
                                    Reset Filter
                                </a>
                            @endif
                        </div>

                        {{-- Left Faceted OPAC Filter Sidebar --}}
                        <aside
                            class="w-full lg:w-64 shrink-0 space-y-4"
                            :class="mobileFilterOpen ? 'block' : 'hidden lg:block'"
                        >
                            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-5">
                                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                    <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-1.5">
                                        <svg class="h-3.5 w-3.5 brand-text" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                        </svg>
                                        <span>Filter Koleksi</span>
                                    </h2>
                                    @if ($isFiltered)
                                        <a href="{{ route('home') }}#koleksi" class="text-[11px] font-semibold text-sky-600 hover:text-sky-800">
                                            Reset
                                        </a>
                                    @endif
                                </div>

                                {{-- Filter: Ketersediaan --}}
                                <div class="space-y-2">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Ketersediaan</div>
                                    <div class="space-y-1 text-xs">
                                        <a
                                            href="{{ $buildFilterUrl(['availability' => null]) }}"
                                            class="flex items-center justify-between px-2.5 py-1.5 rounded-lg transition {{ ($availability ?? 'semua') === 'semua' ? 'brand-soft-badge font-semibold' : 'text-slate-600 hover:bg-slate-50' }}"
                                        >
                                            <span>Semua Koleksi</span>
                                            <span class="text-[11px] opacity-75">{{ number_format($totalBooks) }}</span>
                                        </a>
                                        <a
                                            href="{{ $buildFilterUrl(['availability' => 'tersedia']) }}"
                                            class="flex items-center justify-between px-2.5 py-1.5 rounded-lg transition {{ ($availability ?? 'semua') === 'tersedia' ? 'bg-emerald-50 text-emerald-800 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}"
                                        >
                                            <span class="inline-flex items-center gap-1.5">
                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                <span>Tersedia di Rak</span>
                                            </span>
                                        </a>
                                        <a
                                            href="{{ $buildFilterUrl(['availability' => 'referensi']) }}"
                                            class="flex items-center justify-between px-2.5 py-1.5 rounded-lg transition {{ ($availability ?? 'semua') === 'referensi' ? 'bg-amber-50 text-amber-800 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}"
                                        >
                                            <span class="inline-flex items-center gap-1.5">
                                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                                <span>Koleksi Referensi</span>
                                            </span>
                                        </a>
                                    </div>
                                </div>

                                {{-- Filter: Lokasi Rak --}}
                                @if (isset($shelves) && $shelves->isNotEmpty())
                                    <div class="space-y-2 pt-3 border-t border-slate-100">
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Lokasi Rak</div>
                                        <div class="space-y-1 text-xs max-h-52 overflow-y-auto pr-1">
                                            <a
                                                href="{{ $buildFilterUrl(['shelf_id' => null]) }}"
                                                class="flex items-center justify-between px-2.5 py-1.5 rounded-lg transition {{ ($selectedShelfId ?? 0) === 0 ? 'brand-soft-badge font-semibold' : 'text-slate-600 hover:bg-slate-50' }}"
                                            >
                                                <span>Semua Rak</span>
                                            </a>
                                            @foreach ($shelves as $shelf)
                                                <a
                                                    href="{{ $buildFilterUrl(['shelf_id' => $shelf->id]) }}"
                                                    class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg transition {{ ($selectedShelfId ?? 0) === $shelf->id ? 'brand-soft-badge font-semibold' : 'text-slate-600 hover:bg-slate-50' }}"
                                                >
                                                    <span class="truncate" title="{{ $shelf->code ? "{$shelf->code} — {$shelf->name}" : $shelf->name }}">
                                                        @if ($shelf->code)
                                                            <span class="font-mono text-[11px] font-semibold">{{ $shelf->code }}</span>
                                                            <span class="mx-0.5 text-slate-300">&middot;</span>
                                                        @endif
                                                        <span>{{ $shelf->name }}</span>
                                                    </span>
                                                    <span class="text-[11px] text-slate-400 shrink-0">{{ $shelf->copies_count }}</span>
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {{-- Filter: Tahun Terbit --}}
                                @if (isset($availableYears) && $availableYears->isNotEmpty())
                                    <div class="space-y-2 pt-3 border-t border-slate-100">
                                        <label for="filter-year" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                            Tahun Terbit
                                        </label>
                                        <form method="GET" action="{{ route('home') }}#koleksi">
                                            @foreach ($currentQuery as $qKey => $qVal)
                                                @if ($qKey !== 'year')
                                                    <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
                                                @endif
                                            @endforeach
                                            <select
                                                id="filter-year"
                                                name="year"
                                                onchange="this.form.submit()"
                                                class="w-full rounded-lg border-slate-200 bg-slate-50 text-xs text-slate-700 py-2 focus:border-sky-500 focus:ring-sky-500 cursor-pointer"
                                            >
                                                <option value="">Semua Tahun</option>
                                                @foreach ($availableYears as $pubYear)
                                                    <option value="{{ $pubYear }}" @selected(($selectedYear ?? 0) === (int) $pubYear)>
                                                        {{ $pubYear }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </form>
                                    </div>
                                @endif
                            </div>

                            {{-- Quick Guide Box --}}
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm space-y-2 text-xs text-slate-600">
                                <div class="font-bold text-slate-800 flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>Panduan Pencarian</span>
                                </div>
                                <p class="leading-relaxed text-[11px] text-slate-500">
                                    Klik buku untuk melihat <strong>No. Panggil</strong>, <strong>Lokasi Rak</strong>, dan status tiap eksemplar. Gunakan tombol <strong>Tampung</strong> untuk menyimpan daftar buku sebelum menuju rak.
                                </p>
                            </div>
                        </aside>

                        {{-- Right Catalog Content Area --}}
                        <div class="flex-1 min-w-0 space-y-5 w-full">
                            {{-- Toolbar: Title, Count, Active Filters, Sort & View Switcher --}}
                            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="text-base font-bold text-slate-900">
                                            @if ($selectedCategoryName !== null)
                                                Kategori: {{ $selectedCategoryName }}
                                            @elseif ($isNewSort)
                                                Koleksi Buku Baru
                                            @elseif (($availability ?? 'semua') === 'tersedia')
                                                Koleksi Tersedia di Rak
                                            @elseif (($availability ?? 'semua') === 'referensi')
                                                Koleksi Buku Referensi
                                            @else
                                                Koleksi Buku Perpustakaan
                                            @endif
                                        </h2>
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-semibold">
                                            {{ number_format($books->total()) }} judul
                                        </span>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        {{-- Sort Dropdown --}}
                                        <form method="GET" action="{{ route('home') }}#koleksi" class="flex items-center gap-1.5">
                                            @foreach ($currentQuery as $qKey => $qVal)
                                                @if ($qKey !== 'sort')
                                                    <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
                                                @endif
                                            @endforeach
                                            <label for="catalog-sort" class="text-[11px] font-medium text-slate-500 hidden sm:inline">Urutkan:</label>
                                            <select
                                                id="catalog-sort"
                                                name="sort"
                                                onchange="this.form.submit()"
                                                class="rounded-lg border-slate-200 bg-slate-50 text-xs font-medium text-slate-700 py-1.5 pl-2.5 pr-7 focus:border-sky-500 focus:ring-sky-500 cursor-pointer"
                                            >
                                                <option value="judul" @selected(($sort ?? 'judul') === 'judul')>Judul (A–Z)</option>
                                                <option value="terbaru" @selected(($sort ?? 'judul') === 'terbaru')>Koleksi Terbaru</option>
                                                <option value="tahun_desc" @selected(($sort ?? 'judul') === 'tahun_desc')>Tahun Terbit Terbaru</option>
                                                <option value="tersedia" @selected(($sort ?? 'judul') === 'tersedia')>Stok Terbanyak</option>
                                            </select>
                                        </form>

                                        {{-- View Mode Toggle (Grid / List) --}}
                                        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5">
                                            <a
                                                href="{{ $buildFilterUrl(['view' => null]) }}"
                                                title="Tampilan Grid"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-medium transition {{ ($viewMode ?? 'grid') === 'grid' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                                </svg>
                                                <span class="hidden sm:inline">Grid</span>
                                            </a>
                                            <a
                                                href="{{ $buildFilterUrl(['view' => 'list']) }}"
                                                title="Tampilan Daftar Bibliografi"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-medium transition {{ ($viewMode ?? 'grid') === 'list' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}"
                                            >
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                                </svg>
                                                <span class="hidden sm:inline">Daftar</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                {{-- Active Filter Chips --}}
                                @if ($isFiltered)
                                    <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 text-[11px]">
                                        <span class="text-slate-400">Filter aktif:</span>

                                        @if ($selectedCategoryName !== null)
                                            <a href="{{ $buildFilterUrl(['category_id' => null]) }}" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 font-medium hover:bg-sky-100">
                                                <span>Kategori: {{ $selectedCategoryName }}</span>
                                                <span aria-hidden="true">&times;</span>
                                            </a>
                                        @endif

                                        @if ($selectedShelfObj !== null)
                                            <a href="{{ $buildFilterUrl(['shelf_id' => null]) }}" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 font-medium hover:bg-sky-100">
                                                <span>Rak: {{ $selectedShelfObj->code ? "{$selectedShelfObj->code} — {$selectedShelfObj->name}" : $selectedShelfObj->name }}</span>
                                                <span aria-hidden="true">&times;</span>
                                            </a>
                                        @endif

                                        @if (($selectedYear ?? 0) > 0)
                                            <a href="{{ $buildFilterUrl(['year' => null]) }}" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 font-medium hover:bg-sky-100">
                                                <span>Tahun: {{ $selectedYear }}</span>
                                                <span aria-hidden="true">&times;</span>
                                            </a>
                                        @endif

                                        @if (($availability ?? 'semua') === 'tersedia')
                                            <a href="{{ $buildFilterUrl(['availability' => null]) }}" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-medium hover:bg-emerald-100">
                                                <span>Tersedia di Rak</span>
                                                <span aria-hidden="true">&times;</span>
                                            </a>
                                        @elseif (($availability ?? 'semua') === 'referensi')
                                            <a href="{{ $buildFilterUrl(['availability' => null]) }}" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 font-medium hover:bg-amber-100">
                                                <span>Koleksi Referensi</span>
                                                <span aria-hidden="true">&times;</span>
                                            </a>
                                        @endif

                                        <a href="{{ route('home') }}#koleksi" class="ml-auto text-slate-500 hover:text-slate-900 font-medium">
                                            Hapus semua
                                        </a>
                                    </div>
                                @endif
                            </div>

                            {{-- Catalog Books: Grid View or Bibliographic List View --}}
                            @if (($viewMode ?? 'grid') === 'list')
                                <div class="space-y-3">
                                    @forelse ($books as $index => $book)
                                        @php
                                            $theme = $coverThemes[$index % count($coverThemes)];
                                            $payload = $buildPayload($book);
                                        @endphp
                                        <article class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm hover:border-sky-300 hover:shadow transition flex flex-col sm:flex-row gap-4">
                                            <div
                                                @click='selectedBook = @json($payload)'
                                                class="w-24 sm:w-28 aspect-[2/3] rounded-lg overflow-hidden shadow-sm bg-slate-100 border border-slate-200/80 shrink-0 cursor-pointer relative"
                                            >
                                                @if ($book->coverDisplayUrl())
                                                    <img src="{{ $book->coverDisplayUrl() }}" alt="{{ $book->title }}" class="w-full h-full object-cover" />
                                                @else
                                                    <div class="w-full h-full {{ $theme['wrap'] }} p-2.5 flex flex-col justify-between relative">
                                                        <div class="absolute inset-y-0 left-0 w-1.5 {{ $theme['spine'] }}"></div>
                                                        <div class="pl-1.5 text-[8px] uppercase tracking-wider opacity-75 truncate">{{ $book->category?->name ?? 'Umum' }}</div>
                                                        <div class="pl-1.5 my-auto font-bold text-[11px] leading-tight line-clamp-4">{{ $book->title }}</div>
                                                        <div class="pl-1.5 text-[9px] opacity-80 truncate border-t border-current/20 pt-1">{{ $book->author ?: $brandName }}</div>
                                                    </div>
                                                @endif
                                            </div>

                                            <div class="flex-1 min-w-0 flex flex-col justify-between gap-3">
                                                <div class="space-y-1.5">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold brand-soft-badge">
                                                            {{ $book->category?->name ?? 'Umum' }}
                                                        </span>
                                                        @if ($book->category?->is_reference)
                                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">Referensi</span>
                                                        @endif
                                                        @if ($book->isNewArrival())
                                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-sky-100 text-sky-700">Baru</span>
                                                        @endif
                                                        @if ($book->call_number)
                                                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-mono font-semibold">
                                                                No. Panggil: {{ $book->call_number }}
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <h3
                                                        @click='selectedBook = @json($payload)'
                                                        class="text-base font-bold text-slate-900 hover:text-sky-700 cursor-pointer leading-snug"
                                                    >
                                                        {{ $book->title }}
                                                    </h3>

                                                    <p class="text-xs text-slate-600">
                                                        <span class="font-medium text-slate-800">{{ $book->author ?: 'Pengarang tidak tercatat' }}</span>
                                                        @if ($book->publisher || $book->year)
                                                            <span class="mx-1 text-slate-300">&bull;</span>
                                                            <span>{{ collect([$book->publisher, $book->year])->filter()->implode(', ') }}</span>
                                                        @endif
                                                        @if ($book->isbn)
                                                            <span class="mx-1 text-slate-300">&bull;</span>
                                                            <span>ISBN {{ $book->isbn }}</span>
                                                        @endif
                                                    </p>

                                                    @if ($book->description)
                                                        <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed">
                                                            {{ $book->description }}
                                                        </p>
                                                    @endif
                                                </div>

                                                <div class="pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                                                    <div class="flex flex-wrap items-center gap-3">
                                                        @if ($book->available_copies_count > 0)
                                                            <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-700">
                                                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                                                <span>{{ $book->available_copies_count }} dari {{ $book->copies_count }} eksemplar tersedia</span>
                                                            </span>
                                                        @else
                                                            <span class="inline-flex items-center gap-1.5 font-semibold text-rose-600">
                                                                <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                                                                <span>Sedang dipinjam ({{ $book->copies_count }} eks)</span>
                                                            </span>
                                                        @endif

                                                        <span class="text-slate-500 truncate max-w-xs">
                                                            Rak: <strong class="text-slate-700">{{ $payload['shelf_summary'] }}</strong>
                                                        </span>
                                                    </div>

                                                    <div class="flex items-center gap-2">
                                                        <button
                                                            type="button"
                                                            @click='toggleTampung(@json($payload))'
                                                            class="px-2.5 py-1.5 rounded-lg border text-[11px] font-semibold transition cursor-pointer"
                                                            :class="isInTampung({{ $book->id }}) ? 'border-amber-300 bg-amber-50 text-amber-800' : 'border-slate-200 text-slate-600 hover:bg-slate-50'"
                                                        >
                                                            <span x-text="isInTampung({{ $book->id }}) ? 'Tersimpan' : '+ Tampung'"></span>
                                                        </button>
                                                        <button
                                                            type="button"
                                                            @click='selectedBook = @json($payload)'
                                                            class="px-3 py-1.5 rounded-lg brand-bg text-white text-[11px] font-semibold transition cursor-pointer"
                                                        >
                                                            Lihat Eksemplar
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </article>
                                    @empty
                                        <div class="rounded-2xl border border-slate-200 bg-white p-12 text-center space-y-3 shadow-sm">
                                            <p class="text-sm font-semibold text-slate-700">
                                                Belum ada buku yang cocok dengan filter Anda.
                                            </p>
                                            <p class="text-xs text-slate-500">
                                                Coba ubah kata kunci pencarian atau reset filter yang sedang aktif.
                                            </p>
                                            <a href="{{ route('home') }}#koleksi" class="inline-flex items-center px-4 py-2 rounded-full brand-bg text-white text-xs font-semibold">
                                                Tampilkan Semua Koleksi
                                            </a>
                                        </div>
                                    @endforelse
                                </div>
                            @else
                                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4 sm:gap-5">
                                    @forelse ($books as $index => $book)
                                        @php
                                            $theme = $coverThemes[$index % count($coverThemes)];
                                            $payload = $buildPayload($book);
                                        @endphp
                                        <article class="group bg-white rounded-2xl border border-slate-200/90 p-3 shadow-sm hover:shadow-md hover:border-sky-300 transition flex flex-col">
                                            {{-- Book Cover Frame --}}
                                            <div
                                                @click='selectedBook = @json($payload)'
                                                class="relative aspect-[2/3] w-full rounded-lg overflow-hidden shadow-sm bg-slate-100 border border-slate-200/80 cursor-pointer"
                                            >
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
                                                        class="w-full h-full object-cover group-hover:scale-[1.02] transition duration-300"
                                                    />
                                                @else
                                                    <div class="w-full h-full {{ $theme['wrap'] }} p-3.5 flex flex-col justify-between relative">
                                                        <div class="absolute inset-y-0 left-0 w-2 {{ $theme['spine'] }}"></div>
                                                        <div class="pl-2 text-[10px] uppercase tracking-wider opacity-75 truncate">
                                                            {{ $book->category?->name ?? 'Umum' }}
                                                        </div>
                                                        <div class="pl-2 my-auto font-bold text-sm leading-snug line-clamp-4">
                                                            {{ $book->title }}
                                                        </div>
                                                        <div class="pl-2 text-[11px] opacity-80 truncate border-t border-current/20 pt-2">
                                                            {{ $book->author ?: $brandName }}
                                                        </div>
                                                    </div>
                                                @endif

                                                {{-- Quick Bookmark Button --}}
                                                <button
                                                    type="button"
                                                    @click.stop='toggleTampung(@json($payload))'
                                                    :title="isInTampung({{ $book->id }}) ? 'Hapus dari Tampung' : 'Simpan ke Tampung'"
                                                    class="absolute bottom-2 right-2 z-10 h-7 w-7 rounded-full bg-white/95 shadow flex items-center justify-center transition cursor-pointer"
                                                    :class="isInTampung({{ $book->id }}) ? 'text-amber-500' : 'text-slate-400 hover:text-amber-500'"
                                                >
                                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                    </svg>
                                                </button>
                                            </div>

                                            {{-- Title, Author & Call Number --}}
                                            <div @click='selectedBook = @json($payload)' class="mt-3 space-y-1 flex-1 cursor-pointer">
                                                <div class="flex items-center justify-between gap-1 text-[10px]">
                                                    <span class="text-slate-400 truncate">{{ $book->category?->name ?? 'Umum' }}</span>
                                                    @if ($book->year)
                                                        <span class="text-slate-400 shrink-0">{{ $book->year }}</span>
                                                    @endif
                                                </div>

                                                <h3 class="text-xs sm:text-sm font-bold text-slate-900 line-clamp-2 leading-snug group-hover:text-sky-700 transition">
                                                    {{ $book->title }}
                                                </h3>

                                                <p class="text-[11px] text-slate-500 truncate">
                                                    {{ $book->author ?: 'Pengarang tidak tercatat' }}
                                                </p>

                                                @if ($book->call_number)
                                                    <div class="pt-0.5">
                                                        <span class="inline-block px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[10px] truncate max-w-full">
                                                            {{ $book->call_number }}
                                                        </span>
                                                    </div>
                                                @endif
                                            </div>

                                            {{-- Bottom Stock & Shelf Row --}}
                                            <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between gap-2 text-[11px]">
                                                <span class="inline-flex items-center gap-1 text-slate-400 truncate">
                                                    <span>{{ $book->copies_count }} eks</span>
                                                </span>

                                                @if ($book->available_copies_count > 0)
                                                    <span class="inline-flex items-center gap-1 font-bold text-emerald-700 shrink-0">
                                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                        <span>{{ $book->available_copies_count }} tersedia</span>
                                                    </span>
                                                @else
                                                    <span class="font-bold text-rose-600 shrink-0">Dipinjam</span>
                                                @endif
                                            </div>
                                        </article>
                                    @empty
                                        <div class="col-span-full rounded-2xl border border-slate-200 bg-white p-12 text-center space-y-3 shadow-sm">
                                            <p class="text-sm font-semibold text-slate-700">
                                                Belum ada buku yang cocok dengan filter Anda.
                                            </p>
                                            <p class="text-xs text-slate-500">
                                                Coba ubah kata kunci pencarian atau reset filter yang sedang aktif.
                                            </p>
                                            @if ($isFiltered)
                                                <a href="{{ route('home') }}#koleksi" class="inline-flex items-center px-4 py-2 rounded-full brand-bg text-white text-xs font-semibold">
                                                    Tampilkan Semua Koleksi
                                                </a>
                                            @endif
                                        </div>
                                    @endforelse
                                </div>
                            @endif

                            @if ($books->hasPages())
                                <div class="pt-2">
                                    {{ $books->links() }}
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </main>

        {{-- Professional 3-Column Library Footer --}}
        <footer class="border-t border-slate-200 bg-white text-xs text-slate-600">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 grid grid-cols-1 md:grid-cols-3 gap-8">
                {{-- Column 1: Library Identity --}}
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5">
                        <x-brand-mark size="h-8 w-8" />
                        <div>
                            <div class="font-extrabold text-sm text-slate-900">{{ $brandName }}</div>
                            @if ($brandSubtitle !== '')
                                <div class="text-[11px] text-slate-500">{{ $brandSubtitle }}</div>
                            @endif
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Online Public Access Catalog (OPAC) untuk menelusuri koleksi buku, nomor panggil, lokasi rak, dan ketersediaan eksemplar secara real-time.
                    </p>
                    @if (! empty($branding['address']) || ! empty($branding['phone']))
                        <div class="text-[11px] text-slate-500 space-y-1 pt-1">
                            @if (! empty($branding['address']))
                                <div>{{ $branding['address'] }}</div>
                            @endif
                            @if (! empty($branding['phone']))
                                <div>Telp: {{ $branding['phone'] }}</div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Column 2: Library Hours --}}
                <div class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Jam Layanan Perpustakaan</h3>
                    @if (isset($libraryHours) && $libraryHours->isNotEmpty())
                        <dl class="space-y-1.5 text-[11px]">
                            @foreach ($libraryHours as $hour)
                                @php $isTodayRow = $hour->weekday === (int) now()->dayOfWeek; @endphp
                                <div class="flex items-center justify-between gap-4 {{ $isTodayRow ? 'font-bold text-slate-900 bg-slate-50 px-2 py-1 rounded' : 'text-slate-600 px-2' }}">
                                    <dt>
                                        {{ $hour->dayName() }}
                                        @if ($isTodayRow)
                                            <span class="ml-1 text-[10px] brand-text">(Hari Ini)</span>
                                        @endif
                                    </dt>
                                    <dd class="{{ $hour->is_closed ? 'text-rose-600' : '' }}">
                                        @if ($hour->is_closed)
                                            Tutup
                                        @else
                                            {{ substr((string) $hour->open_time, 0, 5) }} – {{ substr((string) $hour->close_time, 0, 5) }}
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    @else
                        <p class="text-[11px] text-slate-500">Jadwal layanan perpustakaan belum diatur.</p>
                    @endif
                </div>

                {{-- Column 3: Quick Catalog Navigation --}}
                <div class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Navigasi Katalog</h3>
                    <ul class="space-y-2 text-xs text-slate-600">
                        <li>
                            <a href="{{ route('home') }}#koleksi" class="hover:text-sky-700 transition">Semua Koleksi Buku</a>
                        </li>
                        <li>
                            <a href="{{ $buildFilterUrl(['sort' => 'terbaru']) }}" class="hover:text-sky-700 transition">Koleksi Buku Baru</a>
                        </li>
                        <li>
                            <a href="{{ $buildFilterUrl(['availability' => 'tersedia']) }}" class="hover:text-sky-700 transition">Buku Tersedia di Rak</a>
                        </li>
                        <li>
                            <a href="{{ $buildFilterUrl(['availability' => 'referensi']) }}" class="hover:text-sky-700 transition">Koleksi Referensi</a>
                        </li>
                        <li>
                            <a href="{{ route('kiosk.visits.index') }}" class="hover:text-sky-700 transition">Buku Tamu / Kios Kunjungan</a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-slate-100 bg-slate-50">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-slate-500">
                    <span>&copy; {{ date('Y') }} {{ $brandName }}. Katalog Perpustakaan Digital (OPAC).</span>
                    <span>Total {{ number_format($totalBooks) }} judul &bull; {{ number_format($totalCopies) }} eksemplar terdata</span>
                </div>
            </div>
        </footer>

        {{-- Professional OPAC Book Detail & Holdings Modal --}}
        <div
            x-show="selectedBook !== null"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/65 backdrop-blur-sm overflow-y-auto"
            @click.self="selectedBook = null"
        >
            <div
                x-show="selectedBook !== null"
                x-transition
                class="bg-white rounded-2xl border border-slate-200 max-w-2xl w-full p-5 sm:p-6 shadow-2xl space-y-5 my-8 max-h-[90vh] overflow-y-auto"
            >
                {{-- Modal Header --}}
                <div class="flex items-start gap-4">
                    <template x-if="selectedBook?.cover_url">
                        <img :src="selectedBook.cover_url" :alt="selectedBook.title" class="h-32 w-24 rounded-lg object-cover border border-slate-200 shrink-0 shadow-sm" />
                    </template>
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold brand-soft-badge" x-text="selectedBook?.category"></span>
                            <template x-if="selectedBook?.is_reference">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Referensi</span>
                            </template>
                        </div>
                        <h3 class="text-lg sm:text-xl font-bold text-slate-900 mt-1.5 leading-snug" x-text="selectedBook?.title"></h3>
                        <p class="text-sm text-slate-600 mt-0.5" x-text="selectedBook?.author"></p>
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

                {{-- Bibliographic Metadata Grid --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs bg-slate-50 rounded-xl p-4 border border-slate-200">
                    <div>
                        <div class="text-slate-400">No. Panggil</div>
                        <div class="font-mono font-bold text-slate-900 mt-0.5" x-text="selectedBook?.call_number || '-'"></div>
                    </div>
                    <div>
                        <div class="text-slate-400">Ketersediaan</div>
                        <div class="font-semibold text-slate-900 mt-0.5">
                            <span class="text-emerald-700" x-text="selectedBook?.available_copies_count"></span>
                            <span> dari </span>
                            <span x-text="selectedBook?.copies_count"></span>
                            <span> eksemplar</span>
                        </div>
                    </div>
                    <div>
                        <div class="text-slate-400">Lokasi Rak</div>
                        <div class="font-semibold text-slate-900 mt-0.5" x-text="selectedBook?.shelf_summary || '-'"></div>
                    </div>
                    <div>
                        <div class="text-slate-400">Penerbit / Tahun</div>
                        <div class="font-semibold text-slate-900 mt-0.5">
                            <span x-text="selectedBook?.publisher || '-'"></span>
                            <span x-show="selectedBook?.year" x-text="' (' + selectedBook?.year + ')'"></span>
                        </div>
                    </div>
                    <div class="col-span-2">
                        <div class="text-slate-400">ISBN</div>
                        <div class="font-mono font-semibold text-slate-900 mt-0.5" x-text="selectedBook?.isbn || '-'"></div>
                    </div>
                </div>

                {{-- Synopsis --}}
                <div x-show="selectedBook?.description" class="space-y-1">
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Ringkasan / Deskripsi</div>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed" x-text="selectedBook?.description"></p>
                </div>

                {{-- OPAC Holdings Table (Physical Copies & Shelf Locations) --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Daftar Eksemplar &amp; Lokasi Rak</div>
                        <span class="text-[11px] text-slate-500" x-text="(selectedBook?.copies?.length || 0) + ' eksemplar aktif'"></span>
                    </div>

                    <template x-if="selectedBook?.copies && selectedBook.copies.length > 0">
                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-slate-500 font-semibold">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Barcode</th>
                                        <th class="px-3 py-2 text-left">Lokasi Rak / Ruang</th>
                                        <th class="px-3 py-2 text-left">Kondisi</th>
                                        <th class="px-3 py-2 text-left">Status</th>
                                        <th class="px-3 py-2 text-right">Detail</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <template x-for="copy in selectedBook.copies" :key="copy.barcode">
                                        <tr class="hover:bg-slate-50/70">
                                            <td class="px-3 py-2 font-mono font-semibold text-slate-800 whitespace-nowrap" x-text="copy.barcode"></td>
                                            <td class="px-3 py-2 text-slate-700">
                                                <div class="font-medium" x-text="copy.shelf_name ? (copy.shelf_code ? copy.shelf_code + ' — ' + copy.shelf_name : copy.shelf_name) : 'Belum ditentukan'"></div>
                                                <div x-show="copy.room" class="text-[10px] text-slate-400" x-text="copy.room"></div>
                                            </td>
                                            <td class="px-3 py-2 text-slate-600 whitespace-nowrap" x-text="copy.condition_label"></td>
                                            <td class="px-3 py-2 whitespace-nowrap">
                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold"
                                                    :class="{
                                                        'bg-emerald-100 text-emerald-800': copy.status === 'tersedia',
                                                        'bg-rose-100 text-rose-800': copy.status === 'dipinjam',
                                                        'bg-amber-100 text-amber-800': copy.status === 'ditahan',
                                                        'bg-slate-100 text-slate-600': copy.status === 'nonaktif'
                                                    }"
                                                    x-text="copy.status_label"
                                                ></span>
                                            </td>
                                            <td class="px-3 py-2 text-right whitespace-nowrap">
                                                <template x-if="copy.qr_url">
                                                    <a :href="copy.qr_url" class="text-sky-600 hover:text-sky-800 font-semibold hover:underline">
                                                        Info &rarr;
                                                    </a>
                                                </template>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>

                    <template x-if="!selectedBook?.copies || selectedBook.copies.length === 0">
                        <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-4 text-center text-xs text-slate-500">
                            Belum ada data eksemplar fisik untuk judul ini.
                        </div>
                    </template>
                </div>

                {{-- Modal Footer Actions --}}
                <div class="flex flex-wrap items-center justify-between gap-2.5 pt-2 border-t border-slate-100">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="copyCitation(selectedBook)"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer"
                        >
                            <svg class="h-3.5 w-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            <span x-text="citationCopied ? 'Sitasi APA Tersalin!' : 'Salin Sitasi (APA)'"></span>
                        </button>

                        <button
                            type="button"
                            @click="toggleTampung(selectedBook)"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border text-xs font-semibold transition cursor-pointer"
                            :class="isInTampung(selectedBook?.id) ? 'border-amber-300 bg-amber-50 text-amber-800' : 'border-slate-200 text-slate-700 hover:bg-slate-50'"
                        >
                            <span x-text="isInTampung(selectedBook?.id) ? 'Tersimpan di Tampung' : '+ Simpan ke Tampung'"></span>
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="selectedBook = null"
                        class="px-4 py-2 rounded-lg brand-bg text-white text-xs font-semibold transition cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        {{-- Slide-Over Daftar Tampung (Reading List / Bookbag) Drawer --}}
        <div
            x-show="drawerOpen"
            x-cloak
            class="fixed inset-0 z-50 flex justify-end bg-slate-900/50 backdrop-blur-sm"
            @click.self="drawerOpen = false"
        >
            <div
                x-show="drawerOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="w-full max-w-md bg-white h-full shadow-2xl flex flex-col"
            >
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Daftar Tampung Bacaan</h3>
                        <p class="text-[11px] text-slate-500">Simpan nomor panggil &amp; lokasi rak buku pilihan Anda.</p>
                    </div>
                    <button
                        type="button"
                        @click="drawerOpen = false"
                        class="h-8 w-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 inline-flex items-center justify-center cursor-pointer"
                        aria-label="Tutup"
                    >
                        &times;
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-5 space-y-3">
                    <template x-if="tampungItems.length === 0">
                        <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-8 text-center space-y-2">
                            <p class="text-xs font-semibold text-slate-600">Daftar tampung masih kosong.</p>
                            <p class="text-[11px] text-slate-500">Klik ikon bintang pada kartu buku untuk menyimpan buku yang ingin Anda cari di rak.</p>
                        </div>
                    </template>

                    <template x-for="item in tampungItems" :key="item.id">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-slate-900 leading-snug" x-text="item.title"></div>
                                    <div class="text-[11px] text-slate-500 truncate" x-text="item.author"></div>
                                </div>
                                <button
                                    type="button"
                                    @click="removeTampung(item.id)"
                                    class="text-slate-400 hover:text-rose-600 text-xs font-semibold shrink-0 cursor-pointer"
                                    title="Hapus"
                                >
                                    Hapus
                                </button>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                <span class="px-2 py-0.5 rounded bg-white border border-slate-200 font-mono text-slate-700">
                                    No. Panggil: <strong x-text="item.call_number"></strong>
                                </span>
                                <span class="text-slate-600">
                                    Rak: <strong x-text="item.shelf_summary"></strong>
                                </span>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-show="tampungItems.length > 0" class="px-5 py-3.5 border-t border-slate-200 bg-slate-50 flex items-center justify-between gap-3">
                    <span class="text-xs text-slate-600" x-text="tampungItems.length + ' judul tersimpan'"></span>
                    <button
                        type="button"
                        @click="clearTampung()"
                        class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer"
                    >
                        Kosongkan Daftar
                    </button>
                </div>
            </div>
        </div>

        <x-pwa-banner />
    </body>
</html>
