<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\RequestSource;
use App\Enums\UserRole;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;

class CreateManualServiceRequest
{
    public function __construct(private readonly CreateServiceRequest $createServiceRequest) {}

    /**
     * Record a request for a resident who comes to the village office.
     *
     * When the NIK belongs to a resident account the request is linked to that
     * account, so the resident can follow it from their own request list.
     *
     * @param  list<array{nama_dokumen: string, file: UploadedFile}>  $documents
     */
    public function handle(
        User $actor,
        LetterType $letterType,
        string $namaPemohon,
        string $nikPemohon,
        ?string $noHpPemohon = null,
        ?string $keterangan = null,
        ?DateTimeInterface $diterimaAt = null,
        array $documents = [],
        ?int $desaId = null,
    ): ServiceRequest {
        $resolvedDesaId = $actor->isVillageScoped() ? $actor->desa_id : $desaId;

        $resident = User::query()
            ->where('role', UserRole::Warga->value)
            ->where('nik', $nikPemohon)
            ->when(
                $resolvedDesaId !== null,
                fn ($query) => $query->where('desa_id', $resolvedDesaId),
            )
            ->first();

        return $this->createServiceRequest->handle(
            letterType: $letterType,
            actor: $actor,
            namaPemohon: $namaPemohon,
            nikPemohon: $nikPemohon,
            sumber: RequestSource::Manual,
            noHpPemohon: $noHpPemohon,
            keterangan: $keterangan,
            requester: $resident,
            diterimaAt: $diterimaAt,
            documents: $documents,
            desaId: $resolvedDesaId ?? $resident?->desa_id,
        );
    }
}
