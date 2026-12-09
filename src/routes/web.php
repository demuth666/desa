<?php

declare(strict_types=1);

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LetterTypeController;
use App\Http\Controllers\OwnServiceRequestController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SatisfactionSurveyController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VillageController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth', 'role:admin,perangkat_desa,bidang_umum,admin_bidang,kepala_desa'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('permohonan', [ServiceRequestController::class, 'index'])->name('permohonan.index');
    Route::get('permohonan/{serviceRequest}', [ServiceRequestController::class, 'show'])
        ->whereNumber('serviceRequest')
        ->name('permohonan.show');
    Route::get('permohonan/{serviceRequest}/dokumen/{document}', [ServiceRequestController::class, 'showDocument'])
        ->whereNumber(['serviceRequest', 'document'])
        ->name('permohonan.document.show');
    Route::get('permohonan/{serviceRequest}/berkas-profil/{jenis}', [ServiceRequestController::class, 'showProfileDocument'])
        ->whereNumber('serviceRequest')
        ->where('jenis', '[a-z_]+')
        ->name('permohonan.profile-document.show');

    Route::get('rekap', [ReportController::class, 'index'])->name('rekap.index');
    Route::get('rekap/ekspor', [ReportController::class, 'export'])->name('rekap.export');
});

Route::middleware(['auth', 'role:admin,perangkat_desa,bidang_umum,admin_bidang'])->group(function () {
    Route::get('permohonan/create', [ServiceRequestController::class, 'create'])->name('permohonan.create');
    Route::post('permohonan', [ServiceRequestController::class, 'store'])->name('permohonan.store');
    Route::patch('permohonan/{serviceRequest}/status', [ServiceRequestController::class, 'updateStatus'])
        ->whereNumber('serviceRequest')
        ->name('permohonan.update-status');
    Route::post('permohonan/{serviceRequest}/verifikasi', [ServiceRequestController::class, 'verifyDocuments'])
        ->whereNumber('serviceRequest')
        ->name('permohonan.verify-documents');
    Route::post('permohonan/{serviceRequest}/pesan', [ServiceRequestController::class, 'storeMessage'])
        ->whereNumber('serviceRequest')
        ->name('permohonan.messages.store');

    Route::get('impor', [ImportController::class, 'index'])->name('impor.index');
    Route::get('impor/templat', [ImportController::class, 'template'])->name('impor.template');
    Route::post('impor/pratinjau', [ImportController::class, 'preview'])->name('impor.preview');
    Route::post('impor', [ImportController::class, 'store'])->name('impor.store');
    Route::get('impor/laporan-gagal/{token}', [ImportController::class, 'failureReport'])
        ->where('token', '[A-Za-z0-9]+')
        ->name('impor.failure-report');
});

Route::middleware(['auth', 'role:warga'])->group(function () {
    Route::get('permohonan-saya', [OwnServiceRequestController::class, 'index'])->name('permohonan-saya.index');
    Route::get('permohonan-saya/create', [OwnServiceRequestController::class, 'create'])->name('permohonan-saya.create');
    Route::post('permohonan-saya', [OwnServiceRequestController::class, 'store'])->name('permohonan-saya.store');
    Route::get('permohonan-saya/{serviceRequest}', [OwnServiceRequestController::class, 'show'])
        ->whereNumber('serviceRequest')
        ->name('permohonan-saya.show');
    Route::get('permohonan-saya/{serviceRequest}/dokumen/{document}', [OwnServiceRequestController::class, 'showDocument'])
        ->whereNumber(['serviceRequest', 'document'])
        ->name('permohonan-saya.document.show');
    Route::post('permohonan-saya/{serviceRequest}/revisi', [OwnServiceRequestController::class, 'resubmit'])
        ->whereNumber('serviceRequest')
        ->name('permohonan-saya.resubmit');
    Route::post('permohonan-saya/{serviceRequest}/pesan', [OwnServiceRequestController::class, 'storeMessage'])
        ->whereNumber('serviceRequest')
        ->name('permohonan-saya.messages.store');
    Route::patch('permohonan-saya/{serviceRequest}/batalkan', [OwnServiceRequestController::class, 'cancel'])
        ->whereNumber('serviceRequest')
        ->name('permohonan-saya.cancel');
    Route::post('permohonan-saya/{serviceRequest}/survei', [SatisfactionSurveyController::class, 'store'])
        ->whereNumber('serviceRequest')
        ->name('permohonan-saya.survey.store');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('desa', [VillageController::class, 'index'])->name('desa.index');
    Route::post('desa', [VillageController::class, 'store'])->name('desa.store');
    Route::put('desa/{village}', [VillageController::class, 'update'])
        ->whereNumber('village')
        ->name('desa.update');
    Route::patch('desa/{village}/status', [VillageController::class, 'updateStatus'])
        ->whereNumber('village')
        ->name('desa.update-status');
    Route::delete('desa/{village}', [VillageController::class, 'destroy'])
        ->whereNumber('village')
        ->name('desa.destroy');

    Route::get('jenis-surat', [LetterTypeController::class, 'index'])->name('jenis-surat.index');
    Route::post('jenis-surat', [LetterTypeController::class, 'store'])->name('jenis-surat.store');
    Route::put('jenis-surat/{letterType}', [LetterTypeController::class, 'update'])->name('jenis-surat.update');
    Route::patch('jenis-surat/{letterType}/status', [LetterTypeController::class, 'updateStatus'])->name('jenis-surat.update-status');
    Route::delete('jenis-surat/{letterType}', [LetterTypeController::class, 'destroy'])->name('jenis-surat.destroy');

    Route::get('pengguna', [UserController::class, 'index'])->name('pengguna.index');
    Route::post('pengguna', [UserController::class, 'store'])->name('pengguna.store');
    Route::put('pengguna/{user}', [UserController::class, 'update'])
        ->whereNumber('user')
        ->name('pengguna.update');
    Route::patch('pengguna/{user}/status', [UserController::class, 'updateStatus'])
        ->whereNumber('user')
        ->name('pengguna.update-status');
    Route::patch('pengguna/{user}/password', [UserController::class, 'resetPassword'])
        ->whereNumber('user')
        ->name('pengguna.reset-password');
    Route::delete('pengguna/{user}', [UserController::class, 'destroy'])
        ->whereNumber('user')
        ->name('pengguna.destroy');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
