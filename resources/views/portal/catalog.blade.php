<x-app-layout>
    <x-slot name="header">
        <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">
            Katalog &amp; Reservasi Buku
        </h1>
    </x-slot>

    <div class="space-y-5">
            @include('portal._alerts')

            <div class="bg-white rounded-xl border border-gray-200 p-5 space-y-3">
                <div class="flex items-center gap-2 text-xs font-medium">
                    <a
                        href="{{ route('portal.catalog', array_filter(['q' => $search !== '' ? $search : null, 'category_id' => $selectedCategoryId > 0 ? $selectedCategoryId : null])) }}"
                        class="px-3 py-1.5 rounded-full transition {{ ($sort ?? 'judul') !== 'terbaru' ? 'brand-bg text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                    >
                        Semua Koleksi
                    </a>
                    <a
                        href="{{ route('portal.catalog', array_filter(['sort' => 'terbaru', 'q' => $search !== '' ? $search : null, 'category_id' => $selectedCategoryId > 0 ? $selectedCategoryId : null])) }}"
                        class="px-3 py-1.5 rounded-full transition {{ ($sort ?? 'judul') === 'terbaru' ? 'brand-bg text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}"
                    >
                        Buku Baru
                    </a>
                </div>

                <form method="GET" action="{{ route('portal.catalog') }}" class="flex flex-col sm:flex-row gap-3">
                    @if (($sort ?? 'judul') === 'terbaru')
                        <input type="hidden" name="sort" value="terbaru" />
                    @endif
                    <input
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari judul buku, pengarang, atau ISBN..."
                        class="flex-1 rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <select name="category_id" class="rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($selectedCategoryId === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    <x-primary-button type="submit">Cari</x-primary-button>
                </form>
            </div>

            @if ($search !== '')
                <div class="bg-white rounded-xl border border-gray-200 p-5">
                    <x-catalog-search-results
                        :books="$books"
                        :search="$search"
                        :search-duration="$searchDuration ?? 0.0"
                        :home-url="route('portal.catalog')"
                        search-route-name="portal.catalog"
                        :brand-name="$branding['name'] ?? config('app.name', 'Alpenliby')"
                        :member="$member"
                        :active-reserved-book-ids="$activeReservedBookIds"
                    />
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @forelse ($books as $book)
                        <div class="bg-white rounded-xl border border-gray-200 p-5 flex flex-col justify-between space-y-4">
                            <div class="flex items-start gap-3.5">
                                @if ($book->coverDisplayUrl())
                                    <img
                                        src="{{ $book->coverDisplayUrl() }}"
                                        alt="{{ $book->title }}"
                                        class="h-20 w-14 rounded-lg object-cover border border-gray-200 shrink-0"
                                    />
                                @endif
                                <div class="space-y-1.5 min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-700">
                                            {{ $book->category?->name ?? 'Umum' }}
                                        </span>
                                        @if ($book->isNewArrival())
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-100 text-sky-700">
                                                Baru
                                            </span>
                                        @endif
                                    </div>
                                    <h3 class="text-base font-semibold text-gray-900">{{ $book->title }}</h3>
                                    <p class="text-sm text-gray-600">{{ $book->author ?: 'Pengarang tidak tercatat' }}</p>
                                    @if ($book->isbn)
                                        <div class="text-xs text-gray-500">ISBN: {{ $book->isbn }}</div>
                                    @endif
                                </div>
                            </div>

                            <div class="pt-3 border-t border-gray-100 flex items-center justify-between gap-2 text-xs">
                                @if ($book->available_copies_count > 0)
                                    <span class="font-semibold text-emerald-700">{{ $book->available_copies_count }} dari {{ $book->copies_count }} tersedia</span>
                                @elseif ($book->copies_count === 0)
                                    <span class="text-gray-500">Belum ada eksemplar</span>
                                @else
                                    <span class="font-semibold text-rose-600">Semua dipinjam ({{ $book->copies_count }})</span>
                                    @if ($member !== null && ! in_array($book->id, $activeReservedBookIds, true))
                                        <form method="POST" action="{{ route('portal.reservations.store', $book) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white font-medium hover:bg-indigo-700">
                                                Reservasi
                                            </button>
                                        </form>
                                    @elseif (in_array($book->id, $activeReservedBookIds, true))
                                        <span class="px-2 py-1 rounded bg-indigo-50 text-indigo-700 font-medium">Sudah Direservasi</span>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full bg-white rounded-xl border border-gray-200 p-8 text-center text-sm text-gray-500">
                            Belum ada buku yang cocok dengan pencarian Anda.
                        </div>
                    @endforelse
                </div>
            @endif

            <div>
                {{ $books->links() }}
            </div>
    </div>
</x-app-layout>
