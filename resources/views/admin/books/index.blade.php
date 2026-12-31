@php
    $pageBookIds = $books->getCollection()->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
@endphp

<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Katalog Buku</h1>
    </x-slot>

    <div
        class="bg-white rounded-xl border border-slate-200 p-5 space-y-4"
        x-data="{
            pageIds: @js($pageBookIds),
            selectedIds: [],
            get allSelected() {
                return this.pageIds.length > 0 && this.pageIds.every((id) => this.selectedIds.includes(id));
            },
            toggleAll() {
                if (this.allSelected) {
                    this.selectedIds = [];
                } else {
                    this.selectedIds = [...this.pageIds];
                }
            }
        }"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <form method="GET" action="{{ route('admin.books.index') }}" class="flex flex-wrap items-center gap-2">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari judul, pengarang, ISBN, No. Induk..."
                    class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <select name="category_id" class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($selectedCategoryId === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <x-secondary-button type="submit">Filter</x-secondary-button>
            </form>

            <a href="{{ route('admin.books.create') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                + Tambah Buku
            </a>
        </div>

        {{-- F4 Multi-Label Batch Print / Save PDF Toolbar --}}
        <div class="rounded-xl border border-slate-200 bg-slate-50/80 px-4 py-3 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="text-xs text-slate-600">
                <span class="font-semibold text-slate-800">Cetak Label Massal (Kertas F4 &bull; 14 Label / Lembar):</span>
                <span x-show="selectedIds.length === 0">Centang buku di tabel di bawah, atau cetak semua eksemplar yang belum pernah dicetak.</span>
                <span x-show="selectedIds.length > 0" x-cloak class="font-semibold text-indigo-700" x-text="selectedIds.length + ' judul buku dipilih.'"></span>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <form method="POST" action="{{ route('admin.books.labels-f4-pdf') }}" target="_blank" class="inline-flex items-center gap-2">
                    @csrf
                    <input type="hidden" name="scope" value="selected" />
                    <template x-for="id in selectedIds" :key="'stream-' + id">
                        <input type="hidden" name="book_ids[]" :value="id" />
                    </template>
                    <button
                        type="submit"
                        :disabled="selectedIds.length === 0"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-semibold transition cursor-pointer"
                    >
                        <span>Preview / Cetak F4</span>
                        <span x-show="selectedIds.length > 0" x-cloak x-text="'(' + selectedIds.length + ')'"></span>
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.books.labels-f4-pdf') }}" class="inline-flex items-center gap-2">
                    @csrf
                    <input type="hidden" name="scope" value="selected" />
                    <input type="hidden" name="download" value="1" />
                    <template x-for="id in selectedIds" :key="'dl-' + id">
                        <input type="hidden" name="book_ids[]" :value="id" />
                    </template>
                    <button
                        type="submit"
                        :disabled="selectedIds.length === 0"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg brand-bg disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs font-semibold transition cursor-pointer"
                    >
                        <span>Simpan PDF F4</span>
                    </button>
                </form>

                @if (($unprintedCopiesCount ?? 0) > 0)
                    <form method="POST" action="{{ route('admin.books.labels-f4-pdf') }}" target="_blank" class="inline">
                        @csrf
                        <input type="hidden" name="scope" value="unprinted" />
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-xs font-semibold transition cursor-pointer"
                        >
                            <span>Belum Dicetak (F4)</span>
                            <span class="px-1.5 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold">{{ $unprintedCopiesCount }}</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-3 py-3 w-10">
                            <input
                                type="checkbox"
                                :checked="allSelected"
                                @change="toggleAll()"
                                aria-label="Pilih semua buku di halaman ini"
                                class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                            />
                        </th>
                        <th class="px-4 py-3">Cover &amp; Judul</th>
                        <th class="px-4 py-3">ISBN / No. Klasifikasi</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Eksemplar</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($books as $book)
                        <tr :class="selectedIds.includes({{ $book->id }}) ? 'bg-indigo-50/40' : ''">
                            <td class="px-3 py-3">
                                <input
                                    type="checkbox"
                                    value="{{ $book->id }}"
                                    x-model.number="selectedIds"
                                    aria-label="Pilih {{ $book->title }}"
                                    class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
                                />
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($book->coverDisplayUrl())
                                        <img
                                            src="{{ $book->coverDisplayUrl() }}"
                                            alt="{{ $book->title }}"
                                            class="h-12 w-9 rounded object-cover border border-slate-200 shrink-0"
                                        />
                                    @else
                                        <span class="inline-flex h-12 w-9 items-center justify-center rounded bg-sky-50 border border-sky-100 text-[10px] font-bold text-sky-700 shrink-0">
                                            BK
                                        </span>
                                    @endif
                                    <div>
                                        <a href="{{ route('admin.books.show', $book) }}" class="font-medium text-indigo-600 hover:text-indigo-800">
                                            {{ $book->title }}
                                        </a>
                                        <div class="text-xs text-slate-500">{{ $book->author ?: '-' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <div>{{ $book->isbn ?: '-' }}</div>
                                <div>{{ $book->call_number ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3">{{ $book->category?->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="font-medium text-emerald-700">{{ $book->available_copies_count }}</span>
                                <span class="text-slate-500">/ {{ $book->copies_count }} tersedia</span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <a href="{{ route('admin.books.show', $book) }}" class="text-slate-600 hover:text-slate-900 font-medium">Kelola Eksemplar</a>
                                <a href="{{ route('admin.books.edit', $book) }}" class="text-indigo-600 hover:text-indigo-800 font-medium">Ubah</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada buku di katalog.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $books->links() }}
        </div>
    </div>
</x-admin-layout>
