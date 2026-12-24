<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Database\Factories\FeeScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'academic_year_id',
    'school_class_id',
    'payment_method',
    'amount',
    'due_day',
    'is_active',
])]
class FeeSchedule extends Model
{
    /** @use HasFactory<FeeScheduleFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'due_day' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * Find the active price for a year, class, and payment plan.
     * A class-specific row wins over the all-classes row.
     */
    public static function matching(?int $academicYearId, ?int $schoolClassId, PaymentMethod $paymentMethod): ?self
    {
        if ($academicYearId === null) {
            return null;
        }

        return static::query()
            ->where('is_active', true)
            ->where('academic_year_id', $academicYearId)
            ->where('payment_method', $paymentMethod)
            ->where(function (Builder $query) use ($schoolClassId): void {
                $query->whereNull('school_class_id');

                if ($schoolClassId !== null) {
                    $query->orWhere('school_class_id', $schoolClassId);
                }
            })
            ->orderByRaw('school_class_id is null')
            ->orderBy('id')
            ->first();
    }

    public static function defaultAmountFor(?int $academicYearId, ?int $schoolClassId, PaymentMethod $paymentMethod): string
    {
        return static::matching($academicYearId, $schoolClassId, $paymentMethod)?->amount
            ?? $paymentMethod->defaultAmount();
    }
}
