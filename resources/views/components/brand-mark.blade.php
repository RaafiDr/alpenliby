@props(['size' => 'h-8 w-8'])

@if (! empty($branding['logo_url']))
    <img
        src="{{ $branding['logo_url'] }}"
        alt="{{ $branding['name'] }}"
        {{ $attributes->merge(['class' => "{$size} rounded-lg object-contain bg-white p-0.5"]) }}
    />
@else
    <span
        {{ $attributes->merge(['class' => "inline-flex {$size} items-center justify-center rounded-lg text-white text-sm font-bold shrink-0"]) }}
        style="background-color: {{ $branding['theme_hex'] ?? '#4f46e5' }};"
    >
        {{ $branding['initials'] ?? 'AL' }}
    </span>
@endif
