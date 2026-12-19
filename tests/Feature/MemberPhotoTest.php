<?php

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\Member;
use App\Models\MemberType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('staff can upload replace and remove member photo and render card pdf', function (): void {
    Storage::fake('public');

    $staff = User::factory()->petugas()->create();
    $memberType = MemberType::factory()->create();
    $photo = UploadedFile::fake()->image('siswa.jpg', 200, 250);

    $response = $this->actingAs($staff)->post(route('admin.members.store'), [
        'member_type_id' => $memberType->id,
        'name' => 'Ahmad Fauzan',
        'id_number' => '2026001',
        'joined_at' => today()->toDateString(),
        'expired_at' => today()->addYear()->toDateString(),
        'status' => MemberStatus::Aktif->value,
        'photo' => $photo,
    ]);

    $member = Member::query()->where('name', 'Ahmad Fauzan')->firstOrFail();
    $response->assertRedirect(route('admin.members.show', $member));

    expect($member->photo_url)->not->toBeNull();
    Storage::disk('public')->assertExists($member->photo_url);
    expect($member->photoDataUri())->toStartWith('data:image/jpeg;base64,');

    $this->actingAs($staff)
        ->get(route('members.photo', $member))
        ->assertOk();

    $pdfResponse = $this->actingAs($staff)->get(route('admin.members.card-pdf', $member));
    $pdfResponse->assertOk();
    expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf');

    $oldPath = $member->photo_url;
    $newPhoto = UploadedFile::fake()->image('siswa-baru.png', 200, 250);

    $this->actingAs($staff)
        ->put(route('admin.members.update', $member), [
            'member_type_id' => $memberType->id,
            'name' => 'Ahmad Fauzan',
            'joined_at' => today()->toDateString(),
            'expired_at' => today()->addYear()->toDateString(),
            'status' => MemberStatus::Aktif->value,
            'photo' => $newPhoto,
        ])
        ->assertRedirect(route('admin.members.show', $member));

    $member->refresh();
    expect($member->photo_url)->not->toBe($oldPath);
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($member->photo_url);

    $currentPath = $member->photo_url;
    $this->actingAs($staff)
        ->put(route('admin.members.update', $member), [
            'member_type_id' => $memberType->id,
            'name' => 'Ahmad Fauzan',
            'joined_at' => today()->toDateString(),
            'expired_at' => today()->addYear()->toDateString(),
            'status' => MemberStatus::Aktif->value,
            'remove_photo' => '1',
        ])
        ->assertRedirect(route('admin.members.show', $member));

    $member->refresh();
    expect($member->photo_url)->toBeNull();
    Storage::disk('public')->assertMissing($currentPath);
});

test('member photo endpoint restricts access to staff or the linked member owner', function (): void {
    Storage::fake('public');

    $owner = User::factory()->create(['role' => Role::Anggota]);
    $otherMemberUser = User::factory()->create(['role' => Role::Anggota]);
    $memberType = MemberType::factory()->create();

    $path = UploadedFile::fake()->image('kartu.png', 150, 180)->store('members', 'public');
    $member = Member::factory()->create([
        'member_type_id' => $memberType->id,
        'user_id' => $owner->id,
        'photo_url' => $path,
    ]);

    $this->get(route('members.photo', $member))
        ->assertRedirect(route('login'));

    $this->actingAs($otherMemberUser)
        ->get(route('members.photo', $member))
        ->assertForbidden();

    $this->actingAs($owner)
        ->get(route('members.photo', $member))
        ->assertOk();
});
