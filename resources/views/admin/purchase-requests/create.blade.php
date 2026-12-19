<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Usulan Pengadaan Buku</h1>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Form Usulan Buku</h2>
                <p class="text-sm text-slate-500">Sistem akan memperingatkan jika judul atau ISBN sudah ada di katalog.</p>
            </div>

            <form method="POST" action="{{ route('admin.purchase-requests.store') }}" class="space-y-4">
                @csrf

                <div>
                    <x-input-label for="member_code" value="Kode Anggota Pengusul (opsional)" />
                    <x-text-input id="member_code" name="member_code" type="text" class="mt-1 block w-full" :value="old('member_code', $selectedMember?->member_code)" placeholder="Scan / ketik kode anggota" />
                </div>

                <div>
                    <x-input-label for="title" value="Judul Buku" />
                    <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" :value="old('title')" required />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                        <x-input-label for="reason" value="Alasan / Catatan" />
                        <x-text-input id="reason" name="reason" type="text" class="mt-1 block w-full" :value="old('reason')" />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('admin.purchase-requests.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
                    <x-primary-button>Simpan Usulan</x-primary-button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-3">
            <h2 class="text-base font-semibold text-slate-900">Alur Status</h2>
            <p class="text-sm text-slate-600">Baru &rarr; Dipertimbangkan &rarr; Disetujui &rarr; Dibeli, atau Ditolak dengan catatan alasan.</p>
            <p class="text-sm text-slate-500">Setelah buku dibeli dan didaftarkan di katalog, tautkan usulan ke buku tersebut agar pengusul mendapat notifikasi.</p>
        </div>
    </div>
</x-admin-layout>
