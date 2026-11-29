<?php

declare(strict_types=1);

use App\Enums\RequestStatus;
use App\Models\LetterType;
use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * @param  array<string, mixed>  $attributes
 */
function exportRequest(LetterType $letterType, array $attributes): ServiceRequest
{
    return ServiceRequest::factory()->create($attributes + [
        'jenis_surat_id' => $letterType->id,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'diproses_at' => null,
        'selesai_at' => null,
        'petugas_id' => null,
    ]);
}

function exportedWorkbook(TestResponse $response): Spreadsheet
{
    $response->assertOk();

    return IOFactory::load($response->baseResponse->getFile()->getPathname());
}

function summaryValue(Worksheet $sheet, string $label): mixed
{
    foreach ($sheet->toArray(null, true, false) as $row) {
        if (($row[0] ?? null) === $label) {
            return $row[1] ?? null;
        }
    }

    return null;
}

it('exports every filtered row with a data and summary sheet', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $admin = User::factory()->admin()->create();
    $officer = User::factory()->perangkatDesa()->create(['name' => 'Petugas Satu']);
    $otherOfficer = User::factory()->perangkatDesa()->create(['name' => 'Petugas Dua']);
    $letterType = LetterType::factory()->create(['nama' => 'Surat Keterangan Domisili']);
    $otherType = LetterType::factory()->create(['nama' => 'Surat Keterangan Usaha']);

    ServiceRequest::factory()->count(21)->create([
        'jenis_surat_id' => $letterType->id,
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-10 08:00:00',
        'due_at' => '2026-03-11 08:00:00',
        'selesai_at' => '2026-03-10 16:00:00',
        'petugas_id' => $officer->id,
    ]);

    // Each row below differs from the set above in exactly one filter.
    exportRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'selesai_at' => '2026-03-10 16:00:00',
        'petugas_id' => $otherOfficer->id,
    ]);
    exportRequest($letterType, [
        'status' => RequestStatus::Diterima,
        'petugas_id' => $officer->id,
    ]);
    exportRequest($otherType, [
        'status' => RequestStatus::Selesai,
        'selesai_at' => '2026-03-10 16:00:00',
        'petugas_id' => $officer->id,
    ]);
    exportRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-02-28 08:00:00',
        'selesai_at' => '2026-02-28 16:00:00',
        'petugas_id' => $officer->id,
    ]);

    $params = [
        'periode' => 'custom',
        'start' => '2026-03-01',
        'end' => '2026-03-20',
        'jenis_surat_id' => $letterType->id,
        'status' => RequestStatus::Selesai->value,
        'petugas_id' => $officer->id,
    ];

    $report = $this->actingAs($admin)
        ->get(route('rekap.index', $params))
        ->assertOk();

    $screenTotal = $report->viewData('page')['props']['requests']['total'];
    expect($screenTotal)->toBe(21);

    $response = $this->actingAs($admin)
        ->get(route('rekap.export', $params))
        ->assertDownload('rekap-pelayanan-2026-03-01_2026-03-20.xlsx');

    $workbook = exportedWorkbook($response);

    expect($workbook->getSheetCount())->toBe(2)
        ->and($workbook->getSheet(0)->getTitle())->toBe('Data permohonan')
        ->and($workbook->getSheet(1)->getTitle())->toBe('Ringkasan');

    $data = $workbook->getSheetByName('Data permohonan');
    $summary = $workbook->getSheetByName('Ringkasan');

    expect($data)->not->toBeNull()
        ->and($summary)->not->toBeNull()
        ->and($data->getHighestDataRow() - 1)->toBe($screenTotal)
        ->and(summaryValue($summary, 'Total permohonan'))->toBe(21)
        ->and(summaryValue($summary, 'Selesai'))->toBe(21)
        ->and(summaryValue($summary, 'Periode'))->toBe('1 Maret 2026 – 20 Maret 2026');
});

