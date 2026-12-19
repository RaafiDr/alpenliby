<?php

use App\Enums\Role;
use App\Models\LibrarySetting;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\User;
use App\Services\BrandingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Build a valid baseline settings payload for admin settings updates.
 *
 * @return array<string, mixed>
 */
function validSettingsPayload(array $overrides = []): array
{
    return array_merge([
        'library_name' => 'Alpenliby',
        'library_subtitle' => 'Perpustakaan Sekolah',
        'library_address' => '',
        'library_phone' => '',
        'library_theme_color' => 'indigo',
        'due_date_mode' => 'geser',
        'renew_base' => 'tanggal_perpanjang',
        'max_unpaid_fine' => 50000,
        'reservation_hold_days' => 2,
        'visit_dedupe_minutes' => 30,
        'late_strike_limit' => 3,
        'late_strike_window_days' => 30,
        'suspend_days' => 14,
        'recalc_due_on_holiday' => true,
        'notification_channel' => 'email',
    ], $overrides);
}

test('admin can update library branding and theme color across web views', function (): void {
    $admin = User::factory()->admin()->create();
    $anggota = User::factory()->create(['role' => Role::Anggota]);

    $response = $this->actingAs($admin)->put(route('admin.settings.update'), validSettingsPayload([
        'library_name' => 'Pustaka Nusantara',
        'library_subtitle' => 'SMA Negeri 1 Harapan',
        'library_address' => 'Jl. Pendidikan No. 10',
        'library_phone' => '021-5551234',
        'library_theme_color' => 'emerald',
    ]));

    $response->assertRedirect(route('admin.settings.edit'));
    expect(LibrarySetting::getValue('library_name'))->toBe('Pustaka Nusantara');
    expect(LibrarySetting::getValue('library_theme_color'))->toBe('emerald');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Pustaka Nusantara')
        ->assertSee('SMA Negeri 1 Harapan')
        ->assertSee('#059669');

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Pustaka Nusantara')
        ->assertSee('#059669');

    $this->actingAs($anggota)
        ->get(route('portal.dashboard'))
        ->assertOk()
        ->assertSee('Pustaka Nusantara')
        ->assertSee('#059669');
});

test('admin can upload serve and remove custom library logo and render member card pdf', function (): void {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $memberType = MemberType::factory()->create();
    $member = Member::factory()->create([
        'member_type_id' => $memberType->id,
    ]);

    $this->get(route('branding.logo'))->assertNotFound();

    $logo = UploadedFile::fake()->image('logo.png', 120, 120);

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), validSettingsPayload([
            'library_name' => 'Perpustakaan Cendekia',
            'library_subtitle' => 'SMP Bina Bangsa',
            'library_theme_color' => 'navy',
            'logo' => $logo,
        ]))
        ->assertRedirect(route('admin.settings.edit'));

    $logoPath = (string) LibrarySetting::getValue('library_logo_path');
    expect($logoPath)->not->toBe('');
    Storage::disk('public')->assertExists($logoPath);

    $branding = app(BrandingService::class)->get();
    expect($branding['logo_data_uri'])->toStartWith('data:image/png;base64,');

    $this->get(route('branding.logo'))->assertOk();

    $pdfResponse = $this->actingAs($admin)->get(route('admin.members.card-pdf', $member));
    $pdfResponse->assertOk();
    expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf');

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), validSettingsPayload([
            'library_name' => 'Perpustakaan Cendekia',
            'remove_logo' => '1',
        ]))
        ->assertRedirect(route('admin.settings.edit'));

    expect((string) LibrarySetting::getValue('library_logo_path'))->toBe('');
    Storage::disk('public')->assertMissing($logoPath);
    $this->get(route('branding.logo'))->assertNotFound();
});

test('non admin cannot update branding settings and invalid branding input is rejected', function (): void {
    $petugas = User::factory()->petugas()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($petugas)
        ->put(route('admin.settings.update'), validSettingsPayload(['library_name' => 'Unauthorized']))
        ->assertForbidden();

    $this->actingAs($admin)
        ->from(route('admin.settings.edit'))
        ->put(route('admin.settings.update'), validSettingsPayload([
            'library_theme_color' => 'invalid-color',
        ]))
        ->assertSessionHasErrors('library_theme_color');
});
