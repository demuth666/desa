<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\RequestDocument;
use App\Models\ServiceRequest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RequestDocument>
 */
class RequestDocumentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $uuid = Str::uuid()->toString();

        return [
            'permohonan_id' => ServiceRequest::factory(),
            'nama_dokumen' => fake()->randomElement(['KTP', 'Kartu Keluarga (KK)', 'Surat Pengantar RT/RW']),
            'nama_file' => 'dokumen-'.fake()->lexify('????').'.pdf',
            'path' => 'permohonan/0/'.$uuid.'.pdf',
            'mime_type' => 'application/pdf',
            'ukuran_byte' => fake()->numberBetween(12000, 512000),
        ];
    }
}
