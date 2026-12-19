<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Antrean Reservasi</h1>
    </x-slot>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <h2 class="text-base font-semibold text-slate-900">Buat Reservasi Baru</h2>
            <p class="text-xs text-slate-500">
                Reservasi hanya dapat dibuat jika seluruh eksemplar aktif judul tersebut sedang dipinjam atau ditahan.
            </p>

            <form method="POST" action="{{ route('admin.reservations.store') }}" class="space-y-4">
                @csrf
                <div>
                    <x-input-label for="member_code" value="Kode Kartu / QR Anggota" />
                    <x-text-input id="member_code" name="member_code" type="text" class="mt-1 block w-full" :value="old('member_code')" required placeholder="AG-2026-00001" />
                </div>
                <div>
                    <x-input-label for="book_id" value="Judul Buku (tanpa eksemplar tersedia)" />
                    <select id="book_id" name="book_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                        <option value="">— Pilih judul —</option>
                        @foreach ($books as $book)
                            <option value="{{ $book->id }}" @selected((int) old('book_id') === $book->id)>
                                {{ $book->title }} ({{ $book->copies_count }} eksemplar)
                            </option>
                        @endforeach
                    </select>
                    @if ($books->isEmpty())
                        <p class="mt-1 text-xs text-amber-600">Tidak ada judul yang seluruh eksemplarnya sedang tidak tersedia.</p>
                    @endif
                </div>
                <x-primary-button class="w-full justify-center">Simpan Reservasi</x-primary-button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-900">Daftar Antrean</h2>
                <form method="GET" action="{{ route('admin.reservations.index') }}" class="flex items-center gap-2">
                    <select name="status" class="rounded-lg border-slate-300 text-sm">
                        <option value="active" @selected($selectedStatus === 'active')>Aktif (Antre & Siap Diambil)</option>
                        <option value="all" @selected($selectedStatus === 'all')>Semua Status</option>
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected($selectedStatus === $statusOption->value)>{{ $statusOption->label() }}</option>
                        @endforeach
                    </select>
                    <x-secondary-button type="submit">Filter</x-secondary-button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Antrean</th>
                            <th class="px-4 py-3">Anggota</th>
                            <th class="px-4 py-3">Judul</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Batas Ambil</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($reservations as $reservation)
                            <tr>
                                <td class="px-4 py-3 text-slate-500">#{{ $reservation->id }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $reservation->member?->name }}</div>
                                    <div class="text-xs font-mono text-slate-500">{{ $reservation->member?->member_code }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-slate-900">{{ $reservation->book?->title }}</div>
                                    @if ($reservation->copy)
                                        <div class="text-xs font-mono text-slate-500">{{ $reservation->copy->barcode }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $reservation->status?->value === 'siap_diambil' ? 'bg-emerald-50 text-emerald-700' : ($reservation->status?->value === 'antre' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                                        {{ $reservation->status?->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $reservation->hold_until?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        @if ($reservation->isReady())
                                            <form method="POST" action="{{ route('admin.reservations.pickup', $reservation) }}">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-medium hover:bg-indigo-700">Ambil / Pinjamkan</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.reservations.expire', $reservation) }}" onsubmit="return confirm('Tandai reservasi ini hangus?')">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-amber-300 text-amber-700 text-xs font-medium hover:bg-amber-50">Hanguskan</button>
                                            </form>
                                        @endif
                                        @if ($reservation->status?->isActive())
                                            <form method="POST" action="{{ route('admin.reservations.cancel', $reservation) }}" onsubmit="return confirm('Batalkan reservasi ini?')">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-300 text-rose-600 text-xs font-medium hover:bg-rose-50">Batalkan</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada reservasi pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $reservations->links() }}</div>
        </div>
    </div>
</x-admin-layout>
