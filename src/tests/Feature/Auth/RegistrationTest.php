<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register()
    {
        $village = Village::factory()->create(['nama' => 'Desa Sukamaju']);

        $response = $this->post('/register', $this->registrationPayload([
            'desa_id' => (string) $village->id,
        ]));

        $this->assertAuthenticated();
        $response->assertRedirect(route('permohonan-saya.index', absolute: false));

        $user = User::query()->where('email', 'warga@example.com')->sole();

        expect($user->role)->toBe(UserRole::Warga)
            ->and($user->desa_id)->toBe($village->id)
            ->and($user->nik)->toBe('3204010101900001')
            ->and($user->no_hp)->toBe('081234567890')
            ->and($user->alamat)->toBe('Jl. Melati No. 1')
            ->and($user->is_active)->toBeTrue()
            ->and(Hash::check('password', $user->password))->toBeTrue();
    }

    public function test_registration_requires_an_active_village()
    {
        $inactiveVillage = Village::factory()->inactive()->create();

        $this->from('/register')
            ->post('/register', $this->registrationPayload(['desa_id' => '']))
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['desa_id']);

        $this->from('/register')
            ->post('/register', $this->registrationPayload(['desa_id' => (string) $inactiveVillage->id]))
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['desa_id']);

        $this->assertGuest();
    }

    public function test_registration_address_is_optional()
    {
        $response = $this->post('/register', $this->registrationPayload([
            'alamat' => '',
        ]));

        $this->assertAuthenticated();
        $response->assertRedirect(route('permohonan-saya.index', absolute: false));

        expect(User::query()->where('email', 'warga@example.com')->sole()->alamat)->toBeNull();
    }

    public function test_registration_requires_a_sixteen_digit_nik()
    {
        $response = $this->from('/register')->post('/register', $this->registrationPayload([
            'nik' => '12345',
        ]));

        $response->assertRedirect('/register')
            ->assertSessionHasErrors(['nik' => 'NIK harus terdiri dari 16 digit.']);

        $this->assertGuest();
        expect(User::query()->count())->toBe(0);
    }

    public function test_registration_rejects_duplicate_nik()
    {
        User::factory()->warga()->create(['nik' => '3204010101900001']);

        $response = $this->from('/register')->post('/register', $this->registrationPayload());

        $response->assertRedirect('/register')
            ->assertSessionHasErrors(['nik' => 'NIK sudah terdaftar.']);

        $this->assertGuest();
    }

    public function test_registration_rejects_duplicate_email()
    {
        User::factory()->warga()->create(['email' => 'warga@example.com']);

        $response = $this->from('/register')->post('/register', $this->registrationPayload());

        $response->assertRedirect('/register')
            ->assertSessionHasErrors(['email' => 'Alamat email sudah terdaftar.']);

        $this->assertGuest();
    }

    public function test_registration_requires_name_nik_email_and_phone_number()
    {
        $response = $this->from('/register')->post('/register', $this->registrationPayload([
            'name' => '',
            'nik' => '',
            'email' => '',
            'no_hp' => '',
        ]));

        $response->assertRedirect('/register')
            ->assertSessionHasErrors(['name', 'nik', 'email', 'no_hp']);

        $this->assertGuest();
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function registrationPayload(array $overrides = []): array
    {
        $desaId = array_key_exists('desa_id', $overrides)
            ? $overrides['desa_id']
            : (string) (Village::query()->where('is_active', true)->value('id') ?? Village::factory()->create()->id);

        return array_merge([
            'name' => 'Warga Contoh',
            'nik' => '3204010101900001',
            'desa_id' => $desaId,
            'email' => 'warga@example.com',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Melati No. 1',
            'password' => 'password',
            'password_confirmation' => 'password',
        ], $overrides);
    }
}
