<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PhotoBackground;
use App\Enums\VillageDivision;
use App\Models\LetterType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterType>
 */
class LetterTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode' => strtoupper(fake()->unique()->lexify('???-###')),
            'nama' => 'Surat '.fake()->words(3, true),
            'sla_jam' => fake()->randomElement([24, 48, 72]),
            'bidang' => VillageDivision::Pelayanan,
            'warna_pas_foto' => PhotoBackground::TidakPerlu,
            'dokumen_persyaratan' => [],
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
