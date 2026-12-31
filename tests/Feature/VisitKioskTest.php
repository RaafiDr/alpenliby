<?php

use App\Enums\VisitMethod;
use App\Enums\VisitPurpose;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\Visit;

test('standalone student visit kiosk renders without authentication', function (): void {
    $this->get(route('kiosk.visits.index'))
        ->assertOk()
        ->assertSee('Absensi Kunjungan Mandiri Siswa')
        ->assertSee('Pindai QR Kartu / Ketik Nama Anggota')
        ->assertSee('Kehadiran Hari Ini');
});

test('students can search member names from one or two characters without exposing private data', function (): void {
    $memberType = MemberType::factory()->create(['name' => 'Siswa']);
    $aira = Member::factory()->create([
        'member_type_id' => $memberType->id,
        'name' => 'Aira Fitri Ramadhani',
        'id_number' => '262710001',
        'email' => 'aira.private@example.com',
        'phone' => '081999111222',
        'class_name' => 'X.1',
        'member_code' => 'AG-2026-00001',
    ]);
    Member::factory()->create([
        'member_type_id' => $memberType->id,
        'name' => 'Bara Yose Akbar',
        'class_name' => 'X.1',
    ]);

    $singleChar = $this->getJson(route('kiosk.visits.search', ['q' => 'Ai']));
    $singleChar->assertOk()
        ->assertJsonCount(1)
        ->assertJsonFragment([
            'id' => $aira->id,
            'name' => 'Aira Fitri Ramadhani',
            'class_name' => 'X.1',
        ])
        ->assertJsonMissing(['id_number' => '262710001'])
        ->assertJsonMissing(['email' => 'aira.private@example.com'])
        ->assertJsonMissing(['member_code' => 'AG-2026-00001']);
});

test('students can self check in by selecting name or scanning qr token and are deduplicated', function (): void {
    $memberType = MemberType::factory()->create(['name' => 'Siswa']);
    $member = Member::factory()->create([
        'member_type_id' => $memberType->id,
        'name' => 'Siti Aisyah',
        'id_number' => '262710055',
        'email' => 'siti.rahasia@example.com',
        'phone' => '081999111222',
        'class_name' => 'X.2',
        'member_code' => 'AG-2026-00055',
        'qr_token' => 'kioskqr55abc',
    ]);

    // Typing NIS manually should NOT match anymore
    $this->from(route('kiosk.visits.index'))
        ->post(route('kiosk.visits.store'), [
            'code' => '262710055',
            'purpose' => VisitPurpose::Baca->value,
        ])
        ->assertSessionHasErrors('code');

    // Selecting member from live name autocomplete checks in cleanly
    $this->post(route('kiosk.visits.store'), [
        'member_id' => $member->id,
        'code' => 'Siti Aisyah',
        'purpose' => VisitPurpose::Baca->value,
    ])->assertRedirect(route('kiosk.visits.index'));

    $visit = Visit::query()->where('member_id', $member->id)->first();
    expect($visit)->not->toBeNull()
        ->and($visit->purpose)->toBe(VisitPurpose::Baca)
        ->and($visit->method)->toBe(VisitMethod::Manual)
        ->and($visit->recorded_by)->toBeNull();

    // Subsequent page render welcomes student without exposing private PII
    $this->get(route('kiosk.visits.index'))
        ->assertOk()
        ->assertSee('Siti Aisyah')
        ->assertSee('X.2')
        ->assertDontSee('siti.rahasia@example.com')
        ->assertDontSee('081999111222');

    // Duplicate scan via QR token within 30 minutes is deduplicated
    $this->post(route('kiosk.visits.store'), [
        'code' => 'kioskqr55abc',
        'purpose' => VisitPurpose::Pinjam->value,
    ])->assertRedirect(route('kiosk.visits.index'));

    expect(Visit::query()->where('member_id', $member->id)->count())->toBe(1);
});

test('non-member guests can self check in with institution, position, and manual purpose note', function (): void {
    $this->post(route('kiosk.visits.guest'), [
        'visitor_name' => 'Budi Santoso',
        'guest_institution' => 'Dinas Pendidikan',
        'guest_position' => 'Pengawas Sekolah',
        'purpose_note' => 'Monitoring perpustakaan dan koordinasi literasi',
    ])->assertRedirect(route('kiosk.visits.index'));

    $guestVisit = Visit::query()->where('visitor_name', 'Budi Santoso')->first();
    expect($guestVisit)->not->toBeNull()
        ->and($guestVisit->recorded_by)->toBeNull()
        ->and($guestVisit->guest_institution)->toBe('Dinas Pendidikan')
        ->and($guestVisit->guest_position)->toBe('Pengawas Sekolah')
        ->and($guestVisit->purpose_note)->toBe('Monitoring perpustakaan dan koordinasi literasi')
        ->and($guestVisit->displayPurpose())->toBe('Monitoring perpustakaan dan koordinasi literasi');

    $this->from(route('kiosk.visits.index'))
        ->post(route('kiosk.visits.store'), [
            'code' => 'Nama Tidak Ada',
            'purpose' => VisitPurpose::Belajar->value,
        ])
        ->assertSessionHasErrors('code');
});
