@props([
    'books',
    'search' => '',
    'searchDuration' => 0.0,
    'homeUrl',
    'searchRouteName' => 'home',
    'brandName' => 'Alpenliby',
    'coverThemes' => [],
    'enableQuickView' => false,
    'buildPayload' => null,
    'member' => null,
    'activeReservedBookIds' => [],
])

@php
    $defaultCoverThemes = [
        ['wrap' => 'bg-gradient-to-br from-[#0ea5e9] to-[#0369a1] text-white', 'spine' => 'bg-[#075985]'],
        ['wrap' => 'bg-gradient-to-br from-[#f97316] to-[#c2410c] text-white', 'spine' => 'bg-[#9a3412]'],
        ['wrap' => 'bg-gradient-to-br from-[#0f172a] to-[#1e293b] text-white', 'spine' => 'bg-[#020617]'],
        ['wrap' => 'bg-gradient-to-br from-[#10b981] to-[#047857] text-white', 'spine' => 'bg-[#065f46]'],
        ['wrap' => 'bg-gradient-to-br from-[#f8fafc] to-[#e2e8f0] text-slate-900 border border-slate-200', 'spine' => 'bg-slate-300'],
    ];
    $themes = ! empty($coverThemes) ? $coverThemes : $defaultCoverThemes;

    $searchTerms = collect(preg_split('/\s+/u', trim((string) $search)) ?: [])
        ->filter(fn (string $term): bool => mb_strlen($term) >= 2)
        ->unique()
        ->values();

    $highlightText = function (?string $text) use ($searchTerms): \Illuminate\Support\HtmlString {
        $escaped = e((string) $text);
        if ($escaped === '' || $searchTerms->isEmpty()) {
            return new \Illuminate\Support\HtmlString($escaped);
        }

        $pattern = '/(' . $searchTerms->map(fn (string $term): string => preg_quote(e($term), '/'))->implode('|') . ')/iu';
        $highlighted = preg_replace(
            $pattern,
            '<mark class="bg-[#ffff00] text-slate-900 px-0.5 rounded-[1px]">$1</mark>',
            $escaped,
        );

        return new \Illuminate\Support\HtmlString($highlighted ?? $escaped);
    };

    $pageBookIds = $books->getCollection()->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
    $pageBookMap = $books->getCollection()
        ->mapWithKeys(function ($book) use ($buildPayload): array {
            $payload = is_callable($buildPayload) ? $buildPayload($book) : null;

            return [
                (int) $book->id => [
                    'id' => (int) $book->id,
                    'title' => $payload['title'] ?? $book->title,
                    'author' => $payload['author'] ?? ($book->author ?: 'Pengarang tidak tercatat'),
                    'call_number' => $payload['call_number'] ?? ($book->call_number ?: '-'),
                    'shelf_summary' => $payload['shelf_summary'] ?? '-',
                    'publisher' => $payload['publisher'] ?? ($book->publisher ?? ''),
                    'year' => $payload['year'] ?? ($book->year ?? ''),
                    'available_copies_count' => $payload['available_copies_count'] ?? ($book->available_copies_count ?? 0),
                    'copies_count' => $payload['copies_count'] ?? ($book->copies_count ?? 0),
                ],
            ];
        })
        ->all();
@endphp

