<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\RequestDocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestDocument extends Model
{
    /** @use HasFactory<RequestDocumentFactory> */
    use HasFactory;

    protected $table = 'permohonan_dokumen';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'permohonan_id',
        'nama_dokumen',
        'nama_file',
        'path',
        'mime_type',
        'ukuran_byte',
        'sumber',
        'perlu_revisi',
        'catatan_revisi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ukuran_byte' => 'integer',
            'perlu_revisi' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<ServiceRequest, $this>
     */
    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'permohonan_id');
    }
}
