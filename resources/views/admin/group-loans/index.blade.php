<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Peminjaman Kelompok</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Anggota Kelompok</h2>
                <p class="text-sm text-slate-500">Anggota dengan tipe kelompok dapat meminjam banyak eksemplar dalam satu transaksi.</p>
            </div>
            <a href="{{ route('admin.group-loans.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                Buka Layar Peminjaman Massal
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm divide-y divide-slate-200">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode</th>
                        <th class="px-4 py-3 text-left">Nama Kelompok</th>
                        <th class="px-4 py-3 text-left">Jenis</th>
                        <th class="px-4 py-3 text-left">Kelas / Tahun</th>
                        <th class="px-4 py-3 text-left">Penanggung Jawab</th>
                        <th class="px-4 py-3 text-right">Pinjaman Aktif</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($members as $member)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $member->member_code }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $member->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $member->memberType?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $member->class_name ?? '-' }}
                                @if ($member->academic_year)
                                    <span class="text-slate-400">/ {{ $member->academic_year }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $member->contact_person ?? '-' }}</td>
                            <td class="px-4 py-3 text-right">
                                {{ $member->activeLoanCount() }} / {{ $member->memberType?->max_loans ?? 0 }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.group-loans.create', ['member_id' => $member->id]) }}" class="text-indigo-600 hover:underline">
                                    Pinjamkan
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                                Belum ada anggota kelompok. Tandai anggota sebagai kelompok pada menu Anggota.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>
