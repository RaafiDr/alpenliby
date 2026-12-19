<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Daftar Anggota</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <form method="GET" action="{{ route('admin.members.index') }}" class="flex flex-wrap items-center gap-2">
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Cari nama, kode, NIK/NIS..."
                    class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
                <select name="member_type_id" class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Semua Jenis</option>
                    @foreach ($memberTypes as $type)
                        <option value="{{ $type->id }}" @selected($selectedMemberTypeId === $type->id)>{{ $type->name }}</option>
                    @endforeach
                </select>
                <select name="status" class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected($selectedStatus === $statusOption->value)>{{ $statusOption->label() }}</option>
                    @endforeach
                </select>
                <x-secondary-button type="submit">Filter</x-secondary-button>
            </form>

            <a href="{{ route('admin.members.create') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700">
                + Daftar Anggota
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Berlaku Hingga</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($members as $member)
                        <tr>
                            <td class="px-4 py-3 font-mono font-semibold text-slate-900">{{ $member->member_code }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($member->photoDisplayUrl())
                                        <img
                                            src="{{ $member->photoDisplayUrl() }}"
                                            alt="{{ $member->name }}"
                                            class="h-9 w-9 rounded-full object-cover border border-slate-200 shrink-0"
                                        />
                                    @else
                                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-sky-100 text-sky-700 text-xs font-bold shrink-0">
                                            {{ $member->initials() }}
                                        </span>
                                    @endif
                                    <div>
                                        <a href="{{ route('admin.members.show', $member) }}" class="font-medium text-indigo-600 hover:text-indigo-800">
                                            {{ $member->name }}
                                        </a>
                                        @if ($member->is_group)
                                            <span class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded text-[11px] bg-slate-100 text-slate-700">Kelompok</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $member->memberType?->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $member->expired_at?->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $member->status?->value === 'aktif' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $member->status?->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <a href="{{ route('admin.members.show', $member) }}" class="text-slate-600 hover:text-slate-900 font-medium">Detail</a>
                                <a href="{{ route('admin.members.edit', $member) }}" class="text-indigo-600 hover:text-indigo-800 font-medium">Ubah</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada data anggota.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $members->links() }}
        </div>
    </div>
</x-admin-layout>
