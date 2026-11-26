<?php

declare(strict_types=1);

use App\Enums\RequestStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permohonan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->unique();
            $table->foreignId('user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('nama_pemohon');
            $table->string('nik_pemohon', 16);
            $table->string('no_hp_pemohon', 20)->nullable();
            $table->foreignId('jenis_surat_id')->index()->constrained('jenis_surat')->restrictOnDelete();
            $table->text('keterangan')->nullable();
            $table->string('status', 20)->default(RequestStatus::Diterima->value)->index();
            $table->string('sumber', 20);
            $table->foreignId('petugas_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->timestamp('diterima_at')->index();
            $table->timestamp('diproses_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamp('due_at')->index();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permohonan');
    }
};
