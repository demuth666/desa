<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Enums\VerificationStatus;
use App\Enums\VillageDivision;
use Database\Factories\ServiceRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceRequest extends Model
{
    /** @use HasFactory<ServiceRequestFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'permohonan';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nomor',
        'user_id',
        'desa_id',
        'nama_pemohon',
        'nik_pemohon',
        'no_hp_pemohon',
        'alamat_pemohon',
        'jenis_surat_id',
        'bidang',
        'keterangan',
        'status',
        'sumber',
        'petugas_id',
        'diterima_at',
        'diproses_at',
        'selesai_at',
        'due_at',
        'catatan',
        'verifikasi_umum_status',
        'verifikasi_umum_catatan',
        'diverifikasi_umum_oleh',
        'diverifikasi_umum_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'sumber' => RequestSource::class,
            'bidang' => VillageDivision::class,
            'verifikasi_umum_status' => VerificationStatus::class,
            'diterima_at' => 'datetime',
            'diproses_at' => 'datetime',
            'selesai_at' => 'datetime',
            'due_at' => 'datetime',
            'diverifikasi_umum_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Village, $this>
     */
    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'desa_id');
    }

    /**
     * @return BelongsTo<LetterType, $this>
     */
    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class, 'jenis_surat_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function generalVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_umum_oleh');
    }

    /**
     * @return HasMany<RequestStatusLog, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(RequestStatusLog::class, 'permohonan_id');
    }

    /**
     * @return HasMany<RequestMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(RequestMessage::class, 'permohonan_id')->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return HasMany<RequestDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(RequestDocument::class, 'permohonan_id')->orderBy('id');
    }

    /**
     * @return HasOne<SatisfactionSurvey, $this>
     */
    public function satisfactionSurvey(): HasOne
    {
        return $this->hasOne(SatisfactionSurvey::class, 'permohonan_id');
    }

    /**
     * A completed request can be surveyed once by the resident who owns it.
     */
    public function isSurveyableBy(User $user): bool
    {
        if ($this->status !== RequestStatus::Selesai || $this->user_id !== $user->getKey()) {
            return false;
        }

        return $this->relationLoaded('satisfactionSurvey')
            ? $this->satisfactionSurvey === null
            : $this->satisfactionSurvey()->doesntExist();
    }
}
