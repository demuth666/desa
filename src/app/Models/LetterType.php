<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PhotoBackground;
use App\Enums\VillageDivision;
use Database\Factories\LetterTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LetterType extends Model
{
    /** @use HasFactory<LetterTypeFactory> */
    use HasFactory;

    protected $table = 'jenis_surat';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'nama',
        'sla_jam',
        'bidang',
        'warna_pas_foto',
        'dokumen_persyaratan',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sla_jam' => 'integer',
            'bidang' => VillageDivision::class,
            'warna_pas_foto' => PhotoBackground::class,
            'dokumen_persyaratan' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Return normalized required document labels for this letter type.
     *
     * @return list<string>
     */
    public function requiredDocuments(): array
    {
        $items = $this->dokumen_persyaratan ?? [];

        return array_values(array_filter(
            array_map(static fn (mixed $item): string => is_string($item) ? trim($item) : '', $items),
            static fn (string $item): bool => $item !== '',
        ));
    }

    /**
     * @return HasMany<ServiceRequest, $this>
     */
    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'jenis_surat_id');
    }
}
