@php
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $currentMonth = now()->locale('id')->translatedFormat('F');
    $sources = ['Pembelian', 'Hibah', 'Sumbangan', 'BOS', 'Hadiah', 'Lainnya'];
@endphp

<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Tambah Buku Baru (Buku Induk)</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-6 max-w-4xl">
        <form method="POST" action="{{ route('admin.books.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            {{-- Identitas Registrasi Buku Induk --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                <div>
                    <x-input-label for="inventory_number" value="No. Induk" />
                    <x-text-input id="inventory_number" name="inventory_number" type="text" class="mt-1 block w-full font-mono bg-white" :value="old('inventory_number', $suggestedInventoryNumber ?? '')" placeholder="mis. 001/2026" />
                </div>

                <div>
                    <x-input-label for="entry_date" value="Hari / Tanggal Masuk" />
                    <x-text-input id="entry_date" name="entry_date" type="date" class="mt-1 block w-full bg-white" :value="old('entry_date', today()->toDateString())" />
                </div>

                <div>
                    <x-input-label for="entry_month" value="Bulan" />
                    <select id="entry_month" name="entry_month" class="mt-1 block w-full rounded-md border-gray-300 bg-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">-- Pilih Bulan --</option>
                        @foreach ($months as $month)
                            <option value="{{ $month }}" @selected(old('entry_month', $currentMonth) === $month)>{{ $month }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Data Bibliografi & Pengadaan --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <x-input-label for="title" value="Judul Buku" />
                    <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title')" required autofocus placeholder="Masukkan judul buku..." />
                </div>

                <div>
                    <x-input-label for="author" value="Pengarang" />
                    <x-text-input id="author" name="author" type="text" class="mt-1 block w-full" :value="old('author')" placeholder="Nama pengarang..." />
                </div>

                <div>
                    <x-input-label for="publish_city" value="Kota Terbit" />
                    <x-text-input id="publish_city" name="publish_city" type="text" class="mt-1 block w-full" :value="old('publish_city')" placeholder="mis. Jakarta, Bandung..." />
                </div>

                <div>
                    <x-input-label for="publisher" value="Penerbit" />
                    <x-text-input id="publisher" name="publisher" type="text" class="mt-1 block w-full" :value="old('publisher')" placeholder="Nama penerbit..." />
                </div>

                <div>
                    <x-input-label for="year" value="Tahun Terbit" />
                    <x-text-input id="year" name="year" type="number" min="1000" max="2100" class="mt-1 block w-full" :value="old('year')" placeholder="mis. 2025" />
                </div>

                <div>
                    <x-input-label for="isbn" value="ISBN" />
                    <x-text-input id="isbn" name="isbn" type="text" class="mt-1 block w-full font-mono" :value="old('isbn')" placeholder="978..." />
                </div>

                <div>
                    <x-input-label for="initial_copies" value="Jumlah (Eksemplar Awal)" />
                    <x-text-input id="initial_copies" name="initial_copies" type="number" min="0" max="100" class="mt-1 block w-full" :value="old('initial_copies', 1)" />
                </div>

                <div>
                    <x-input-label for="source" value="Sumber" />
                    <input
                        id="source"
                        name="source"
                        type="text"
                        list="book-source-options"
                        value="{{ old('source', 'Pembelian') }}"
                        placeholder="mis. Pembelian, Hibah, Sumbangan..."
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    />
                    <datalist id="book-source-options">
                        @foreach ($sources as $src)
                            <option value="{{ $src }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <x-input-label for="price" value="Harga (Rp)" />
                    <x-text-input id="price" name="price" type="number" min="0" step="500" class="mt-1 block w-full" :value="old('price')" placeholder="mis. 105000" />
                </div>

                <div>
                    <x-input-label for="call_number" value="No. Klasifikasi / No. Panggil" />
                    <x-text-input id="call_number" name="call_number" type="text" class="mt-1 block w-full font-mono" :value="old('call_number')" placeholder="mis. 813" />
                </div>

                <div>
                    <x-input-label for="category_id" value="Kategori" />
                    <select id="category_id" name="category_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id') === $category->id)>
                                {{ $category->name }}{{ $category->is_reference ? ' (Referensi)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="shelf_id" value="Rak Penempatan Awal" />
                    <select id="shelf_id" name="shelf_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">-- Pilih Rak --</option>
                        @foreach ($shelves as $shelf)
                            <option value="{{ $shelf->id }}" @selected((int) old('shelf_id') === $shelf->id)>{{ $shelf->code }} — {{ $shelf->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-lg border border-slate-200 bg-slate-50/70 p-4">
                <div>
                    <x-input-label for="cover" value="Cover Buku (Unggah Gambar — JPG, PNG, WEBP maks. 2 MB)" />
                    <input
                        id="cover"
                        name="cover"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="mt-1 block w-full text-sm text-slate-600 file:mr-4 file:py-1.5 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100"
                    />
                    <x-input-error :messages="$errors->get('cover')" class="mt-1" />
                </div>

                <div>
                    <x-input-label for="cover_url" value="Atau URL Cover Eksternal (Opsional)" />
                    <x-text-input id="cover_url" name="cover_url" type="url" class="mt-1 block w-full bg-white" :value="old('cover_url')" placeholder="https://..." />
                    <x-input-error :messages="$errors->get('cover_url')" class="mt-1" />
                </div>
            </div>

            <div>
                <x-input-label for="description" value="Deskripsi (mis. Novel, Referensi, Sinopsis)" />
                <textarea id="description" name="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description') }}</textarea>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <x-primary-button>Simpan Buku</x-primary-button>
                <a href="{{ route('admin.books.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
</x-admin-layout>
