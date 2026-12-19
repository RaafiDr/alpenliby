<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Ubah Rak</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-6 max-w-xl">
        <form method="POST" action="{{ route('admin.shelves.update', $shelf) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <x-input-label for="code" value="Kode Rak" />
                <x-text-input id="code" name="code" type="text" class="mt-1 block w-full" :value="old('code', $shelf->code)" required />
                <x-input-error class="mt-2" :messages="$errors->get('code')" />
            </div>

            <div>
                <x-input-label for="name" value="Nama Rak" />
                <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $shelf->name)" />
            </div>

            <div>
                <x-input-label for="room" value="Ruangan / Lantai" />
                <x-text-input id="room" name="room" type="text" class="mt-1 block w-full" :value="old('room', $shelf->room)" />
            </div>

            <div>
                <x-input-label for="note" value="Catatan" />
                <x-text-input id="note" name="note" type="text" class="mt-1 block w-full" :value="old('note', $shelf->note)" />
            </div>

            <div class="flex items-center gap-2">
                <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $shelf->is_active)) class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                <label for="is_active" class="text-sm text-slate-700">Rak aktif</label>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <x-primary-button>Perbarui</x-primary-button>
                <a href="{{ route('admin.shelves.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
</x-admin-layout>
