<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Kesiapan Go-Live &amp; Backup</h1>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Checklist Kesiapan Sistem</h2>
                    <p class="text-xs text-slate-500">Status lingkungan lokal/staging dan syarat wajib mode produksi.</p>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $productionEvaluation['passed'] ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                    {{ $productionEvaluation['passed'] ? 'Siap Produksi' : 'Mode Pengembangan / Staging' }}
                </span>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($evaluation['checks'] as $check)
                    <div class="py-3 flex items-start justify-between gap-4 text-sm">
                        <div>
                            <div class="font-medium text-slate-900">{{ $check['label'] }}</div>
                            <div class="text-xs text-slate-500">{{ $check['detail'] }}</div>
                        </div>
                        <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $check['ok'] ? 'bg-emerald-50 text-emerald-700' : ($check['critical'] ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                            {{ $check['ok'] ? 'Lulus' : ($check['critical'] ? 'Perlu Perbaikan' : 'Opsional di Lokal') }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Backup Database</h2>
                <form method="POST" action="{{ route('admin.readiness.backup') }}">
                    @csrf
                    <x-primary-button type="submit">Backup Sekarang</x-primary-button>
                </form>
            </div>

            <div class="divide-y divide-slate-100 text-sm">
                @forelse ($evaluation['backups'] as $backup)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-mono text-xs text-slate-800">{{ $backup['name'] }}</div>
                            <div class="text-[11px] text-slate-500">{{ $backup['size_kb'] }} KB &bull; {{ $backup['modified_at'] }}</div>
                        </div>
                        <a href="{{ route('admin.readiness.download', $backup['name']) }}" class="text-xs font-medium text-indigo-600 hover:underline">
                            Unduh
                        </a>
                    </div>
                @empty
                    <p class="text-xs text-slate-500 py-3">Belum ada berkas backup di storage/app/backups.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-3">
        <h2 class="text-base font-semibold text-slate-900">Panduan Perintah Deployment &amp; Uji Paralel</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs text-slate-700">
            <div class="rounded-lg bg-slate-50 p-4 space-y-1.5 border border-slate-200">
                <div class="font-semibold text-slate-900">1. Simulasi &amp; Preflight</div>
                <div class="font-mono">php artisan db:seed --class=NationalHolidaySeeder</div>
                <div class="font-mono">php artisan library:simulate-week</div>
                <div class="font-mono">php artisan library:preflight --production</div>
            </div>
            <div class="rounded-lg bg-slate-50 p-4 space-y-1.5 border border-slate-200">
                <div class="font-semibold text-slate-900">2. Cache, Cron &amp; Queue Worker Produksi</div>
                <div class="font-mono">php artisan optimize &amp;&amp; npm run build</div>
                <div class="font-mono">* * * * * php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</div>
                <div class="font-mono">php artisan queue:work --tries=3 --sleep=3</div>
            </div>
        </div>
    </div>
</x-admin-layout>
