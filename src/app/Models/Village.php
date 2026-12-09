<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\VillageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Village extends Model
{
    /** @use HasFactory<VillageFactory> */
    use HasFactory;

    protected $table = 'desa';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'nama',
        'kecamatan',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'desa_id');
    }

    /**
     * @return HasMany<ServiceRequest, $this>
     */
    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'desa_id');
    }

    /**
     * @param  Builder<Village>  $query
     * @return Builder<Village>
     */
    public function scopeWithUsageCounts(Builder $query): Builder
    {
        return $query->withCount([
            'users',
            'serviceRequests as service_requests_count' => fn (Builder $sub): Builder => $sub->withTrashed(),
        ]);
    }

    public function hasRelatedData(): bool
    {
        if (! array_key_exists('users_count', $this->attributes) || ! array_key_exists('service_requests_count', $this->attributes)) {
            $this->loadCount([
                'users',
                'serviceRequests as service_requests_count' => fn (Builder $sub): Builder => $sub->withTrashed(),
            ]);
        }

        return ((int) $this->users_count) + ((int) $this->service_requests_count) > 0;
    }
}
