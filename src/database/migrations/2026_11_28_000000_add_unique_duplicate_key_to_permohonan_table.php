<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // PRD F7 defines a duplicate as the same NIK, letter type, and received
        // time. The unique index is the final guard behind the importer's
        // pre-check, so two concurrent confirmations cannot insert twins.
        Schema::table('permohonan', function (Blueprint $table) {
            $table->unique(
                ['nik_pemohon', 'jenis_surat_id', 'diterima_at'],
                'permohonan_duplicate_key_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('permohonan', function (Blueprint $table) {
            $table->dropUnique('permohonan_duplicate_key_unique');
        });
    }
};
