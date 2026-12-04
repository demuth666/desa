<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('shows letter types and their usage counts to the admin', function (): void {
    $admin = User::factory()->admin()->create();

    $domisili = LetterType::factory()->create([
        'kode' => 'DOMISILI',
        'nama' => 'Surat Keterangan Domisili',
        'sla_jam' => 24,
    ]);
    $usaha = LetterType::factory()->inactive()->create([
        'kode' => 'USAHA',
        'nama' => 'Surat Keterangan Usaha',
        'sla_jam' => 48,
    ]);

    ServiceRequest::factory()->count(2)->create(['jenis_surat_id' => $domisili->id]);

    $this->actingAs($admin)
        ->get(route('jenis-surat.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('jenis-surat/index', false)
            ->has('letterTypes', 2)
            ->where('letterTypes.0.kode', 'DOMISILI')
            ->where('letterTypes.0.nama', 'Surat Keterangan Domisili')
            ->where('letterTypes.0.sla_jam', 24)
            ->where('letterTypes.0.is_active', true)
            ->where('letterTypes.0.permohonan_count', 2)
            ->where('letterTypes.1.kode', 'USAHA')
            ->where('letterTypes.1.is_active', false)
            ->where('letterTypes.1.permohonan_count', 0));
});

it('lets the admin create an active letter type with a normalized code', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('jenis-surat.store'), [
            'kode' => 'pindah',
            'nama' => 'Surat Keterangan Pindah',
            'sla_jam' => 30,
        ])
        ->assertRedirect(route('jenis-surat.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('jenis_surat', [
        'kode' => 'PINDAH',
        'nama' => 'Surat Keterangan Pindah',
        'sla_jam' => 30,
        'is_active' => true,
    ]);
});

it('rejects a letter type with an sla of zero or less', function (?int $sla): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('jenis-surat.store'), [
            'kode' => 'SLA_TIDAK_VALID',
            'nama' => 'Surat SLA Tidak Valid',
            'sla_jam' => $sla,
        ])
        ->assertSessionHasErrors(['sla_jam']);

    $this->assertDatabaseCount('jenis_surat', 0);
})->with([
    'nol' => [0],
    'negatif' => [-8],
    'kosong' => [null],
]);

it('rejects duplicate letter type codes regardless of case', function (): void {
    $admin = User::factory()->admin()->create();
    LetterType::factory()->create(['kode' => 'DOMISILI']);

    $this->actingAs($admin)
        ->post(route('jenis-surat.store'), [
            'kode' => 'domisili',
            'nama' => 'Surat Keterangan Domisili Baru',
            'sla_jam' => 24,
        ])
        ->assertSessionHasErrors(['kode']);

    $this->assertDatabaseCount('jenis_surat', 1);
});

it('lets the admin update a letter type', function (): void {
    $admin = User::factory()->admin()->create();
    $letterType = LetterType::factory()->create([
        'kode' => 'USAHA',
        'nama' => 'Surat Keterangan Usaha',
        'sla_jam' => 48,
    ]);

    $this->actingAs($admin)
        ->put(route('jenis-surat.update', $letterType), [
            'kode' => 'usaha',
            'nama' => 'Surat Keterangan Usaha Mikro',
            'sla_jam' => 36,
            'is_active' => false,
        ])
        ->assertRedirect(route('jenis-surat.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('jenis_surat', [
        'id' => $letterType->id,
        'kode' => 'USAHA',
        'nama' => 'Surat Keterangan Usaha Mikro',
        'sla_jam' => 36,
        'is_active' => false,
    ]);
});

it('keeps the due date of existing requests when the sla changes', function (): void {
    $admin = User::factory()->admin()->create();
    $letterType = LetterType::factory()->create([
        'kode' => 'DOMISILI',
        'nama' => 'Surat Keterangan Domisili',
        'sla_jam' => 24,
    ]);
    $serviceRequest = ServiceRequest::factory()->create(['jenis_surat_id' => $letterType->id]);
    $dueAt = $serviceRequest->due_at->copy();

    $this->actingAs($admin)
        ->put(route('jenis-surat.update', $letterType), [
            'kode' => $letterType->kode,
            'nama' => $letterType->nama,
            'sla_jam' => 72,
            'is_active' => true,
        ])
        ->assertRedirect(route('jenis-surat.index'));

    expect($serviceRequest->refresh()->due_at->equalTo($dueAt))->toBeTrue();
});

it('lets the admin deactivate and reactivate a letter type', function (): void {
    $admin = User::factory()->admin()->create();
    $letterType = LetterType::factory()->create(['is_active' => true]);

    $this->actingAs($admin)
        ->patch(route('jenis-surat.update-status', $letterType), ['is_active' => false])
        ->assertRedirect(route('jenis-surat.index'))
        ->assertSessionHas('success');

    expect($letterType->refresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('jenis-surat.update-status', $letterType), ['is_active' => true])
        ->assertRedirect(route('jenis-surat.index'))
        ->assertSessionHas('success');

    expect($letterType->refresh()->is_active)->toBeTrue();
});

