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

        <button
            type="button"
            @click="toggleCamera()"
            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
            :class="{ 'border-indigo-300 bg-indigo-50 text-indigo-700': cameraOpen }"
            :aria-expanded="cameraOpen ? 'true' : 'false'"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8.5A2.5 2.5 0 0 1 5.5 6h1.2a1 1 0 0 0 .8-.4l.7-.94A1 1 0 0 1 9 4.3h6a1 1 0 0 1 .8.4l.7.93a1 1 0 0 0 .8.4h1.2A2.5 2.5 0 0 1 21 8.5v9A2.5 2.5 0 0 1 18.5 20h-13A2.5 2.5 0 0 1 3 17.5v-9Z" />
                <circle cx="12" cy="13" r="3.5" />
            </svg>
            <span x-text="cameraOpen ? 'Tutup' : 'Kamera'"></span>
        </button>

        {{ $actions ?? '' }}
    </div>

    <div
        x-show="cameraOpen"
        x-cloak
        class="space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-3"
    >
        <div
            id="{{ $inputId }}-camera"
            x-ref="reader"
            class="mx-auto w-full max-w-sm overflow-hidden rounded-lg bg-slate-900"
        ></div>
        <p x-show="starting" class="text-xs text-slate-500">Menyiapkan kamera…</p>
        <p x-show="error" x-text="error" class="text-xs text-rose-600"></p>
        <p x-show="!error && !starting" class="text-xs text-slate-500">
            Arahkan kamera ke barcode atau QR. Hasil scan langsung terisi ke kolom di atas.
        </p>
    </div>
</div>
