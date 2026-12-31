<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Tambah Jenis Anggota</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-6 max-w-2xl">
        <form method="POST" action="{{ route('admin.member-types.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <x-input-label for="name" value="Nama Jenis Anggota" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus />
                    <x-input-error class="mt-2" :messages="$errors->get('name')" />
                </div>
                <div>
                    <x-input-label for="code_prefix" value="Prefix Kode (mis. SW, GR, KR)" />
                    <x-text-input id="code_prefix" name="code_prefix" type="text" maxlength="10" class="mt-1 block w-full uppercase font-mono" :value="old('code_prefix', 'AG')" required />
                    <x-input-error class="mt-2" :messages="$errors->get('code_prefix')" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="max_loans" value="Maks. Buku Dipinjam" />
                    <x-text-input id="max_loans" name="max_loans" type="number" min="1" class="mt-1 block w-full" :value="old('max_loans', 3)" required />
                </div>
                <div>
                    <x-input-label for="loan_days" value="Durasi Pinjam (Hari)" />
                    <x-text-input id="loan_days" name="loan_days" type="number" min="1" class="mt-1 block w-full" :value="old('loan_days', 7)" required />
                </div>
                <div>
                    <x-input-label for="max_renewals" value="Maks. Perpanjangan" />
                    <x-text-input id="max_renewals" name="max_renewals" type="number" min="0" class="mt-1 block w-full" :value="old('max_renewals', 1)" required />
                </div>
                <div>
                    <x-input-label for="fine_per_day" value="Tarif Denda / Hari (Rp)" />
                    <x-text-input id="fine_per_day" name="fine_per_day" type="number" min="0" step="100" class="mt-1 block w-full" :value="old('fine_per_day', 1000)" required />
                </div>
                <div>
                    <x-input-label for="membership_months" value="Masa Berlaku Kartu (Bulan)" />
                    <x-text-input id="membership_months" name="membership_months" type="number" min="1" class="mt-1 block w-full" :value="old('membership_months', 12)" required />
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <x-primary-button>Simpan</x-primary-button>
                <a href="{{ route('admin.member-types.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
</x-admin-layout>
