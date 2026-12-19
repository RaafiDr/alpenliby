<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Ubah Kategori Buku</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-6 max-w-xl">
        <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <x-input-label for="name" value="Nama Kategori" />
                <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $category->name)" required />
                <x-input-error class="mt-2" :messages="$errors->get('name')" />
            </div>

            <div class="flex items-center gap-2">
                <input id="is_reference" name="is_reference" type="checkbox" value="1" @checked(old('is_reference', $category->is_reference)) class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                <label for="is_reference" class="text-sm text-slate-700">Kategori Referensi (tidak boleh dibawa pulang)</label>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <x-primary-button>Perbarui</x-primary-button>
                <a href="{{ route('admin.categories.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
</x-admin-layout>
