<?php

namespace App\Models;

use Database\Factories\AcademicYearFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'starts_on', 'ends_on', 'is_current'])]
class AcademicYear extends Model
{
    /** @use HasFactory<AcademicYearFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function feeSchedule(): HasOne
    {
        return $this->hasOne(FeeSchedule::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function learnerEnrolmentItems(): HasMany
    {
        return $this->hasMany(LearnerEnrolmentItem::class);
    }

    public function teachers(): BelongsToMany
    {
        return $this->belongsToMany(Teacher::class, 'academic_year_school_class_teacher')
            ->withPivot('school_class_id')
            ->withTimestamps();
    }

    public function termDates(): HasMany
    {
        return $this->hasMany(TermDate::class);
    }

    public function isInUse(): bool
    {
        return $this->applications()->exists()
            || $this->invoices()->exists()
            || $this->feeSchedule()->exists()
            || $this->learnerEnrolmentItems()->exists()
            || $this->teachers()->exists()
            || $this->termDates()->exists();
    }
}
