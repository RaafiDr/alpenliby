<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Jenis Anggota</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex justify-end">
            <a href="{{ route('admin.member-types.create') }}" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                + Tambah Jenis Anggota
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Prefix Kode</th>
                        <th class="px-4 py-3">Maks. Buku</th>
                        <th class="px-4 py-3">Durasi Pinjam</th>
                        <th class="px-4 py-3">Maks. Perpanjang</th>
                        <th class="px-4 py-3">Denda / Hari</th>
                        <th class="px-4 py-3">Masa Aktif</th>
                        <th class="px-4 py-3">Anggota</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($memberTypes as $type)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $type->name }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded bg-slate-100 font-mono text-xs font-semibold text-slate-800">
                                    {{ $type->resolvedCodePrefix() }}
                                </span>
                            </td>
                            <td class="px-4 py-3">{{ $type->max_loans }} buku</td>
                            <td class="px-4 py-3">{{ $type->loan_days }} hari</td>
                            <td class="px-4 py-3">{{ $type->max_renewals }} kali</td>
                            <td class="px-4 py-3">Rp{{ number_format((float) $type->fine_per_day, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">{{ $type->membership_months }} bulan</td>
                            <td class="px-4 py-3">{{ $type->members_count }}</td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <a href="{{ route('admin.member-types.edit', $type) }}" class="text-indigo-600 hover:text-indigo-800 font-medium">Ubah</a>
                                <form method="POST" action="{{ route('admin.member-types.destroy', $type) }}" class="inline" onsubmit="return confirm('Hapus jenis anggota ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:text-rose-800 font-medium">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-6 text-center text-slate-500">Belum ada jenis anggota.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
