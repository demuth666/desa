<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RequestStatus;
use Database\Factories\RequestStatusLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestStatusLog extends Model
{
    /** @use HasFactory<RequestStatusLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'permohonan_status_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'permohonan_id',
        'status_dari',
        'status_ke',
        'diubah_oleh',
        'catatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_dari' => RequestStatus::class,
            'status_ke' => RequestStatus::class,
        ];
    }

    /**
     * @return BelongsTo<ServiceRequest, $this>
     */
    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'permohonan_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
