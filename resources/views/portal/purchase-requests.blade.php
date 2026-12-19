<x-app-layout>
    <x-slot name="header">
        <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">
            Usulan Pengadaan Buku
        </h1>
    </x-slot>

    <div class="space-y-5">
            @include('portal._alerts')

            @if ($member === null)
                <div class="bg-white rounded-xl border border-amber-200 p-6 text-sm text-amber-800">
                    Akun portal Anda belum ditautkan ke data anggota perpustakaan.
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="bg-white rounded-xl border border-gray-200 p-6">
                        <h3 class="text-base font-semibold text-gray-900 mb-4">Ajukan Usulan Buku Baru</h3>
                        <form method="POST" action="{{ route('portal.purchase-requests.store') }}" class="space-y-3">
                            @csrf
                            <div>
                                <x-input-label for="title" value="Judul Buku" />
                                <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title')" required />
                            </div>
                            <div>
                                <x-input-label for="author" value="Pengarang" />
                                <x-text-input id="author" name="author" type="text" class="mt-1 block w-full" :value="old('author')" />
                            </div>
                            <div>
                                <x-input-label for="publisher" value="Penerbit" />
                                <x-text-input id="publisher" name="publisher" type="text" class="mt-1 block w-full" :value="old('publisher')" />
                            </div>
                            <div>
                                <x-input-label for="isbn" value="ISBN" />
                                <x-text-input id="isbn" name="isbn" type="text" class="mt-1 block w-full" :value="old('isbn')" />
                            </div>
                            <div>
                                <x-input-label for="reason" value="Alasan Usulan" />
                                <x-text-input id="reason" name="reason" type="text" class="mt-1 block w-full" :value="old('reason')" />
                            </div>
                            <x-primary-button class="w-full justify-center">Kirim Usulan</x-primary-button>
                        </form>
                    </div>

                    <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                        <h3 class="text-base font-semibold text-gray-900">Riwayat Usulan Saya</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    <tr>
                                        <th class="px-4 py-3">Judul</th>
                                        <th class="px-4 py-3">Tanggal</th>
                                        <th class="px-4 py-3">Status</th>
                                        <th class="px-4 py-3">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse ($requests as $req)
                                        <tr>
                                            <td class="px-4 py-3">
                                                <div class="font-medium text-gray-900">{{ $req->title }}</div>
                                                <div class="text-xs text-gray-500">{{ $req->author ?: '-' }}</div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">{{ $req->requested_at?->format('d/m/Y') }}</td>
                                            <td class="px-4 py-3">{{ $req->status?->label() }}</td>
                                            <td class="px-4 py-3 text-xs text-gray-600">{{ $req->note ?: ($req->book ? 'Tersedia: '.$req->book->title : '-') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-4 py-6 text-center text-gray-500">Anda belum pernah mengirim usulan buku.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
    </div>
</x-app-layout>
