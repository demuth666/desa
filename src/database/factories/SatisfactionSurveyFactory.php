<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SatisfactionSurvey;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;

/**
 * @extends Factory<SatisfactionSurvey>
 */
class SatisfactionSurveyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'permohonan_id' => null,
            'user_id' => null,
            'rating_kecepatan' => fake()->numberBetween(1, 5),
            'rating_keramahan' => fake()->numberBetween(1, 5),
            'rating_kejelasan' => fake()->numberBetween(1, 5),
            'skor_rata' => null,
            'komentar' => fake()->optional()->sentence(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (SatisfactionSurvey $survey): void {
            if ($survey->permohonan_id === null) {
                $resident = User::factory()->warga()->create();
                $serviceRequest = ServiceRequest::factory()->forUser($resident)->selesai()->create();

                $survey->permohonan_id = $serviceRequest->id;
                $survey->user_id ??= $resident->id;
            }

            if ($survey->user_id === null) {
                $survey->user_id = ServiceRequest::query()
                    ->whereKey($survey->permohonan_id)
                    ->value('user_id');
            }

            if ($survey->user_id === null) {
                throw new LogicException('Surveys require a request linked to a resident.');
            }

            if ($survey->skor_rata === null) {
                $survey->skor_rata = round(
                    ($survey->rating_kecepatan + $survey->rating_keramahan + $survey->rating_kejelasan) / 3,
                    2,
                );
            }
        });
    }
}
