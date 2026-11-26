<?php

declare(strict_types=1);

namespace App\Models;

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
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sla_jam' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<ServiceRequest, $this>
     */
    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'jenis_surat_id');
    }
}
