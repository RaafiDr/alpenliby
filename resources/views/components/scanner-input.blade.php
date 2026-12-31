@props([
    'name',
    'id' => null,
    'label' => null,
    'placeholder' => '',
    'autoSubmit' => false,
])

@php($inputId = $id ?? $name)

<div
    x-data="scannerInput({ inputId: @js($inputId), autoSubmit: @js((bool) $autoSubmit) })"
    class="space-y-2"
>
    @if ($label !== null)
        <label for="{{ $inputId }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
    @endif

    <div class="flex flex-col gap-2 sm:flex-row">
        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            x-ref="input"
            autocomplete="off"
            placeholder="{{ $placeholder }}"
            {{ $attributes->merge(['class' => 'min-w-0 flex-1 rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500']) }}
        />

        <div class="flex items-center gap-2 shrink-0">
            <button
                type="button"
                @click="toggleCamera()"
                class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                :class="{ 'border-indigo-300 bg-indigo-50 text-indigo-700': cameraOpen }"
                :aria-expanded="cameraOpen ? 'true' : 'false'"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8.5A2.5 2.5 0 0 1 5.5 6h1.2a1 1 0 0 0 .8-.4l.7-.94A1 1 0 0 1 9 4.3h6a1 1 0 0 1 .8.4l.7.93a1 1 0 0 0 .8.4h1.2A2.5 2.5 0 0 1 21 8.5v9A2.5 2.5 0 0 1 18.5 20h-13A2.5 2.5 0 0 1 3 17.5v-9Z" />
                    <circle cx="12" cy="13" r="3.5" />
                </svg>
                <span x-text="cameraOpen ? 'Tutup' : 'Kamera'"></span>
            </button>

            <label
                class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 cursor-pointer"
                title="Ambil foto atau pilih gambar QR/barcode (tetap bekerja tanpa HTTPS)"
            >
                <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span x-text="scanningFile ? 'Membaca...' : 'Foto QR'"></span>
                <input
                    type="file"
                    accept="image/*"
                    capture="environment"
                    class="sr-only"
                    @change="scanImageFile($event)"
                />
            </label>
        </div>

        {{ $actions ?? '' }}
    </div>

    <div id="{{ $inputId }}-file-reader" class="hidden" aria-hidden="true"></div>

    <div
        x-show="cameraOpen || error !== ''"
        x-cloak
        class="space-y-2.5 rounded-lg border border-slate-200 bg-slate-50 p-3"
    >
        <div
            x-show="cameraOpen && !insecureContext"
            id="{{ $inputId }}-camera"
            x-ref="reader"
            class="mx-auto w-full max-w-sm overflow-hidden rounded-lg bg-slate-900"
        ></div>

        <p x-show="starting" class="text-xs text-slate-500">Menyiapkan kamera…</p>
        <p x-show="error !== ''" x-text="error" class="text-xs font-medium text-rose-600"></p>

        <div x-show="insecureContext" x-cloak class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-900 space-y-1.5">
            <div class="font-bold">Cara mengaktifkan Kamera Live di Chrome/Edge komputer ini (1x saja):</div>
            <ol class="list-decimal list-inside space-y-0.5 text-amber-800">
                <li>Buka tab baru: <code class="px-1 py-0.5 rounded bg-white border border-amber-200 font-mono">chrome://flags/#unsafely-treat-insecure-origin-as-secure</code></li>
                <li>
                    Tempel alamat ini:
                    <code class="px-1 py-0.5 rounded bg-white border border-amber-200 font-mono" x-text="originUrl"></code>
                    <button type="button" @click="copyOrigin()" class="ml-1 underline font-semibold text-amber-950 cursor-pointer" x-text="copiedOrigin ? 'Tersalin!' : 'Salin'"></button>
                </li>
                <li>Ubah ke <strong>Enabled</strong> lalu klik <strong>Relaunch</strong>.</li>
            </ol>
            <div class="text-amber-800">Atau gunakan tombol <strong>Foto QR</strong> di atas (langsung bisa tanpa HTTPS).</div>
        </div>

        <p x-show="cameraOpen && !error && !starting" class="text-xs text-slate-500">
            Arahkan kamera ke barcode atau QR. Hasil scan langsung terisi ke kolom di atas.
        </p>
    </div>
</div>
