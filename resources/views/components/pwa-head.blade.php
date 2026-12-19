<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="theme-color" content="{{ $branding['theme_hex'] ?? '#4f46e5' }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ $branding['name'] ?? config('app.name', 'Alpenliby') }}">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
<link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}">
<style>
    :root {
        --brand-primary: {{ $branding['theme_hex'] ?? '#4f46e5' }};
        --brand-primary-hover: {{ $branding['theme_hover_hex'] ?? '#4338ca' }};
        --brand-primary-soft: {{ $branding['theme_soft_hex'] ?? '#eef2ff' }};
        --brand-primary-text: {{ $branding['theme_text_hex'] ?? '#3730a3' }};
    }
    .brand-bg { background-color: var(--brand-primary) !important; }
    .brand-bg:hover { background-color: var(--brand-primary-hover) !important; }
    .brand-text { color: var(--brand-primary) !important; }
    .brand-soft-badge { background-color: var(--brand-primary-soft); color: var(--brand-primary-text); }
</style>
