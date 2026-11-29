<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\SatisfactionSurveyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SatisfactionSurvey extends Model
{
    /** @use HasFactory<SatisfactionSurveyFactory> */
    use HasFactory;

    protected $table = 'survei_kepuasan';

    /**
     * Keep the stored average consistent for every write path.
     */
    protected static function booted(): void
    {
        static::saving(function (SatisfactionSurvey $survey): void {
            $survey->skor_rata = self::averageScore(
                $survey->rating_kecepatan,
                $survey->rating_keramahan,
                $survey->rating_kejelasan,
            );
        });
    }

    /**
     * The survey score is the rounded average of its three ratings.
     */
    public static function averageScore(int $speed, int $friendliness, int $clarity): float
    {
        return round(($speed + $friendliness + $clarity) / 3, 2);
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'permohonan_id',
        'user_id',
        'rating_kecepatan',
        'rating_keramahan',
        'rating_kejelasan',
        'skor_rata',
        'komentar',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating_kecepatan' => 'integer',
            'rating_keramahan' => 'integer',
            'rating_kejelasan' => 'integer',
            'skor_rata' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<ServiceRequest, $this>
     */
    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'permohonan_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
