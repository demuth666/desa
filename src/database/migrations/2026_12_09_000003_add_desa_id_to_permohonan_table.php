<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan', function (Blueprint $table): void {
            $table->foreignId('desa_id')
                ->nullable()
                ->after('user_id')
                ->constrained('desa')
                ->restrictOnDelete();

            $table->index('desa_id');
        });
    }

    public function down(): void
    {
        Schema::table('permohonan', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('desa_id');
        });
    }
};
