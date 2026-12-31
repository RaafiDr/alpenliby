<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Detail Buku &amp; Eksemplar</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div class="flex items-start gap-4">
                @if ($book->coverDisplayUrl())
                    <img
                        src="{{ $book->coverDisplayUrl() }}"
                        alt="{{ $book->title }}"
                        class="h-28 w-20 rounded-lg object-cover border border-slate-200 bg-slate-50 shrink-0 shadow-sm"
                    />
                @else
                    <div class="h-28 w-20 rounded-lg bg-sky-50 border border-sky-200 text-sky-700 font-bold text-xs flex items-center justify-center shrink-0 text-center px-1">
                        Tanpa Cover
                    </div>
                @endif
                <div>
                    <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-indigo-600">
                        <span>{{ $book->category?->name ?? 'Tanpa Kategori' }}</span>
                        @if ($book->inventory_number)
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono font-semibold">No. Induk: {{ $book->inventory_number }}</span>
                        @endif
                    </div>
                    <h2 class="text-2xl font-bold text-slate-900 mt-1">{{ $book->title }}</h2>
                    <p class="text-sm text-slate-600">
                        {{ $book->author ?: '-' }} &bull;
                        {{ collect([$book->publish_city, $book->publisher])->filter()->implode(': ') ?: '-' }}
                        {{ $book->year ? "({$book->year})" : '' }}
                    </p>
                    <div class="mt-2 text-xs text-slate-500 flex flex-wrap gap-x-4 gap-y-1">
                        <span>ISBN: {{ $book->isbn ?: '-' }}</span>
                        <span>No. Klasifikasi: {{ $book->call_number ?: '-' }}</span>
                        <span>Sumber: {{ $book->source ?: '-' }}</span>
                        <span>Harga: {{ $book->price !== null ? 'Rp'.number_format((float) $book->price, 0, ',', '.') : '-' }}</span>
                        @if ($book->entry_date)
                            <span>Tgl Masuk: {{ $book->entry_date->locale('id')->translatedFormat('l, d F Y') }}</span>
                        @endif
                        @if ($book->entry_month)
                            <span>Bulan: {{ $book->entry_month }}</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($book->copies->isNotEmpty())
                    <a href="{{ route('admin.books.labels-pdf', $book) }}" target="_blank" class="px-3 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                        Cetak Semua Label (PDF)
                    </a>
                @endif
                <a href="{{ route('admin.books.edit', $book) }}" class="px-3 py-2 rounded-lg border border-slate-300 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Ubah Buku
                </a>
                <form method="POST" action="{{ route('admin.books.destroy', $book) }}" onsubmit="return confirm('Hapus buku ini?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3 py-2 rounded-lg border border-rose-300 text-sm font-medium text-rose-600 hover:bg-rose-50">Hapus</button>
                </form>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <h3 class="text-base font-semibold text-slate-900">Daftar Eksemplar ({{ $book->copies->count() }})</h3>

            <form method="POST" action="{{ route('admin.books.copies.store', $book) }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="number" name="quantity" value="1" min="1" max="50" class="w-20 rounded-lg border-slate-300 text-sm" />
                <select name="shelf_id" class="rounded-lg border-slate-300 text-sm">
                    <option value="">-- Pilih Rak --</option>
                    @foreach ($shelves as $shelf)
                        <option value="{{ $shelf->id }}">{{ $shelf->code }} — {{ $shelf->name }}</option>
                    @endforeach
                </select>
                <x-primary-button type="submit">+ Tambah Eksemplar</x-primary-button>
            </form>
        </div>

        <div class="space-y-4">
            @forelse ($book->copies as $copy)
                <div class="border border-slate-200 rounded-xl p-4 space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div>
                                <div class="font-mono font-bold text-slate-900">{{ $copy->barcode }}</div>
                                <div class="text-xs text-slate-500">
                                    Rak: <span class="font-medium text-slate-700">{{ $copy->shelf?->code ?? '-' }}</span>
                                    &bull; Posisi: <span class="font-medium text-slate-700">{{ $copy->location?->label() }}</span>
                                    &bull; Status: <span class="font-medium text-slate-700">{{ $copy->status?->label() }}</span>
                                    &bull; Kondisi: <span class="font-medium text-slate-700">{{ $copy->condition_?->label() }}</span>
                                </div>
                                <div class="text-[11px] text-slate-400">
                                    QR Publik: <a href="{{ route('public.copy.show', $copy->qr_token) }}" target="_blank" class="text-indigo-600 hover:underline">{{ route('public.copy.show', $copy->qr_token) }}</a>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <a href="{{ route('admin.copies.label-pdf', $copy) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white font-medium hover:bg-slate-900">
                                Cetak Label
                            </a>
                            <form method="POST" action="{{ route('admin.copies.rotate-qr', $copy) }}">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50">
                                    Rotasi QR
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.copies.destroy', $copy) }}" onsubmit="return confirm('Keluarkan eksemplar ini dari koleksi?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-300 text-rose-600 hover:bg-rose-50">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.copies.move', $copy) }}" class="bg-slate-50 rounded-lg p-3 flex flex-wrap items-center gap-2 text-xs">
                        @csrf
                        <span class="font-medium text-slate-700">Catat Pergerakan:</span>
                        <select name="movement_type" class="rounded-md border-slate-300 text-xs">
                            <option value="pindah_rak">Pindah Rak</option>
                            <option value="perbaikan">Kirim Perbaikan</option>
                            <option value="selesai_perbaikan">Selesai Perbaikan</option>
                            <option value="hilang">Laporkan Hilang</option>
                            <option value="ditemukan">Ditemukan Kembali</option>
                        </select>
                        <select name="to_shelf_id" class="rounded-md border-slate-300 text-xs">
                            <option value="">-- Rak Tujuan (jika pindah rak) --</option>
                            @foreach ($shelves as $shelf)
                                <option value="{{ $shelf->id }}">{{ $shelf->code }} — {{ $shelf->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="note" placeholder="Catatan..." class="flex-1 min-w-[160px] rounded-md border-slate-300 text-xs" />
                        <button type="submit" class="px-3 py-1.5 rounded-md bg-indigo-600 text-white font-medium hover:bg-indigo-700">
                            Simpan Pergerakan
                        </button>
                    </form>

                    @if ($copy->movements->isNotEmpty())
                        <div class="text-xs border-t border-slate-100 pt-3 space-y-1">
                            <div class="font-semibold text-slate-700">Kartu Pergerakan Terakhir:</div>
                            @foreach ($copy->movements->take(5) as $movement)
                                <div class="flex items-center justify-between text-slate-600">
                                    <div>
                                        <span class="font-medium text-slate-800">{{ $movement->movement_type?->label() }}</span>
                                        @if ($movement->fromShelf || $movement->toShelf)
                                            <span>({{ $movement->fromShelf?->code ?? '-' }} &rarr; {{ $movement->toShelf?->code ?? '-' }})</span>
                                        @endif
                                        @if ($movement->note)
                                            <span class="text-slate-500">— {{ $movement->note }}</span>
                                        @endif
                                    </div>
                                    <div class="text-slate-400">
                                        {{ $movement->user?->name }} &bull; {{ $movement->moved_at?->format('d/m/Y H:i') }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500 text-center py-6">Belum ada eksemplar fisik untuk buku ini.</p>
            @endforelse
        </div>
    </div>
</x-admin-layout>