<div
    class="space-y-4"
    x-data="{
        pageIds: @js($pageBookIds),
        bookMap: @js($pageBookMap),
        selectedIds: [],
        savedIds: (() => {
            try {
                const rawItems = localStorage.getItem('alpenliby_tampung_items');
                if (rawItems) {
                    const parsedItems = JSON.parse(rawItems);
                    if (Array.isArray(parsedItems)) {
                        return parsedItems.map((i) => Number(i.id));
                    }
                }
                const raw = localStorage.getItem('alpenliby_tampung_ids');
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed.map(Number) : [];
            } catch {
                return [];
            }
        })(),
        notice: '',
        readStoredItems() {
            try {
                const raw = localStorage.getItem('alpenliby_tampung_items');
                const parsed = raw ? JSON.parse(raw) : [];
                return Array.isArray(parsed) ? parsed : [];
            } catch {
                return [];
            }
        },
        persistItems(items) {
            try {
                localStorage.setItem('alpenliby_tampung_items', JSON.stringify(items));
                localStorage.setItem('alpenliby_tampung_ids', JSON.stringify(items.map((i) => Number(i.id))));
            } catch {}
            this.savedIds = items.map((i) => Number(i.id));
            window.dispatchEvent(new CustomEvent('tampung-updated', { detail: { items } }));
        },
        get allSelected() {
            return this.pageIds.length > 0 && this.pageIds.every((id) => this.selectedIds.includes(id));
        },
        toggleSelectAll() {
            if (this.allSelected) {
                this.selectedIds = [];
            } else {
                this.selectedIds = [...this.pageIds];
            }
        },
        isSaved(id) {
            return this.savedIds.includes(Number(id));
        },
        toggleSaved(id) {
            const numId = Number(id);
            let items = this.readStoredItems();
            if (this.isSaved(numId)) {
                items = items.filter((item) => Number(item.id) !== numId);
            } else {
                const bookItem = this.bookMap[numId];
                if (bookItem) {
                    items = [bookItem, ...items.filter((item) => Number(item.id) !== numId)];
                }
            }
            this.persistItems(items);
        },
        addSelectedToTampung() {
            if (this.selectedIds.length === 0) {
                this.notice = 'Pilih minimal satu buku terlebih dahulu.';
                setTimeout(() => { this.notice = ''; }, 2500);
                return;
            }
            let items = this.readStoredItems();
            const existingIds = new Set(items.map((i) => Number(i.id)));
            const toAdd = [];
            this.selectedIds.forEach((rawId) => {
                const numId = Number(rawId);
                if (!existingIds.has(numId) && this.bookMap[numId]) {
                    toAdd.push(this.bookMap[numId]);
                    existingIds.add(numId);
                }
            });
            items = [...toAdd, ...items];
            this.persistItems(items);
            this.notice = `${this.selectedIds.length} judul ditambahkan ke tampung.`;
            this.selectedIds = [];
            setTimeout(() => { this.notice = ''; }, 2500);
        }
    }"
    @tampung-updated.window="if ($event.detail && Array.isArray($event.detail.items)) { savedIds = $event.detail.items.map((i) => Number(i.id)); }"
