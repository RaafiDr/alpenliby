<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Sanksi Anggota</h1>
    </x-slot>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <form method="GET" action="{{ route('admin.sanctions.index') }}" class="flex flex-wrap items-center gap-2">
                <select name="status" class="rounded-lg border-slate-300 text-sm">
                    <option value="all" @selected($selectedStatus === 'all')>Semua Status</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected($selectedStatus === $statusOption->value)>{{ $statusOption->label() }}</option>
                    @endforeach
                </select>
                <select name="type" class="rounded-lg border-slate-300 text-sm">
                    <option value="">Semua Jenis</option>
                    @foreach ($types as $typeOption)
                        <option value="{{ $typeOption->value }}" @selected($selectedType === $typeOption->value)>{{ $typeOption->label() }}</option>
                    @endforeach
                </select>
                <x-secondary-button type="submit">Filter</x-secondary-button>
            </form>

            <a href="{{ route('admin.sanctions.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Reset filter</a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Anggota</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3">Alasan</th>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($sanctions as $sanction)
                        <tr>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.members.show', $sanction->member_id) }}" class="font-medium text-indigo-600 hover:text-indigo-800">
                                    {{ $sanction->member?->name }}
                                </a>
                                <div class="text-xs font-mono text-slate-500">{{ $sanction->member?->member_code }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $sanction->type?->value === 'suspend' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $sanction->type?->label() }}
                                </span>
                                @if ($sanction->auto_generated)
                                    <span class="block text-[11px] text-slate-400 mt-1">Otomatis</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600 max-w-xs">{{ $sanction->reason }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $sanction->start_date?->format('d/m/Y') }}
                                @if ($sanction->end_date)
                                    <span class="text-slate-400">s.d.</span> {{ $sanction->end_date->format('d/m/Y') }}
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $sanction->status?->label() }}</td>
                            <td class="px-4 py-3">
                                @if ($sanction->status?->value === 'aktif')
                                    <form method="POST" action="{{ route('admin.sanctions.revoke', $sanction) }}" class="flex items-center justify-end gap-2">
                                        @csrf
                                        <input type="text" name="reason" required maxlength="250" placeholder="Alasan pencabutan" class="w-40 rounded-lg border-slate-300 text-xs focus:border-indigo-500 focus:ring-indigo-500" />
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-300 text-rose-600 text-xs font-medium hover:bg-rose-50">Cabut</button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada sanksi pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $sanctions->links() }}</div>
    </div>
</x-admin-layout>
