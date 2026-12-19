<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\ActivityLog;
use App\Models\LibrarySetting;
use App\Services\BrandingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly BrandingService $brandingService,
    ) {}

    /**
     * Show the library settings and branding form.
     */
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'settings' => LibrarySetting::allWithDefaults(),
            'themes' => BrandingService::THEMES,
        ]);
    }

    /**
     * Update library operational rules and branding settings in storage.
     */
    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['recalc_due_on_holiday'] = $request->boolean('recalc_due_on_holiday') ? '1' : '0';

        $brandingTextKeys = ['library_name', 'library_subtitle', 'library_address', 'library_phone', 'library_theme_color'];

        foreach ($brandingTextKeys as $key) {
            if (array_key_exists($key, $validated)) {
                $value = trim((string) ($validated[$key] ?? ''));
                if ($key === 'library_name' && $value === '') {
                    $value = (string) config('library.branding.library_name', 'Alpenliby');
                }
                LibrarySetting::setValue($key, $value);
            }
        }

        $this->handleLogoUpdate($request);

        $operationalKeys = array_keys(config('library.defaults', []));
        foreach ($operationalKeys as $key) {
            if (array_key_exists($key, $validated)) {
                LibrarySetting::setValue($key, (string) $validated[$key]);
            }
        }

        $this->brandingService->clearCache();

        ActivityLog::record(
            'settings.updated',
            'Memperbarui pengaturan aturan dan identitas perpustakaan.',
        );

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Pengaturan dan identitas perpustakaan berhasil disimpan.');
    }

    /**
     * Store or remove the uploaded library logo on the public disk.
     */
    private function handleLogoUpdate(UpdateSettingsRequest $request): void
    {
        $currentLogo = (string) LibrarySetting::getValue('library_logo_path', '');
        $disk = Storage::disk('public');

        if ($request->boolean('remove_logo')) {
            if ($currentLogo !== '' && $disk->exists($currentLogo)) {
                $disk->delete($currentLogo);
            }

            LibrarySetting::setValue('library_logo_path', '');

            return;
        }

        if ($request->hasFile('logo')) {
            if ($currentLogo !== '' && $disk->exists($currentLogo)) {
                $disk->delete($currentLogo);
            }

            $storedPath = $request->file('logo')->store('branding', 'public');
            LibrarySetting::setValue('library_logo_path', $storedPath);
        }
    }
}
