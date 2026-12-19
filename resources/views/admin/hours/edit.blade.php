<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Jam Operasional Perpustakaan</h1>
    </x-slot>

    <div class="bg-white rounded-xl border border-slate-200 p-6 max-w-3xl">
        <form method="POST" action="{{ route('admin.hours.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Hari</th>
                            <th class="px-4 py-3">Tutup</th>
                            <th class="px-4 py-3">Jam Buka</th>
                            <th class="px-4 py-3">Jam Tutup</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($hours as $index => $row)
                            <tr x-data="{ closed: {{ old("hours.{$index}.is_closed", $row['is_closed']) ? 'true' : 'false' }} }">
                                <td class="px-4 py-3 font-medium text-slate-900">
                                    {{ $row['day_name'] }}
                                    <input type="hidden" name="hours[{{ $index }}][weekday]" value="{{ $row['weekday'] }}" />
                                </td>
                                <td class="px-4 py-3">
                                    <label class="inline-flex items-center gap-2">
                                        <input
                                            type="checkbox"
                                            name="hours[{{ $index }}][is_closed]"
                                            value="1"
                                            x-model="closed"
                                            class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                        />
                                        <span class="text-slate-600">Tutup</span>
                                    </label>
                                </td>
                                <td class="px-4 py-3">
                                    <input
                                        type="time"
                                        name="hours[{{ $index }}][open_time]"
                                        value="{{ old("hours.{$index}.open_time", $row['open_time']) }}"
                                        :disabled="closed"
                                        class="rounded-md border-gray-300 text-sm disabled:bg-slate-100 disabled:text-slate-400"
                                    />
                                </td>
                                <td class="px-4 py-3">
                                    <input
                                        type="time"
                                        name="hours[{{ $index }}][close_time]"
                                        value="{{ old("hours.{$index}.close_time", $row['close_time']) }}"
                                        :disabled="closed"
                                        class="rounded-md border-gray-300 text-sm disabled:bg-slate-100 disabled:text-slate-400"
                                    />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pt-2">
                <x-primary-button>Simpan Jam Operasional</x-primary-button>
            </div>
        </form>
    </div>
</x-admin-layout>
