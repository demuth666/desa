<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateManualServiceRequest;
use App\Actions\TransitionServiceRequest;
use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Exceptions\InvalidStatusTransition;
use App\Http\Requests\ServiceRequest\ListServiceRequestRequest;
use App\Http\Requests\ServiceRequest\StoreManualServiceRequestRequest;
use App\Http\Requests\ServiceRequest\UpdateServiceRequestStatusRequest;
use App\Models\LetterType;
use App\Models\RequestDocument;
use App\Models\RequestStatusLog;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\LikePattern;
use App\Support\Nik;
use App\Support\RequestDocuments;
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
     * Show every request for staff with basic search and filters.
     */
    public function index(ListServiceRequestRequest $request): Response
    {
        $filters = $request->validated();
        $search = trim((string) ($filters['q'] ?? ''));

        $serviceRequests = ServiceRequest::query()
            ->with('letterType:id,nama')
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
            ->orderByDesc('diterima_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ServiceRequest $serviceRequest): array => [
                'id' => $serviceRequest->id,
                'nomor' => $serviceRequest->nomor,
                'nama_pemohon' => $serviceRequest->nama_pemohon,
                'nik' => Nik::mask($serviceRequest->nik_pemohon),
                'jenis_surat' => $serviceRequest->letterType->nama,
                'status' => $serviceRequest->status->value,
                'sumber' => $serviceRequest->sumber->value,
                'sumber_label' => $serviceRequest->sumber->label(),
                'diterima_at' => $serviceRequest->diterima_at->toIso8601String(),
                'due_at' => $serviceRequest->due_at->toIso8601String(),
            ]);

        return Inertia::render('permohonan/index', [
            'requests' => $serviceRequests,
            'filters' => [
                'q' => $search,
                'status' => (string) ($filters['status'] ?? ''),
                'jenis_surat_id' => isset($filters['jenis_surat_id']) ? (string) $filters['jenis_surat_id'] : '',
                'sumber' => (string) ($filters['sumber'] ?? ''),
            ],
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
            'canCreateManual' => Gate::allows('createManual', ServiceRequest::class),
        ]);
    }

    /**
     * Show the manual request form for a resident who comes in person.
     */
    public function create(): Response
    {
        Gate::authorize('createManual', ServiceRequest::class);

        $letterTypes = LetterType::query()
            ->where('is_active', true)
            ->orderBy('nama')
            ->get(['id', 'nama', 'sla_jam', 'dokumen_persyaratan'])
            ->map(fn (LetterType $letterType): array => [
                'id' => $letterType->id,
                'nama' => $letterType->nama,
                'sla_jam' => $letterType->sla_jam,
                'dokumen_persyaratan' => $letterType->requiredDocuments(),
            ]);

        return Inertia::render('permohonan/create', [
            'letterTypes' => $letterTypes,
            'defaultDiterimaAt' => now()->format('Y-m-d\TH:i'),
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
        );

        return to_route('permohonan.index')
            ->with('success', 'Permohonan manual berhasil dicatat. Nomor '.$serviceRequest->nomor.'.');
    }

    /**
     * Show one request with its action buttons and status timeline.
     */
    public function show(ServiceRequest $serviceRequest): Response
    {
        Gate::authorize('view', $serviceRequest);

        $serviceRequest->load([
            'letterType:id,nama',
            'officer:id,name',
            'documents',
            'statusLogs' => fn ($query) => $query
                ->with('changedBy:id,name')
                ->orderBy('created_at')
                ->orderBy('id'),
        ]);

        // PRD 4.5: the full NIK is only visible to admin and village staff.
        $canSeeFullNik = Gate::allows('viewFullNik', ServiceRequest::class);
        $canUpdateStatus = Gate::allows('updateStatus', $serviceRequest);

        return Inertia::render('permohonan/show', [
            'request' => [
                'id' => $serviceRequest->id,
                'nomor' => $serviceRequest->nomor,
                'jenis_surat' => [
                    'nama' => $serviceRequest->letterType->nama,
                ],
                'status' => $serviceRequest->status->value,
                'is_final' => $serviceRequest->status->isFinal(),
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
                ],
                'petugas' => $serviceRequest->officer?->name,
                'can_update_status' => $canUpdateStatus,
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
