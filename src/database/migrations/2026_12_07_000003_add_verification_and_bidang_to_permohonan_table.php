<?php

declare(strict_types=1);

use App\Enums\VerificationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan', function (Blueprint $table) {
            $table->string('alamat_pemohon', 255)->nullable()->after('no_hp_pemohon');
            $table->string('bidang', 30)->nullable()->after('jenis_surat_id')->index();
            $table->string('verifikasi_umum_status', 20)->default(VerificationStatus::Menunggu->value)->after('catatan');
            $table->text('verifikasi_umum_catatan')->nullable()->after('verifikasi_umum_status');
            $table->foreignId('diverifikasi_umum_oleh')->nullable()->after('verifikasi_umum_catatan')->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_umum_at')->nullable()->after('diverifikasi_umum_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('permohonan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diverifikasi_umum_oleh');
            $table->dropColumn([
                'alamat_pemohon',
                'bidang',
                'verifikasi_umum_status',
                'verifikasi_umum_catatan',
                'diverifikasi_umum_at',
            ]);
        });
    }
};
