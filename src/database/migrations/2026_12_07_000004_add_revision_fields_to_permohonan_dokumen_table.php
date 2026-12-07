<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan_dokumen', function (Blueprint $table) {
            $table->string('sumber', 20)->default('unggah')->after('ukuran_byte');
            $table->boolean('perlu_revisi')->default(false)->after('sumber');
            $table->string('catatan_revisi', 255)->nullable()->after('perlu_revisi');
        });
    }

    public function down(): void
    {
        Schema::table('permohonan_dokumen', function (Blueprint $table) {
            $table->dropColumn(['sumber', 'perlu_revisi', 'catatan_revisi']);
        });
    }
};