it('exports without loading relations row by row', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $admin = User::factory()->admin()->create();
    $officer = User::factory()->perangkatDesa()->create();
    $letterType = LetterType::factory()->create();

    exportRequest($letterType, [
        'status' => RequestStatus::Selesai,
        'selesai_at' => '2026-03-02 16:00:00',
        'petugas_id' => $officer->id,
    ]);
    exportRequest($letterType, [
        'status' => RequestStatus::Diterima,
    ]);

    Model::preventLazyLoading();

    try {
        $workbook = exportedWorkbook($this->actingAs($admin)->get(route('rekap.export', [
            'periode' => 'custom',
            'start' => '2026-03-01',
            'end' => '2026-03-20',
        ])));
    } finally {
        Model::preventLazyLoading(false);
    }

    expect($workbook->getSheetByName('Data permohonan')->getHighestDataRow())->toBe(3);
});

it('writes readable headers, values, and column widths', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $admin = User::factory()->admin()->create();
    $officer = User::factory()->perangkatDesa()->create(['name' => 'Petugas Satu']);
    $resident = User::factory()->warga()->create();
    $letterType = LetterType::factory()->create(['nama' => 'Surat Keterangan Domisili']);

    $request = exportRequest($letterType, [
        'nomor' => 'SD-20260302-0001',
        'nama_pemohon' => 'Sari Wulandari',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'selesai_at' => '2026-03-03 12:00:00',
        'petugas_id' => $officer->id,
    ]);

    SatisfactionSurvey::factory()->create([
        'permohonan_id' => $request->id,
        'user_id' => $resident->id,
        'rating_kecepatan' => 5,
        'rating_keramahan' => 4,
        'rating_kejelasan' => 4,
        'komentar' => 'Pelayanan cepat dan ramah.',
    ]);

    $workbook = exportedWorkbook($this->actingAs($admin)->get(route('rekap.export', [
        'periode' => 'custom',
        'start' => '2026-03-01',
        'end' => '2026-03-20',
    ])));

    $data = $workbook->getSheetByName('Data permohonan');
    $summary = $workbook->getSheetByName('Ringkasan');

    expect($data->getCell('A1')->getValue())->toBe('Nomor')
        ->and($data->getCell('B1')->getValue())->toBe('Tanggal diterima')
        ->and($data->getCell('C1')->getValue())->toBe('Pemohon')
        ->and($data->getCell('D1')->getValue())->toBe('Jenis surat')
        ->and($data->getCell('E1')->getValue())->toBe('Petugas')
        ->and($data->getCell('F1')->getValue())->toBe('Status')
        ->and($data->getCell('G1')->getValue())->toBe('Tanggal selesai')
        ->and($data->getCell('H1')->getValue())->toBe('Durasi (jam)')
        ->and($data->getCell('I1')->getValue())->toBe('Batas waktu')
        ->and($data->getCell('J1')->getValue())->toBe('Keterlambatan')
        ->and($data->getCell('K1')->getValue())->toBe('Skor kepuasan')
        ->and($data->getCell('A2')->getValue())->toBe($request->nomor)
        ->and($data->getCell('C2')->getValue())->toBe('Sari Wulandari')
        ->and($data->getCell('D2')->getValue())->toBe('Surat Keterangan Domisili')
        ->and($data->getCell('E2')->getValue())->toBe('Petugas Satu')
        ->and($data->getCell('F2')->getValue())->toBe('Selesai')
        ->and((float) $data->getCell('H2')->getValue())->toBe(28.0)
        ->and($data->getCell('J2')->getValue())->toBe('Terlambat')
        ->and((float) $data->getCell('K2')->getValue())->toBe(4.33)
        ->and(ExcelDate::excelToDateTimeObject($data->getCell('B2')->getValue())->format('Y-m-d H:i'))->toBe('2026-03-02 08:00')
        ->and(ExcelDate::excelToDateTimeObject($data->getCell('G2')->getValue())->format('Y-m-d H:i'))->toBe('2026-03-03 12:00')
        ->and(ExcelDate::excelToDateTimeObject($data->getCell('I2')->getValue())->format('Y-m-d H:i'))->toBe('2026-03-03 08:00')
        ->and($data->getColumnDimension('A')->getWidth())->toBe(22.0)
        ->and($data->getColumnDimension('C')->getWidth())->toBe(26.0)
        ->and($data->getColumnDimension('K')->getWidth())->toBe(15.0)
        ->and($data->getFreezePane())->toBe('A2')
        ->and(summaryValue($summary, 'Survei terisi'))->toBe(1)
        ->and((float) summaryValue($summary, 'Rata-rata skor kepuasan'))->toBe(4.33);
});

