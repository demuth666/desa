<?php

declare(strict_types=1);

use App\Enums\RequestMessageType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permohonan_pesan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipe', 20)->default(RequestMessageType::Komentar->value);
            $table->text('pesan');
            $table->timestamps();

            $table->index(['permohonan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permohonan_pesan');
    }
};
