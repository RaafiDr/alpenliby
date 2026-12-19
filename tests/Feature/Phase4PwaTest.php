<?php

use App\Models\User;

test('offline fallback page is publicly accessible', function () {
    $response = $this->get(route('offline'));

    $response->assertOk()
        ->assertSee('Anda sedang offline')
        ->assertSee('Coba lagi');
});

test('web app manifest declares installable metadata and icons', function () {
    $manifestPath = public_path('manifest.webmanifest');

    expect($manifestPath)->toBeReadableFile();

    $manifest = json_decode((string) file_get_contents($manifestPath), true, flags: JSON_THROW_ON_ERROR);
    $purposes = array_column($manifest['icons'], 'purpose');

    expect($manifest['start_url'])->toBe('/')
        ->and($manifest['display'])->toBe('standalone')
        ->and(array_column($manifest['icons'], 'sizes'))->toContain('192x192', '512x512')
        ->and($purposes)->toContain('maskable');
});

test('lookup desk is available to staff and forbidden for members', function () {
    $petugas = User::factory()->petugas()->create();
    $anggota = User::factory()->create();

    $this->actingAs($petugas)
        ->get(route('admin.lookup.index'))
        ->assertOk()
        ->assertSee('Cek Kode');

    $this->actingAs($anggota)
        ->get(route('admin.lookup.index'))
        ->assertForbidden();
});

test('circulation scan desks render the camera scan control', function () {
    $petugas = User::factory()->petugas()->create();

    $this->actingAs($petugas)
        ->get(route('admin.loans.create'))
        ->assertOk()
        ->assertSee('Kamera');

    $this->actingAs($petugas)
        ->get(route('admin.returns.create'))
        ->assertOk()
        ->assertSee('Kamera');
});
