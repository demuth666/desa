<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('bidang', 30)->nullable()->after('role');
            $table->string('npwp', 30)->nullable()->after('alamat');
            $table->string('pendidikan_terakhir', 30)->nullable()->after('npwp');
            $table->string('foto_ktp_path')->nullable()->after('pendidikan_terakhir');
            $table->string('pas_foto_biru_path')->nullable()->after('foto_ktp_path');
            $table->string('pas_foto_merah_path')->nullable()->after('pas_foto_biru_path');
            $table->string('foto_npwp_path')->nullable()->after('pas_foto_merah_path');
            $table->string('dokumen_pendidikan_path')->nullable()->after('foto_npwp_path');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'bidang',
                'npwp',
                'pendidikan_terakhir',
                'foto_ktp_path',
                'pas_foto_biru_path',
                'pas_foto_merah_path',
                'foto_npwp_path',
                'dokumen_pendidikan_path',
            ]);
        });
    }
};
