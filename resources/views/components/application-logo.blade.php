@if (! empty($branding['logo_url']))
    <img src="{{ $branding['logo_url'] }}" alt="{{ $branding['name'] }}" {{ $attributes->merge(['class' => 'object-contain rounded-lg']) }} />
@else
    <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes }}>
        <rect width="64" height="64" rx="14" fill="{{ $branding['theme_hex'] ?? '#4f46e5' }}" />
        <path d="M18 19C18 17.3431 19.3431 16 21 16H30C31.1046 16 32 16.8954 32 18V47C30.8 45.8 29 45 27 45H21C19.3431 45 18 43.6569 18 42V19Z" fill="white" fill-opacity="0.95" />
        <path d="M46 19C46 17.3431 44.6569 16 43 16H34C32.8954 16 32 16.8954 32 18V47C33.2 45.8 35 45 37 45H43C44.6569 45 46 43.6569 46 42V19Z" fill="white" fill-opacity="0.78" />
    </svg>
@endif