>
    {{-- Breadcrumb --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
            <a href="{{ $homeUrl }}" class="text-sky-600 hover:text-sky-800 hover:underline">Home</a>
            <span class="text-slate-400" aria-hidden="true">&gt;</span>
            <span class="text-slate-700">Pencarian Sederhana</span>
            <span class="text-slate-400" aria-hidden="true">&gt;</span>
            <span class="italic text-slate-500">{{ $search }}</span>
        </nav>

        <a href="{{ $homeUrl }}" class="text-xs font-medium text-sky-600 hover:text-sky-800 hover:underline">
            &larr; Tampilkan semua buku
        </a>
    </div>

    {{-- Action Toolbar & Result Count --}}
    <div class="space-y-1.5">
        <div class="flex flex-wrap items-center gap-3 text-sm text-slate-800">
            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                <input
                    type="checkbox"
                    :checked="allSelected"
                    @change="toggleSelectAll()"
                    class="h-4 w-4 rounded-sm border-slate-400 text-sky-600 focus:ring-sky-500 cursor-pointer"
                />
                <span>Pilih semua</span>
            </label>

            <button
                type="button"
                @click="addSelectedToTampung()"
                class="px-2.5 py-1 text-xs font-normal text-slate-700 bg-slate-50 hover:bg-slate-100 border border-slate-300 rounded-sm transition cursor-pointer"
            >
                Tambah ke tampung
                <span x-show="savedIds.length > 0" x-cloak class="ml-1 font-semibold text-sky-700" x-text="'(' + savedIds.length + ')'"></span>
            </button>

            <span x-show="notice !== ''" x-cloak x-text="notice" class="text-xs text-sky-700 font-medium"></span>
        </div>

        <p class="text-sm text-slate-800">
            @if ($books->total() > 0)
                Menampilkan {{ number_format($books->firstItem() ?? 0, 0, ',', '.') }} - {{ number_format($books->lastItem() ?? 0, 0, ',', '.') }} dari {{ number_format($books->total(), 0, ',', '.') }} hasil ({{ number_format((float) $searchDuration, 7, ',', '.') }} detik)
            @else
                Menampilkan 0 hasil ({{ number_format((float) $searchDuration, 7, ',', '.') }} detik)
            @endif
        </p>
    </div>

    {{-- OPAC Search Results List --}}
    @if ($books->isNotEmpty())
        <div class="border-t border-b border-slate-200 divide-y divide-slate-200">
            @foreach ($books as $index => $book)
                @php
                    $theme = $themes[$index % count($themes)];
                    $rowBg = $loop->even ? 'bg-white' : 'bg-[#eff1fa]';
                    $publisherLine = collect([$book->publisher, $book->year])->filter()->implode(', ');
                    $authorUrl = route($searchRouteName, ['q' => $book->author]);
                    $payloadJson = ($enableQuickView && is_callable($buildPayload)) ? $buildPayload($book) : null;
                @endphp

                <article class="{{ $rowBg }} px-3 sm:px-4 py-5 flex flex-col sm:flex-row items-start gap-4 sm:gap-6">
                    {{-- Left Controls + Cover --}}
                    <div class="flex items-start gap-3 shrink-0">
                        <div class="flex items-center gap-2 pt-0.5">
                            <input
                                type="checkbox"
                                value="{{ $book->id }}"
                                x-model.number="selectedIds"
                                aria-label="Pilih {{ $book->title }}"
                                class="h-4 w-4 rounded-sm border-slate-400 text-sky-600 focus:ring-sky-500 cursor-pointer"
                            />
                            <button
                                type="button"
                                @click="toggleSaved({{ $book->id }})"
                                :title="isSaved({{ $book->id }}) ? 'Hapus dari tampung' : 'Tandai ke tampung'"
                                class="transition cursor-pointer"
                                :class="isSaved({{ $book->id }}) ? 'text-amber-500' : 'text-slate-400 hover:text-amber-500'"
                            >
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                            </button>
                        </div>

                        <div
                            @if ($payloadJson !== null)
                                @click='selectedBook = @json($payloadJson)'
                            @endif
                            class="w-24 sm:w-28 aspect-[2/3] shrink-0 overflow-hidden bg-white border border-slate-300/80 shadow-sm {{ $payloadJson !== null ? 'cursor-pointer hover:opacity-95 transition' : '' }}"
                        >
                            @if ($book->coverDisplayUrl())
                                <img
                                    src="{{ $book->coverDisplayUrl() }}"
                                    alt="{{ $book->title }}"
                                    class="w-full h-full object-cover"
                                />
                            @else
                                <div class="w-full h-full {{ $theme['wrap'] }} p-2.5 flex flex-col justify-between relative">
                                    <div class="absolute inset-y-0 left-0 w-1.5 {{ $theme['spine'] }}"></div>
                                    <div class="pl-1.5 text-[8px] uppercase tracking-wider opacity-75 truncate">
                                        {{ $book->category?->name ?? 'Umum' }}
                                    </div>
                                    <div class="pl-1.5 my-auto font-bold text-[11px] leading-tight line-clamp-4">
                                        {{ $book->title }}
                                    </div>
                                    <div class="pl-1.5 text-[9px] opacity-80 truncate border-t border-current/20 pt-1">
                                        {{ $book->author ?: $brandName }}
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Right Bibliographic Details --}}
                    <div class="flex-1 min-w-0 w-full">
                        @if ($payloadJson !== null)
                            <button
                                type="button"
                                @click='selectedBook = @json($payloadJson)'
                                class="text-left text-base sm:text-[17px] font-bold text-[#e11d1d] hover:text-[#b91c1c] hover:underline leading-snug cursor-pointer"
                            >
                                {{ $highlightText($book->title) }}@if ($book->author) / {{ $highlightText($book->author) }}@endif
                            </button>
                        @else
                            <h3 class="text-base sm:text-[17px] font-bold text-[#e11d1d] leading-snug">
                                {{ $highlightText($book->title) }}@if ($book->author) / {{ $highlightText($book->author) }}@endif
                            </h3>
                        @endif

                        <dl class="mt-2.5 divide-y divide-slate-200/75 text-sm text-slate-800">
                            <div class="grid grid-cols-[115px_14px_1fr] sm:grid-cols-[140px_16px_1fr] items-start py-1.5 gap-1">
                                <dt class="text-slate-700">Jenis Buku</dt>
                                <dd class="text-slate-500">:</dd>
                                <dd class="text-slate-800">
                                    <span>{{ $book->category?->name ?? 'Umum' }}</span>
                                    @if ($book->category?->is_reference)
                                        <span class="ml-1.5 inline-flex items-center px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[11px] font-medium">Referensi</span>
                                    @endif
                                </dd>
                            </div>

                            <div class="grid grid-cols-[115px_14px_1fr] sm:grid-cols-[140px_16px_1fr] items-start py-1.5 gap-1">
                                <dt class="text-slate-700">Kreator</dt>
                                <dd class="text-slate-500">:</dd>
                                <dd>
                                    @if ($book->author)
                                        <a href="{{ $authorUrl }}" class="text-sky-600 hover:text-sky-800 hover:underline">
                                            {{ $highlightText($book->author) }}
                                        </a>
                                    @else
                                        <span class="text-slate-500">Pengarang tidak tercatat</span>
                                    @endif
                                </dd>
                            </div>

                            <div class="grid grid-cols-[115px_14px_1fr] sm:grid-cols-[140px_16px_1fr] items-start py-1.5 gap-1">
                                <dt class="text-slate-700">Penerbitan</dt>
                                <dd class="text-slate-500">:</dd>
                                <dd class="text-slate-800">
                                    {{ $publisherLine !== '' ? $highlightText($publisherLine) : '-' }}
                                </dd>
                            </div>

                            <div class="grid grid-cols-[115px_14px_1fr] sm:grid-cols-[140px_16px_1fr] items-start py-1.5 gap-1">
                                <dt class="text-slate-700">No. Panggil</dt>
                                <dd class="text-slate-500">:</dd>
                                <dd class="text-slate-800">
                                    {{ $book->call_number ? $highlightText($book->call_number) : '-' }}
                                </dd>
                            </div>

                            <div class="grid grid-cols-[115px_14px_1fr] sm:grid-cols-[140px_16px_1fr] items-start py-1.5 gap-1">
                                <dt class="text-slate-700">Konten Digital</dt>
                                <dd class="text-slate-500">:</dd>
                                <dd class="text-sky-600">Tidak Tersedia</dd>
                            </div>

                            <div class="grid grid-cols-[115px_14px_1fr] sm:grid-cols-[140px_16px_1fr] items-start py-1.5 gap-1">
                                <dt class="text-slate-700">Ketersediaan</dt>
                                <dd class="text-slate-500">:</dd>
                                <dd class="flex flex-wrap items-center gap-3">
                                    @if ($book->copies_count === 0)
                                        <span class="text-slate-500">Belum ada eksemplar</span>
                                    @elseif ($payloadJson !== null)
                                        <button
                                            type="button"
                                            @click='selectedBook = @json($payloadJson)'
                                            class="text-sky-600 hover:text-sky-800 hover:underline cursor-pointer"
                                        >
                                            {{ $book->available_copies_count }} dari {{ $book->copies_count }} Item
                                        </button>
                                    @else
                                        <span class="text-sky-600">
                                            {{ $book->available_copies_count }} dari {{ $book->copies_count }} Item
                                        </span>
                                    @endif

                                    @if ($member !== null && $book->copies_count > 0 && $book->available_copies_count === 0)
                                        @if (! in_array($book->id, $activeReservedBookIds, true))
                                            <form method="POST" action="{{ route('portal.reservations.store', $book) }}">
                                                @csrf
                                                <button type="submit" class="px-3 py-1 rounded-md bg-indigo-600 text-white text-xs font-medium hover:bg-indigo-700 transition cursor-pointer">
                                                    Reservasi
                                                </button>
                                            </form>
                                        @else
                                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-xs font-medium">Sudah Direservasi</span>
                                        @endif
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-10 text-center space-y-3">
            <p class="text-sm font-medium text-slate-600">
                Belum ada buku yang cocok dengan pencarian Anda.
            </p>
            <a href="{{ $homeUrl }}" class="inline-flex items-center px-4 py-2 rounded-full brand-bg text-white text-xs font-medium">
                Tampilkan Semua Koleksi
            </a>
        </div>
    @endif
</div>
