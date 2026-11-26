<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RequestStatus;
use App\Models\RequestStatusLog;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RequestStatusLog>
 */
class RequestStatusLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'permohonan_id' => ServiceRequest::factory(),
            'status_dari' => null,
            'status_ke' => RequestStatus::Diterima,
            'diubah_oleh' => User::factory(),
            'catatan' => null,
        ];
    }
}
