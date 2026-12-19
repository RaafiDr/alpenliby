<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Pendaftaran Anggota Baru</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-6 max-w-3xl">
        <form method="POST" action="{{ route('admin.members.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="name" value="Nama Lengkap / Nama Kelompok" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus />
                </div>

                <div>
                    <x-input-label for="member_type_id" value="Jenis Anggota" />
                    <select id="member_type_id" name="member_type_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                        @foreach ($memberTypes as $type)
                            <option value="{{ $type->id }}" @selected((int) old('member_type_id') === $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="id_number" value="NIK / NIS / NIM" />
                    <x-text-input id="id_number" name="id_number" type="text" class="mt-1 block w-full" :value="old('id_number')" />
                </div>

                <div>
                    <x-input-label for="phone" value="Telepon / WhatsApp" />
                    <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone')" />
                </div>

                <div>
                    <x-input-label for="email" value="Email" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" />
                </div>

                <div>
                    <x-input-label for="status" value="Status" />
                    <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected(old('status', 'aktif') === $statusOption->value)>{{ $statusOption->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="joined_at" value="Tanggal Daftar" />
                    <x-text-input id="joined_at" name="joined_at" type="date" class="mt-1 block w-full" :value="old('joined_at', today()->toDateString())" required />
                </div>

                <div>
                    <x-input-label for="expired_at" value="Berlaku Hingga" />
                    <x-text-input id="expired_at" name="expired_at" type="date" class="mt-1 block w-full" :value="old('expired_at', today()->addYear()->toDateString())" required />
                </div>

                <div>
                    <x-input-label for="class_name" value="Kelas / Jurusan / Prodi" />
                    <x-text-input id="class_name" name="class_name" type="text" class="mt-1 block w-full" :value="old('class_name')" />
                </div>

                <div>
                    <x-input-label for="academic_year" value="Tahun Ajaran (mis. 2026/2027)" />
                    <x-text-input id="academic_year" name="academic_year" type="text" class="mt-1 block w-full" :value="old('academic_year')" />
                </div>

                <div>
                    <x-input-label for="user_id" value="Tautkan Akun Portal (Opsional)" />
                    <select id="user_id" name="user_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">-- Tidak ditautkan --</option>
                        @foreach ($portalUsers as $portalUser)
                            <option value="{{ $portalUser->id }}" @selected((int) old('user_id') === $portalUser->id)>{{ $portalUser->name }} ({{ $portalUser->email }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="contact_person" value="Penanggung Jawab (jika kelompok)" />
                    <x-text-input id="contact_person" name="contact_person" type="text" class="mt-1 block w-full" :value="old('contact_person')" />
                </div>
            </div>

            <div>
                <x-input-label for="photo" value="Foto Anggota (Opsional — JPG, PNG, WEBP maks. 2 MB)" />
                <input
                    id="photo"
                    name="photo"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="mt-1 block w-full text-sm text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100"
                />
                <x-input-error :messages="$errors->get('photo')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="address" value="Alamat" />
                <textarea id="address" name="address" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('address') }}</textarea>
            </div>

            <div class="flex items-center gap-2">
                <input id="is_group" name="is_group" type="checkbox" value="1" @checked(old('is_group')) class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                <label for="is_group" class="text-sm text-slate-700">Anggota kelompok / kelas (peminjaman massal)</label>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <x-primary-button>Simpan Anggota</x-primary-button>
                <a href="{{ route('admin.members.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>
</x-admin-layout>
