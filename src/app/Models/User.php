<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\EducationLevel;
use App\Enums\UserRole;
use App\Enums\VillageDivision;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'bidang',
        'desa_id',
        'nik',
        'no_hp',
        'alamat',
        'npwp',
        'pendidikan_terakhir',
        'foto_ktp_path',
        'pas_foto_biru_path',
        'pas_foto_merah_path',
        'foto_npwp_path',
        'dokumen_pendidikan_path',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'bidang' => VillageDivision::class,
            'pendidikan_terakhir' => EducationLevel::class,
            'is_active' => 'boolean',
        ];
    }

    public function hasAnyRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isVillageScoped(): bool
    {
        return $this->role !== UserRole::Admin && $this->desa_id !== null;
    }

    /**
     * @return BelongsTo<Village, $this>
     */
    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'desa_id');
    }

    /**
     * @return HasMany<ServiceRequest, $this>
     */
    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    /**
     * @return HasMany<ServiceRequest, $this>
     */
    public function handledServiceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'petugas_id');
    }

    /**
     * @return HasMany<SatisfactionSurvey, $this>
     */
    public function satisfactionSurveys(): HasMany
    {
        return $this->hasMany(SatisfactionSurvey::class);
    }

    /**
     * @return HasMany<RequestStatusLog, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(RequestStatusLog::class, 'diubah_oleh');
    }

    /**
     * Add the counts used to decide whether an account has service history.
     *
     * @param  Builder<User>  $query
     */
    public function scopeWithServiceHistory(Builder $query): Builder
    {
        return $query->withCount($this->serviceHistoryCounts());
    }

    public function hasServiceHistory(): bool
    {
        if (! array_key_exists('history_service_requests_count', $this->attributes)) {
            $this->loadCount($this->serviceHistoryCounts());
        }

        return $this->history_service_requests_count
            + $this->history_handled_requests_count
            + $this->history_surveys_count
            + $this->history_status_logs_count > 0;
    }

    /**
     * @return array<string, \Closure(Builder<static>): void>
     */
    private function serviceHistoryCounts(): array
    {
        return [
            'serviceRequests as history_service_requests_count' => fn (Builder $query) => $query->withTrashed(),
            'handledServiceRequests as history_handled_requests_count' => fn (Builder $query) => $query->withTrashed(),
            'satisfactionSurveys as history_surveys_count',
            'statusLogs as history_status_logs_count',
        ];
    }
}
