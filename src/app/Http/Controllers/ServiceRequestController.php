<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateManualServiceRequest;
use App\Enums\RequestSource;
use App\Enums\RequestStatus;
use App\Http\Requests\ServiceRequest\ListServiceRequestRequest;
use App\Http\Requests\ServiceRequest\StoreManualServiceRequestRequest;
use App\Models\LetterType;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\Nik;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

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
                $term = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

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
            ->get(['id', 'nama', 'sla_jam'])
            ->map(fn (LetterType $letterType): array => [
                'id' => $letterType->id,
                'nama' => $letterType->nama,
                'sla_jam' => $letterType->sla_jam,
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
        );

        return to_route('permohonan.index')
            ->with('success', 'Permohonan manual berhasil dicatat. Nomor '.$serviceRequest->nomor.'.');
    }
}
