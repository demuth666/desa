<?php

declare(strict_types=1);

use App\Enums\PhotoBackground;
use App\Enums\VillageDivision;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_surat', function (Blueprint $table) {
            $table->string('bidang', 30)->default(VillageDivision::Pelayanan->value)->after('sla_jam');
            $table->string('warna_pas_foto', 20)->default(PhotoBackground::TidakPerlu->value)->after('bidang');
        });
    }

    public function down(): void
    {
        Schema::table('jenis_surat', function (Blueprint $table) {
            $table->dropColumn(['bidang', 'warna_pas_foto']);
        });
    }
};
