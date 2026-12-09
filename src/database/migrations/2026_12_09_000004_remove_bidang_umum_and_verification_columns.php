<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Enums\VillageDivision;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'bidang_umum')
            ->update([
                'role' => UserRole::PerangkatDesa->value,
                'bidang' => null,
            ]);

        DB::table('users')
            ->where('bidang', 'umum')
            ->update(['bidang' => null]);

        DB::table('jenis_surat')
            ->where('bidang', 'umum')
            ->update(['bidang' => VillageDivision::Pelayanan->value]);

        DB::table('permohonan')
            ->where('bidang', 'umum')
            ->update(['bidang' => VillageDivision::Pelayanan->value]);

        Schema::table('permohonan', function (Blueprint $table) {
            if (Schema::hasColumn('permohonan', 'diverifikasi_umum_oleh')) {
                $table->dropConstrainedForeignId('diverifikasi_umum_oleh');
            }

            $columns = array_values(array_filter(
                [
                    'verifikasi_umum_status',
                    'verifikasi_umum_catatan',
                    'diverifikasi_umum_at',
                ],
                static fn (string $column): bool => Schema::hasColumn('permohonan', $column),
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }

    public function down(): void
    {
        Schema::table('permohonan', function (Blueprint $table) {
            $table->string('verifikasi_umum_status', 20)->default('menunggu')->after('catatan');
            $table->text('verifikasi_umum_catatan')->nullable()->after('verifikasi_umum_status');
            $table->foreignId('diverifikasi_umum_oleh')->nullable()->after('verifikasi_umum_catatan')->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_umum_at')->nullable()->after('diverifikasi_umum_oleh');
        });
    }
};
