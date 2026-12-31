<?php

namespace App\Services;

use App\Models\LibrarySetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BrandingService
{
    public const CACHE_KEY = 'library:branding';

    /**
     * Curated primary theme presets selectable from Admin Settings.
     *
     * @var array<string, array{label: string, hex: string, hover_hex: string, soft_hex: string, text_hex: string}>
     */
    public const THEMES = [
        'blue' => [
            'label' => 'Biru Al-Azhar',
            'hex' => '#0284c7',
            'hover_hex' => '#0369a1',
            'soft_hex' => '#e0f2fe',
            'text_hex' => '#075985',
        ],
        'indigo' => [
            'label' => 'Indigo Modern',
            'hex' => '#4f46e5',
            'hover_hex' => '#4338ca',
            'soft_hex' => '#eef2ff',
            'text_hex' => '#3730a3',
        ],
        'navy' => [
            'label' => 'Biru Navy Akademik',
            'hex' => '#1e40af',
            'hover_hex' => '#1e3a8a',
            'soft_hex' => '#eff6ff',
            'text_hex' => '#1e3a8a',
        ],
        'emerald' => [
            'label' => 'Hijau Emerald Sekolah',
            'hex' => '#059669',
            'hover_hex' => '#047857',
            'soft_hex' => '#ecfdf5',
            'text_hex' => '#065f46',
        ],
        'teal' => [
            'label' => 'Teal Segar',
            'hex' => '#0d9488',
            'hover_hex' => '#0f766e',
            'soft_hex' => '#f0fdfa',
            'text_hex' => '#115e59',
        ],
        'rose' => [
            'label' => 'Marun Hangat',
            'hex' => '#be123c',
            'hover_hex' => '#9f1239',
            'soft_hex' => '#fff1f2',
            'text_hex' => '#881337',
        ],
    ];

    /**
     * Retrieve the resolved branding configuration for layouts, portal, and PDFs.
     *
     * @return array{
     *     name: string,
     *     initials: string,
     *     subtitle: string,
     *     address: string,
     *     phone: string,
     *     theme: string,
     *     theme_hex: string,
     *     theme_hover_hex: string,
     *     theme_soft_hex: string,
     *     theme_text_hex: string,
     *     logo_path: string,
     *     logo_url: ?string,
     *     logo_data_uri: ?string
     * }
     */
    public function get(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addHours(6), function (): array {
            /** @var array<string, string> $defaults */
            $defaults = config('library.branding', []);
            $stored = $this->readStoredValues();

            $name = trim((string) ($stored['library_name'] ?? $defaults['library_name'] ?? config('app.name', 'Alpenliby')));
            if ($name === '') {
                $name = 'Alpenliby';
            }

            $themeKey = (string) ($stored['library_theme_color'] ?? $defaults['library_theme_color'] ?? 'indigo');
            $theme = self::THEMES[$themeKey] ?? self::THEMES['indigo'];
            if (! isset(self::THEMES[$themeKey])) {
                $themeKey = 'indigo';
            }

            $logoPath = trim((string) ($stored['library_logo_path'] ?? $defaults['library_logo_path'] ?? ''));
            $logoDataUri = $this->buildLogoDataUri($logoPath);
            $logoUrl = $logoDataUri !== null ? route('branding.logo', ['v' => md5($logoPath)], false) : null;

            return [
                'name' => $name,
                'initials' => $this->makeInitials($name),
                'subtitle' => trim((string) ($stored['library_subtitle'] ?? $defaults['library_subtitle'] ?? 'Perpustakaan Sekolah')),
                'address' => trim((string) ($stored['library_address'] ?? $defaults['library_address'] ?? '')),
                'phone' => trim((string) ($stored['library_phone'] ?? $defaults['library_phone'] ?? '')),
                'theme' => $themeKey,
                'theme_hex' => $theme['hex'],
                'theme_hover_hex' => $theme['hover_hex'],
                'theme_soft_hex' => $theme['soft_hex'],
                'theme_text_hex' => $theme['text_hex'],
                'logo_path' => $logoPath,
                'logo_url' => $logoUrl,
                'logo_data_uri' => $logoDataUri,
            ];
        });
    }

    /**
     * Clear the cached branding payload.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Read branding keys from library_settings safely even before migrations run.
     *
     * @return array<string, string>
     */
    private function readStoredValues(): array
    {
        try {
            if (! Schema::hasTable('library_settings')) {
                return [];
            }

            return LibrarySetting::query()
                ->whereIn('key_name', array_keys(config('library.branding', [])))
                ->pluck('value', 'key_name')
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Build a base64 data URI from the uploaded logo file so DomPDF and browsers render reliably.
     */
    private function buildLogoDataUri(string $logoPath): ?string
    {
        if ($logoPath === '') {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($logoPath)) {
            return null;
        }

        $extension = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            default => null,
        };

        if ($mime === null) {
            return null;
        }

        $contents = $disk->get($logoPath);

        return $contents !== null ? "data:{$mime};base64,".base64_encode($contents) : null;
    }

    /**
     * Generate 1-2 uppercase initials from the library name.
     */
    private function makeInitials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $initials = collect($words)
            ->filter(fn (string $word): bool => $word !== '')
            ->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');

        if ($initials === '') {
            return 'AL';
        }

        return mb_strlen($initials) === 1
            ? mb_strtoupper(mb_substr($name, 0, 2))
            : $initials;
    }
}
