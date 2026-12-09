<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateManualServiceRequest;
use App\Actions\TransitionServiceRequest;
use App\Actions\VerifyServiceRequestDocuments;
use App\Enums\RequestMessageType;
use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Enums\VillageDivision;
use App\Exceptions\InvalidStatusTransition;
use App\Http\Requests\ServiceRequest\ListServiceRequestRequest;
use App\Http\Requests\ServiceRequest\StoreManualServiceRequestRequest;
use App\Http\Requests\ServiceRequest\StoreRequestMessageRequest;
use App\Http\Requests\ServiceRequest\UpdateServiceRequestStatusRequest;
use App\Http\Requests\ServiceRequest\VerifyDocumentsRequest;
use App\Models\LetterType;
use App\Models\RequestDocument;
use App\Models\RequestMessage;
use App\Models\RequestStatusLog;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Village;
use App\Support\LikePattern;
use App\Support\Nik;
use App\Support\ProfileDocuments;
use App\Support\RequestDocuments;
use App\Support\RequestMessageEntry;
use App\Support\StatusLogEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServiceRequestController extends Controller
{
    public function __construct(private readonly CreateManualServiceRequest $createManualServiceRequest) {}

    /**
     * Show requests for staff with search, filters, and division scoping for Admin Bidang.
     */
    public function index(ListServiceRequestRequest $request): Response
    {
        $filters = $request->validated();
        $search = trim((string) ($filters['q'] ?? ''));

        /** @var User $actor */
        $actor = $request->user();
        $isGlobalAdmin = $actor->role === UserRole::Admin;
        $desaId = $actor->isVillageScoped()
            ? $actor->desa_id
            : (isset($filters['desa_id']) ? (int) $filters['desa_id'] : null);

        $serviceRequests = ServiceRequest::query()
            ->with(['letterType:id,nama,bidang', 'village:id,nama'])
            ->when(
                $desaId !== null,
                fn (Builder $query) => $query->where('desa_id', $desaId),
            )
            ->when(
                $actor->role === UserRole::AdminBidang && $actor->bidang !== null,
                fn (Builder $query) => $query->where(function (Builder $query) use ($actor): void {
                    $query->where('bidang', $actor->bidang->value)->orWhereNull('bidang');
                }),
            )
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = LikePattern::contains($search);

                $query->where(function (Builder $query) use ($term): void {
                    $query
                        ->whereLike('nomor', $term, false)
                        ->orWhereLike('nama_pemohon', $term, false)
                        ->orWhereLike('nik_pemohon', $term, false);
                });
            })
            ->when(isset($filters['status']), fn (Builder $query) => $query->where('status', $filters['status']))
            ->when(isset($filters['jenis_surat_id']), fn (Builder $query) => $query->where('jenis_surat_id', $filters['jenis_surat_id']))
            ->when(isset($filters['sumber']), fn (Builder $query) => $query->where('sumber', $filters['sumber']))
            ->when(isset($filters['bidang']), fn (Builder $query) => $query->where('bidang', $filters['bidang']))
            ->orderByDesc('diterima_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (ServiceRequest $serviceRequest): array {
                $division = $serviceRequest->bidang ?? $serviceRequest->letterType->bidang;
                $verification = $serviceRequest->verifikasi_umum_status ?? VerificationStatus::Menunggu;

                return [
                    'id' => $serviceRequest->id,
                    'nomor' => $serviceRequest->nomor,
                    'desa_nama' => $serviceRequest->village?->nama,
                    'nama_pemohon' => $serviceRequest->nama_pemohon,
                    'nik' => Nik::mask($serviceRequest->nik_pemohon),
                    'jenis_surat' => $serviceRequest->letterType->nama,
                    'bidang' => $division?->value,
                    'bidang_label' => $division?->label(),
                    'status' => $serviceRequest->status->value,
                    'verifikasi_umum_status' => $verification->value,
                    'verifikasi_umum_label' => $verification->label(),
                    'sumber' => $serviceRequest->sumber->value,
                    'sumber_label' => $serviceRequest->sumber->label(),
                    'diterima_at' => $serviceRequest->diterima_at->toIso8601String(),
                    'due_at' => $serviceRequest->due_at->toIso8601String(),
                ];
            });

        $villages = $isGlobalAdmin
            ? Village::query()
                ->orderBy('nama')
                ->get(['id', 'nama', 'is_active'])
                ->map(static fn (Village $village): array => [
                    'id' => $village->id,
                    'nama' => $village->nama,
                    'is_active' => $village->is_active,
                ])
                ->all()
            : [];

        return Inertia::render('permohonan/index', [
            'requests' => $serviceRequests,
            'filters' => [
                'q' => $search,
                'status' => (string) ($filters['status'] ?? ''),
                'jenis_surat_id' => isset($filters['jenis_surat_id']) ? (string) $filters['jenis_surat_id'] : '',
                'sumber' => (string) ($filters['sumber'] ?? ''),
                'bidang' => (string) ($filters['bidang'] ?? ''),
                'desa_id' => $isGlobalAdmin && isset($filters['desa_id']) ? (string) $filters['desa_id'] : '',
            ],
            'villages' => $villages,
            'canFilterVillage' => $isGlobalAdmin,
            'letterTypes' => LetterType::query()
                ->orderBy('nama')
                ->get(['id', 'nama', 'is_active'])
                ->map(fn (LetterType $letterType): array => [
                    'id' => $letterType->id,
                    'nama' => $letterType->nama,
                    'is_active' => $letterType->is_active,
                ]),
            'statuses' => array_map(
                static fn (RequestStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                RequestStatus::cases(),
            ),
            'sources' => array_map(
                static fn (RequestSource $source): array => [
                    'value' => $source->value,
                    'label' => $source->label(),
                ],
                RequestSource::cases(),
            ),
            'divisions' => VillageDivision::options(),
            'canCreateManual' => Gate::allows('createManual', ServiceRequest::class),
        ]);
    }

    /**
     * Show the manual request form for a resident who comes in person.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('createManual', ServiceRequest::class);

        /** @var User $actor */
        $actor = $request->user();
        $canSelectVillage = $actor->role === UserRole::Admin;

        $letterTypes = LetterType::query()
            ->where('is_active', true)
            ->orderBy('nama')
            ->get(['id', 'nama', 'sla_jam', 'bidang', 'warna_pas_foto', 'dokumen_persyaratan'])
            ->map(fn (LetterType $letterType): array => [
                'id' => $letterType->id,
                'nama' => $letterType->nama,
                'sla_jam' => $letterType->sla_jam,
                'bidang' => $letterType->bidang?->value ?? VillageDivision::Pelayanan->value,
                'bidang_label' => $letterType->bidang?->label() ?? VillageDivision::Pelayanan->label(),
                'dokumen_persyaratan' => $letterType->requiredDocuments(),
            ]);

        $villages = $canSelectVillage
            ? Village::query()
                ->where('is_active', true)
                ->orderBy('nama')
                ->get(['id', 'nama', 'kecamatan'])
                ->map(static fn (Village $village): array => [
                    'id' => $village->id,
                    'nama' => $village->nama,
                    'kecamatan' => $village->kecamatan,
                ])
                ->all()
            : [];

        return Inertia::render('permohonan/create', [
            'letterTypes' => $letterTypes,
            'defaultDiterimaAt' => now()->format('Y-m-d\TH:i'),
            'canSelectVillage' => $canSelectVillage,
            'villages' => $villages,
            'actorVillageName' => $actor->village?->nama,
        ]);
    }

    /**
     * Record a manual request and link it to a matching resident account.
     */
    public function store(StoreManualServiceRequestRequest $request): RedirectResponse
    {
        $data = $request->validated();

        /** @var User $actor */
        $actor = $request->user();

        /** @var LetterType $letterType */
        $letterType = LetterType::query()->whereKey($data['jenis_surat_id'])->firstOrFail();

        $serviceRequest = $this->createManualServiceRequest->handle(
            actor: $actor,
            letterType: $letterType,
            namaPemohon: $data['nama_pemohon'],
            nikPemohon: $data['nik_pemohon'],
            noHpPemohon: $data['no_hp_pemohon'] ?? null,
            keterangan: $data['keterangan'],
            diterimaAt: isset($data['diterima_at']) ? CarbonImmutable::parse($data['diterima_at']) : null,
            documents: RequestDocuments::extractUploads($request, $letterType),
            desaId: isset($data['desa_id']) ? (int) $data['desa_id'] : null,
        );

        return to_route('permohonan.index')
            ->with('success', 'Permohonan manual berhasil dicatat. Nomor '.$serviceRequest->nomor.'.');
    }

    /**
     * Show one request with verification status, division tracking, messages, and status timeline.
     */
    public function show(ServiceRequest $serviceRequest): Response
    {
        Gate::authorize('view', $serviceRequest);

        $serviceRequest->load([
            'letterType:id,nama,bidang,warna_pas_foto,dokumen_persyaratan',
            'village:id,nama,kecamatan',
            'user',
            'officer:id,name,bidang',
            'generalVerifier:id,name',
            'documents',
            'messages.sender:id,name,role',
            'statusLogs' => fn ($query) => $query
                ->with('changedBy:id,name')
                ->orderBy('created_at')
                ->orderBy('id'),
        ]);

        // PRD 4.5: the full NIK is only visible to handling staff officers.
        $canSeeFullNik = Gate::allows('viewFullNik', ServiceRequest::class);
        $canUpdateStatus = Gate::allows('updateStatus', $serviceRequest);
        $canVerifyDocuments = Gate::allows('verifyDocuments', $serviceRequest);
        $canSendMessage = Gate::allows('sendMessage', $serviceRequest);

        $division = $serviceRequest->bidang ?? $serviceRequest->letterType->bidang;
        $verification = $serviceRequest->verifikasi_umum_status ?? VerificationStatus::Menunggu;
        $applicantUser = $serviceRequest->user;

        return Inertia::render('permohonan/show', [
            'request' => [
                'id' => $serviceRequest->id,
                'nomor' => $serviceRequest->nomor,
                'desa_nama' => $serviceRequest->village?->nama,
                'jenis_surat' => [
                    'nama' => $serviceRequest->letterType->nama,
                    'dokumen_persyaratan' => $serviceRequest->letterType->requiredDocuments(),
                    'warna_pas_foto_label' => $serviceRequest->letterType->warna_pas_foto?->label() ?? 'Tidak diperlukan',
                ],
                'bidang' => $division?->value,
                'bidang_label' => $division?->label(),
                'status' => $serviceRequest->status->value,
                'is_final' => $serviceRequest->status->isFinal(),
                'verifikasi_umum_status' => $verification->value,
                'verifikasi_umum_label' => $verification->label(),
                'verifikasi_umum_catatan' => $serviceRequest->verifikasi_umum_catatan,
                'diverifikasi_umum_oleh' => $serviceRequest->generalVerifier?->name,
                'diverifikasi_umum_at' => $serviceRequest->diverifikasi_umum_at?->toIso8601String(),
                'sumber_label' => $serviceRequest->sumber->label(),
                'keterangan' => $serviceRequest->keterangan,
                'catatan' => $serviceRequest->catatan,
                'diterima_at' => $serviceRequest->diterima_at->toIso8601String(),
                'diproses_at' => $serviceRequest->diproses_at?->toIso8601String(),
                'selesai_at' => $serviceRequest->selesai_at?->toIso8601String(),
                'due_at' => $serviceRequest->due_at->toIso8601String(),
                'pemohon' => [
                    'nama' => $serviceRequest->nama_pemohon,
                    'nik' => $canSeeFullNik
                        ? $serviceRequest->nik_pemohon
                        : Nik::mask($serviceRequest->nik_pemohon),
                    'no_hp' => $serviceRequest->no_hp_pemohon,
                    'alamat' => $serviceRequest->alamat_pemohon ?? $applicantUser?->alamat,
                    'npwp' => $canSeeFullNik ? $applicantUser?->npwp : null,
                    'pendidikan_terakhir' => $applicantUser?->pendidikan_terakhir?->label(),
                ],
                'profile_documents' => $canSeeFullNik && $applicantUser !== null
                    ? ProfileDocuments::presentForUser(
                        $applicantUser,
                        'permohonan.profile-document.show',
                        ['serviceRequest' => $serviceRequest->id],
                    )
                    : [],
                'petugas' => $serviceRequest->officer?->name,
                'can_update_status' => $canUpdateStatus,
                'can_verify_documents' => $canVerifyDocuments,
                'can_send_message' => $canSendMessage,
                'valid_transitions' => $canUpdateStatus
                    ? array_map(
                        static fn (RequestStatus $status): string => $status->value,
                        $serviceRequest->status->allowedTransitions(),
                    )
                    : [],
                'documents' => $serviceRequest->documents
                    ->map(fn (RequestDocument $document): array => RequestDocuments::present(
                        $document,
                        'permohonan.document.show',
                        $serviceRequest,
                    ))
                    ->all(),
                'messages' => $serviceRequest->messages
                    ->map(fn (RequestMessage $message): array => RequestMessageEntry::from($message))
                    ->all(),
                'timeline' => $serviceRequest->statusLogs
                    ->map(fn (RequestStatusLog $log): array => StatusLogEntry::from($log))
                    ->all(),
            ],
        ]);
    }

    /**
     * Serve or download a supporting document for staff.
     */
    public function showDocument(
        Request $request,
        ServiceRequest $serviceRequest,
        RequestDocument $document,
    ): BinaryFileResponse|StreamedResponse {
        Gate::authorize('view', $serviceRequest);

        return RequestDocuments::serve($request, $serviceRequest, $document);
    }

    /**
     * Serve or download a linked resident's profile document for staff verification.
     */
    public function showProfileDocument(
        Request $request,
        ServiceRequest $serviceRequest,
        string $jenis,
    ): BinaryFileResponse|StreamedResponse {
        Gate::authorize('view', $serviceRequest);
        Gate::authorize('viewFullNik', ServiceRequest::class);

        $applicantUser = $serviceRequest->user;
        abort_if($applicantUser === null, 404);

        return ProfileDocuments::serve($request, $applicantUser, $jenis);
    }

    /**
     * Verify applicant documents as Bidang Umum or request revision from applicant.
     */
    public function verifyDocuments(
        VerifyDocumentsRequest $request,
        ServiceRequest $serviceRequest,
        VerifyServiceRequestDocuments $verifyServiceRequestDocuments,
    ): RedirectResponse {
        $data = $request->validated();

        /** @var User $actor */
        $actor = $request->user();

        try {
            $updated = $verifyServiceRequestDocuments->handle(
                serviceRequest: $serviceRequest,
                actor: $actor,
                decision: $data['decision'],
                note: $data['catatan'] ?? null,
                advanceToProcessing: $request->boolean('advance', true),
                revisionDocumentIds: array_map('intval', $data['dokumen_revisi_ids'] ?? []),
            );
        } catch (InvalidStatusTransition $exception) {
            return to_route('permohonan.show', $serviceRequest)
                ->with('error', $exception->getMessage());
        }

        $message = $data['decision'] === 'revise'
            ? 'Permintaan revisi dan pesan telah dikirim ke pemohon.'
            : 'Dokumen pemohon diverifikasi sesuai.';

        return to_route('permohonan.show', $updated)->with('success', $message);
    }

    /**
     * Post a message from staff to the applicant on this request.
     */
    public function storeMessage(
        StoreRequestMessageRequest $request,
        ServiceRequest $serviceRequest,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $serviceRequest->messages()->create([
            'user_id' => $actor->getKey(),
            'tipe' => RequestMessageType::Komentar,
            'pesan' => trim((string) $request->validated('pesan')),
        ]);

        return to_route('permohonan.show', $serviceRequest)
            ->with('success', 'Pesan berhasil dikirim ke pemohon.');
    }

    /**
     * Apply a status transition and record it in the timeline.
     */
    public function updateStatus(
        UpdateServiceRequestStatusRequest $request,
        ServiceRequest $serviceRequest,
        TransitionServiceRequest $transitionServiceRequest,
    ): RedirectResponse {
        $data = $request->validated();

        /** @var User $actor */
        $actor = $request->user();

        try {
            $updated = $transitionServiceRequest->handle(
                serviceRequest: $serviceRequest,
                actor: $actor,
                target: RequestStatus::from($data['status']),
                note: $data['catatan'] ?? null,
                revisionDocumentIds: array_map('intval', $data['dokumen_revisi_ids'] ?? []),
            );
        } catch (InvalidStatusTransition $exception) {
            // The status can change between opening the page and submitting.
            return to_route('permohonan.show', $serviceRequest)
                ->with('error', $exception->getMessage());
        }

        return to_route('permohonan.show', $updated)
            ->with('success', 'Status permohonan diperbarui menjadi '.$updated->status->label().'.');
    }
}
