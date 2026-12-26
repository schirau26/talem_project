<?php

namespace App\Models;

use Database\Factories\FeeScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'academic_year_id',
    'due_day',
])]
class FeeSchedule extends Model
{
    /** @use HasFactory<FeeScheduleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_day' => 'integer',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * Find the fee schedule for an academic year.
     */
    public static function forAcademicYear(?int $academicYearId): ?self
    {
        if ($academicYearId === null) {
            return null;
        }

        return static::query()
            ->where('academic_year_id', $academicYearId)
            ->first();
    }
}
