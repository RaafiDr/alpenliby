<div
    x-data="{
        needRefresh: false,
        offlineReady: false,
        canInstall: false,
    }"
    @pwa:need-refresh.window="needRefresh = true"
    @pwa:offline-ready.window="offlineReady = true"
    @pwa:install-available.window="canInstall = true"
    @pwa:install-dismissed.window="canInstall = false"
    @pwa:installed.window="canInstall = false"
    class="pointer-events-none fixed inset-x-0 bottom-0 z-50 flex flex-col items-center gap-2 p-4 sm:items-end"
>
    <div
        x-show="needRefresh"
        x-cloak
        x-transition
        class="pointer-events-auto flex w-full max-w-md flex-col gap-3 rounded-xl border border-indigo-200 bg-white p-4 shadow-lg sm:flex-row sm:items-center sm:justify-between"
    >
        <div>
            <p class="text-sm font-semibold text-slate-900">Versi baru tersedia</p>
            <p class="text-xs text-slate-600">Muat ulang untuk memakai pembaruan terbaru.</p>
        </div>
        <div class="flex shrink-0 items-center gap-2">
            <button
                type="button"
                @click="$dispatch('pwa:update')"
                class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700"
            >
                Muat ulang
            </button>
            <button
                type="button"
                @click="needRefresh = false"
                class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
            >
                Nanti
            </button>
        </div>
    </div>

    <div
        x-show="offlineReady"
        x-cloak
        x-transition
        class="pointer-events-auto flex w-full max-w-md items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-white p-4 shadow-lg"
    >
        <div>
            <p class="text-sm font-semibold text-slate-900">Aplikasi siap offline</p>
            <p class="text-xs text-slate-600">Aset dan halaman offline sudah tersimpan di perangkat ini.</p>
        </div>
        <button
            type="button"
            @click="offlineReady = false"
            class="shrink-0 rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
        >
            Tutup
        </button>
    </div>

    <button
        x-show="canInstall"
        x-cloak
        x-transition
        type="button"
        @click="$dispatch('pwa:install')"
        class="pointer-events-auto inline-flex items-center gap-2 rounded-full bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-lg hover:bg-slate-800"
    >
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v11m0 0 4-4m-4 4-4-4M5 20h14" />
        </svg>
        Pasang aplikasi
    </button>
</div>
