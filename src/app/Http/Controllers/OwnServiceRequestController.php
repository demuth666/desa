<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CancelServiceRequest;
use App\Actions\CreateServiceRequest;
use App\Actions\ResubmitRevisedServiceRequest;
use App\Enums\RequestMessageType;
use App\Enums\RequestSource;
use App\Enums\VerificationStatus;
use App\Enums\VillageDivision;
use App\Exceptions\InvalidStatusTransition;
use App\Http\Requests\ServiceRequest\ResubmitServiceRequestRequest;
use App\Http\Requests\ServiceRequest\StoreOwnServiceRequestRequest;
use App\Http\Requests\ServiceRequest\StoreRequestMessageRequest;
use App\Models\LetterType;
use App\Models\RequestDocument;
use App\Models\RequestMessage;
use App\Models\RequestStatusLog;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\Nik;
use App\Support\ProfileDocuments;
use App\Support\RequestDocuments;
use App\Support\RequestMessageEntry;
use App\Support\StatusLogEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OwnServiceRequestController extends Controller
{
    public function __construct(
        private readonly CreateServiceRequest $createServiceRequest,
        private readonly CancelServiceRequest $cancelServiceRequest,
        private readonly ResubmitRevisedServiceRequest $resubmitRevisedServiceRequest,
    ) {}

    /**
     * Show the resident request list.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewOwn', ServiceRequest::class);

        /** @var User $user */
        $user = $request->user();

        $requests = ServiceRequest::query()
            ->whereBelongsTo($user)
            ->with([
                'letterType:id,nama,bidang',
                'village:id,nama',
                'satisfactionSurvey',
                'statusLogs' => fn ($query) => $query->orderBy('created_at')->orderBy('id'),
            ])
            ->orderByDesc('diterima_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(function (ServiceRequest $serviceRequest): array {
                $division = $serviceRequest->bidang ?? $serviceRequest->letterType->bidang;
                $verification = $serviceRequest->verifikasi_umum_status ?? VerificationStatus::Menunggu;

                return [
                    'id' => $serviceRequest->id,
                    'nomor' => $serviceRequest->nomor,
                    'desa_nama' => $serviceRequest->village?->nama,
                    'jenis_surat' => $serviceRequest->letterType->nama,
                    'bidang' => $division?->value,
                    'bidang_label' => $division?->label(),
                    'status' => $serviceRequest->status->value,
                    'verifikasi_umum_status' => $verification->value,
                    'verifikasi_umum_label' => $verification->label(),
                    'keterangan' => $serviceRequest->keterangan,
                    'diterima_at' => $serviceRequest->diterima_at->toIso8601String(),
                    'due_at' => $serviceRequest->due_at->toIso8601String(),
                    'can_fill_survey' => Gate::allows('fillSurvey', $serviceRequest),
                    'timeline' => $serviceRequest->statusLogs
                        ->map(fn (RequestStatusLog $log): array => [
                            'status' => $log->status_ke->value,
                            'status_label' => $log->status_ke->label(),
                            'created_at' => $log->created_at?->toIso8601String(),
                        ])
                        ->all(),
                ];
            });

        return Inertia::render('permohonan-saya/index', [
            'requests' => $requests,
        ]);
    }

    /**
     * Show the resident submission form.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', ServiceRequest::class);

        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('village:id,nama,kecamatan');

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
                'warna_pas_foto' => $letterType->warna_pas_foto?->value ?? 'tidak_perlu',
                'warna_pas_foto_label' => $letterType->warna_pas_foto?->label() ?? 'Tidak diperlukan',
                'dokumen_persyaratan' => $letterType->requiredDocuments(),
            ]);

        return Inertia::render('permohonan-saya/create', [
            'letterTypes' => $letterTypes,
            'applicant' => [
                'nama' => $user->name,
                'desa_nama' => $user->village?->nama,
                'nik' => Nik::mask($user->nik),
                'nik_lengkap' => $user->nik,
                'no_hp' => $user->no_hp,
                'alamat' => $user->alamat,
                'npwp' => $user->npwp,
                'pendidikan_terakhir' => $user->pendidikan_terakhir?->label(),
                'documents' => ProfileDocuments::presentForUser($user),
            ],
        ]);
    }

    /**
     * Store a resident request using the profile data.
     */
    public function store(StoreOwnServiceRequestRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $request->validated();

        /** @var LetterType $letterType */
        $letterType = LetterType::query()->whereKey($data['jenis_surat_id'])->firstOrFail();

        $serviceRequest = $this->createServiceRequest->handle(
            letterType: $letterType,
            actor: $user,
            namaPemohon: $user->name,
            nikPemohon: (string) $user->nik,
            sumber: RequestSource::Warga,
            noHpPemohon: $user->no_hp,
            keterangan: $data['keterangan'],
            requester: $user,
            documents: RequestDocuments::extractUploads($request, $letterType),
            alamatPemohon: $user->alamat,
            profileDocuments: RequestDocuments::extractProfileAttachments($request, $letterType, $user),
            desaId: $user->desa_id,
        );

        return to_route('permohonan-saya.show', $serviceRequest)
            ->with('success', 'Permohonan berhasil dikirim. Nomor Anda '.$serviceRequest->nomor.'.');
    }

    /**
     * Show the resident own request detail.
     */
    public function show(ServiceRequest $serviceRequest): Response
    {
        Gate::authorize('view', $serviceRequest);

        $serviceRequest->load([
            'letterType:id,nama,bidang',
            'village:id,nama',
            'officer:id,name',
            'generalVerifier:id,name',
            'satisfactionSurvey',
            'documents',
            'messages.sender:id,name,role',
            'statusLogs' => fn ($query) => $query
                ->with('changedBy:id,name')
                ->orderBy('created_at')
                ->orderBy('id'),
        ]);

        $survey = $serviceRequest->satisfactionSurvey;
        $division = $serviceRequest->bidang ?? $serviceRequest->letterType->bidang;
        $verification = $serviceRequest->verifikasi_umum_status ?? VerificationStatus::Menunggu;

        return Inertia::render('permohonan-saya/show', [
            'request' => [
                'id' => $serviceRequest->id,
                'nomor' => $serviceRequest->nomor,
                'desa_nama' => $serviceRequest->village?->nama,
                'jenis_surat' => [
                    'nama' => $serviceRequest->letterType->nama,
                ],
                'bidang' => $division?->value,
                'bidang_label' => $division?->label(),
                'status' => $serviceRequest->status->value,
                'verifikasi_umum_status' => $verification->value,
                'verifikasi_umum_label' => $verification->label(),
                'verifikasi_umum_catatan' => $serviceRequest->verifikasi_umum_catatan,
                'diverifikasi_umum_oleh' => $serviceRequest->generalVerifier?->name,
                'diverifikasi_umum_at' => $serviceRequest->diverifikasi_umum_at?->toIso8601String(),
                'keterangan' => $serviceRequest->keterangan,
                'catatan' => $serviceRequest->catatan,
                'diterima_at' => $serviceRequest->diterima_at->toIso8601String(),
                'diproses_at' => $serviceRequest->diproses_at?->toIso8601String(),
                'selesai_at' => $serviceRequest->selesai_at?->toIso8601String(),
                'due_at' => $serviceRequest->due_at->toIso8601String(),
                'pemohon' => [
                    'nama' => $serviceRequest->nama_pemohon,
                    'nik' => Nik::mask($serviceRequest->nik_pemohon),
                    'no_hp' => $serviceRequest->no_hp_pemohon,
                    'alamat' => $serviceRequest->alamat_pemohon,
                ],
                'petugas' => $serviceRequest->officer?->name,
                'can_cancel' => Gate::allows('cancel', $serviceRequest),
                'can_resubmit' => Gate::allows('resubmit', $serviceRequest),
                'can_send_message' => Gate::allows('sendMessage', $serviceRequest),
                'can_fill_survey' => Gate::allows('fillSurvey', $serviceRequest),
                'survey' => $survey === null ? null : [
                    'rating_kecepatan' => $survey->rating_kecepatan,
                    'rating_keramahan' => $survey->rating_keramahan,
                    'rating_kejelasan' => $survey->rating_kejelasan,
                    'skor_rata' => (float) $survey->skor_rata,
                    'komentar' => $survey->komentar,
                    'created_at' => $survey->created_at?->toIso8601String(),
                ],
                'documents' => $serviceRequest->documents
                    ->map(fn (RequestDocument $document): array => RequestDocuments::present(
                        $document,
                        'permohonan-saya.document.show',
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
     * Serve or download a supporting document for the resident's own request.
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
     * Resubmit a revised request with updated profile data and replacement documents.
     */
    public function resubmit(
        ResubmitServiceRequestRequest $request,
        ServiceRequest $serviceRequest,
    ): RedirectResponse {
        /** @var User $resident */
        $resident = $request->user();

        $uploaded = $request->file('dokumen_revisi', []);
        $replacementFiles = [];

        if (is_array($uploaded)) {
            foreach ($uploaded as $docId => $file) {
                if (is_numeric($docId) && $file !== null) {
                    $replacementFiles[(int) $docId] = $file;
                }
            }
        }

        try {
            $updated = $this->resubmitRevisedServiceRequest->handle(
                serviceRequest: $serviceRequest,
                resident: $resident,
                replacementFiles: $replacementFiles,
                message: $request->validated('pesan'),
            );
        } catch (InvalidStatusTransition $exception) {
            return to_route('permohonan-saya.show', $serviceRequest)
                ->with('error', $exception->getMessage());
        }

        return to_route('permohonan-saya.show', $updated)
            ->with('success', 'Perbaikan berhasil dikirim ulang untuk diverifikasi Bidang Umum.');
    }

    /**
     * Post a reply message from the resident on their own request.
     */
    public function storeMessage(
        StoreRequestMessageRequest $request,
        ServiceRequest $serviceRequest,
    ): RedirectResponse {
        /** @var User $resident */
        $resident = $request->user();

        $serviceRequest->messages()->create([
            'user_id' => $resident->getKey(),
            'tipe' => RequestMessageType::Komentar,
            'pesan' => trim((string) $request->validated('pesan')),
        ]);

        return to_route('permohonan-saya.show', $serviceRequest)
            ->with('success', 'Pesan berhasil dikirim ke petugas.');
    }

    /**
     * Cancel a received request owned by the resident.
     */
    public function cancel(Request $request, ServiceRequest $serviceRequest, CancelServiceRequest $cancelServiceRequest): RedirectResponse
    {
        Gate::authorize('cancel', $serviceRequest);

        /** @var User $user */
        $user = $request->user();

        $cancelled = $cancelServiceRequest->handle($serviceRequest, $user);

        if ($cancelled === null) {
            return to_route('permohonan-saya.show', $serviceRequest)
                ->with('error', 'Permohonan sudah diproses sehingga tidak bisa dibatalkan.');
        }

        return to_route('permohonan-saya.show', $cancelled)
            ->with('success', 'Permohonan berhasil dibatalkan.');
    }
}