it('rejects an invalid sla when updating a letter type', function (): void {
    $admin = User::factory()->admin()->create();
    $letterType = LetterType::factory()->create(['sla_jam' => 24]);

    $this->actingAs($admin)
        ->put(route('jenis-surat.update', $letterType), [
            'kode' => $letterType->kode,
            'nama' => $letterType->nama,
            'sla_jam' => 0,
            'is_active' => true,
        ])
        ->assertSessionHasErrors(['sla_jam']);

    expect($letterType->refresh()->sla_jam)->toBe(24);
});

it('does not delete a letter type that has been used', function (): void {
    $admin = User::factory()->admin()->create();
    $letterType = LetterType::factory()->create();
    ServiceRequest::factory()->create(['jenis_surat_id' => $letterType->id]);

    $this->actingAs($admin)
        ->delete(route('jenis-surat.destroy', $letterType))
        ->assertRedirect(route('jenis-surat.index'))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('jenis_surat', ['id' => $letterType->id]);
});

it('keeps a letter type referenced only by a soft-deleted request', function (): void {
    $admin = User::factory()->admin()->create();
    $letterType = LetterType::factory()->create();
    $serviceRequest = ServiceRequest::factory()->create(['jenis_surat_id' => $letterType->id]);
    $serviceRequest->delete();

    $this->actingAs($admin)
        ->delete(route('jenis-surat.destroy', $letterType))
        ->assertRedirect(route('jenis-surat.index'))
        ->assertSessionHas('error');

    $this->assertDatabaseHas('jenis_surat', ['id' => $letterType->id]);
});

it('deletes an unused letter type', function (): void {
    $admin = User::factory()->admin()->create();
    $letterType = LetterType::factory()->create();

    $this->actingAs($admin)
        ->delete(route('jenis-surat.destroy', $letterType))
        ->assertRedirect(route('jenis-surat.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('jenis_surat', ['id' => $letterType->id]);
});

it('forbids non-admin roles from managing letter types', function (UserRole $role): void {
    $user = User::factory()->create(['role' => $role]);
    $letterType = LetterType::factory()->create();

    $payload = [
        'kode' => 'BARU',
        'nama' => 'Surat Baru',
        'sla_jam' => 24,
        'is_active' => true,
    ];

    $this->actingAs($user)->post(route('jenis-surat.store'), $payload)->assertForbidden();
    $this->actingAs($user)->put(route('jenis-surat.update', $letterType), $payload)->assertForbidden();
    $this->actingAs($user)->patch(route('jenis-surat.update-status', $letterType), ['is_active' => false])->assertForbidden();
    $this->actingAs($user)->delete(route('jenis-surat.destroy', $letterType))->assertForbidden();

    $this->assertDatabaseCount('jenis_surat', 1);
    expect($letterType->refresh()->is_active)->toBeTrue();
})->with([
    'perangkat desa' => [UserRole::PerangkatDesa],
    'kepala desa' => [UserRole::KepalaDesa],
    'warga' => [UserRole::Warga],
]);

it('lets the admin configure and update required documents for a letter type', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('jenis-surat.store'), [
            'kode' => 'SKTM_BARU',
            'nama' => 'Surat Keterangan Tidak Mampu',
            'sla_jam' => 48,
            'dokumen_persyaratan' => ['  KTP  ', 'Kartu Keluarga (KK)', 'Surat Pengantar RT/RW'],
        ])
        ->assertRedirect(route('jenis-surat.index'));

    $letterType = LetterType::query()->where('kode', 'SKTM_BARU')->sole();

    expect($letterType->requiredDocuments())->toBe([
        'KTP',
        'Kartu Keluarga (KK)',
        'Surat Pengantar RT/RW',
    ]);

    $this->actingAs($admin)
        ->put(route('jenis-surat.update', $letterType), [
            'kode' => 'SKTM_BARU',
            'nama' => 'Surat Keterangan Tidak Mampu',
            'sla_jam' => 48,
            'dokumen_persyaratan' => ['KTP', 'Surat Pernyataan'],
            'is_active' => true,
        ])
        ->assertRedirect(route('jenis-surat.index'));

    expect($letterType->refresh()->requiredDocuments())->toBe([
        'KTP',
        'Surat Pernyataan',
    ]);
});

it('rejects empty or duplicate required document labels', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('jenis-surat.store'), [
            'kode' => 'SYARAT_KOSONG',
            'nama' => 'Surat Uji',
            'sla_jam' => 24,
            'dokumen_persyaratan' => ['KTP', '   '],
        ])
        ->assertSessionHasErrors(['dokumen_persyaratan.1']);

    $this->actingAs($admin)
        ->post(route('jenis-surat.store'), [
            'kode' => 'SYARAT_DUPLIKAT',
            'nama' => 'Surat Uji',
            'sla_jam' => 24,
            'dokumen_persyaratan' => ['KTP', 'ktp'],
        ])
        ->assertSessionHasErrors(['dokumen_persyaratan.1']);

    $this->assertDatabaseCount('jenis_surat', 0);
});