it('exports an empty result with headers and zero aggregates', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $admin = User::factory()->admin()->create();

    $workbook = exportedWorkbook($this->actingAs($admin)->get(route('rekap.export', [
        'periode' => 'custom',
        'start' => '2026-03-01',
        'end' => '2026-03-20',
    ])));

    $data = $workbook->getSheetByName('Data permohonan');
    $summary = $workbook->getSheetByName('Ringkasan');

    expect($data->getHighestDataRow())->toBe(1)
        ->and($data->getCell('K1')->getValue())->toBe('Skor kepuasan')
        ->and(summaryValue($summary, 'Total permohonan'))->toBe(0)
        ->and(summaryValue($summary, 'Tingkat penyelesaian (%)'))->toBe('—')
        ->and(summaryValue($summary, 'Tingkat ketepatan waktu (%)'))->toBe('—')
        ->and(summaryValue($summary, 'Rata-rata durasi (jam)'))->toBe('—')
        ->and(summaryValue($summary, 'Median durasi (jam)'))->toBe('—')
        ->and(summaryValue($summary, 'Durasi terlama (jam)'))->toBe('—')
        ->and(summaryValue($summary, 'Survei terisi'))->toBe(0)
        ->and(summaryValue($summary, 'Rata-rata skor kepuasan'))->toBe('—');
});

it('applies search and lateness filters to the export', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $admin = User::factory()->admin()->create();
    $officer = User::factory()->perangkatDesa()->create();
    $letterType = LetterType::factory()->create();

    $late = exportRequest($letterType, [
        'nomor' => 'SD-20260302-0001',
        'nama_pemohon' => 'Sari Wulandari',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'selesai_at' => '2026-03-03 12:00:00',
        'petugas_id' => $officer->id,
    ]);
    exportRequest($letterType, [
        'nomor' => 'SD-20260302-0002',
        'nama_pemohon' => 'Sari Wulandari',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'selesai_at' => '2026-03-02 16:00:00',
        'petugas_id' => $officer->id,
    ]);
    exportRequest($letterType, [
        'nomor' => 'SD-20260302-0003',
        'nama_pemohon' => 'Budi Santoso',
        'status' => RequestStatus::Selesai,
        'diterima_at' => '2026-03-02 08:00:00',
        'due_at' => '2026-03-03 08:00:00',
        'selesai_at' => '2026-03-03 12:00:00',
        'petugas_id' => $officer->id,
    ]);

    $workbook = exportedWorkbook($this->actingAs($admin)->get(route('rekap.export', [
        'periode' => 'custom',
        'start' => '2026-03-01',
        'end' => '2026-03-20',
        'q' => 'sari',
        'keterlambatan' => 'terlambat',
    ])));

    $data = $workbook->getSheetByName('Data permohonan');

    expect($data->getHighestDataRow())->toBe(2)
        ->and($data->getCell('A2')->getValue())->toBe($late->nomor)
        ->and($data->getCell('J2')->getValue())->toBe('Terlambat')
        ->and(summaryValue($workbook->getSheetByName('Ringkasan'), 'Total permohonan'))->toBe(1);
});

it('allows every report role to export but not residents', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-03-20 12:00:00'));

    $params = [
        'periode' => 'custom',
        'start' => '2026-03-01',
        'end' => '2026-03-20',
    ];

    foreach ([User::factory()->admin()->create(), User::factory()->perangkatDesa()->create(), User::factory()->kepalaDesa()->create()] as $user) {
        $this->actingAs($user)
            ->get(route('rekap.export', $params))
            ->assertOk();
    }

    $this->actingAs(User::factory()->warga()->create())
        ->get(route('rekap.export', $params))
        ->assertForbidden();
});

it('validates export filters', function (): void {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('rekap.export', ['periode' => 'custom', 'start' => '2026-03-10']))
        ->assertSessionHasErrors('end');

    $this->actingAs($admin)
        ->get(route('rekap.export', ['status' => 'menunggu']))
        ->assertSessionHasErrors('status');
});
