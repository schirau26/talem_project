<?php

namespace App\Models;

use App\Enums\Gender;
use App\Support\LearnerAccount;
use Database\Factories\LearnerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['first_names', 'surname', 'date_of_birth', 'gender', 'nationality', 'home_language', 'passport_photo_path', 'student_number'])]
class Learner extends Model
{
    /** @use HasFactory<LearnerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'gender' => Gender::class,
        ];
    }

    /**
     * Age is derived from the date of birth so it stays correct after each birthday.
     *
     * @return Attribute<int|null, never>
     */
    protected function age(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->date_of_birth?->age);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->first_names.' '.$this->surname));
    }

    /**
     * Dropdown label that includes the student number when one has been assigned.
     */
    public function filterLabel(): string
    {
        if (filled($this->student_number)) {
            return $this->student_number.' · '.$this->full_name;
        }

        return $this->full_name;
    }

    /**
     * Match a full or partial student number such as NM001.
     *
     * @param  Builder<Learner>  $query
     * @return Builder<Learner>
     */
    public function scopeStudentNumber(Builder $query, string $studentNumber): Builder
    {
        return $query->where('student_number', 'like', '%'.$studentNumber.'%');
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'learner_guardian')
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * Prefer the current academic year's application, then the latest year on file.
     */
    public function currentApplication(): ?Application
    {
        $this->loadMissing(['applications.academicYear', 'applications.schoolClass']);

        $liveApplications = $this->applications
            ->filter(fn (Application $application): bool => $application->archived_at === null)
            ->sortByDesc(fn (Application $application): string => (string) ($application->academicYear?->name ?? ''));

        $applications = $liveApplications->isNotEmpty()
            ? $liveApplications
            : $this->applications->sortByDesc(fn (Application $application): string => (string) ($application->academicYear?->name ?? ''));

        return $applications->first(
            fn (Application $application): bool => (bool) $application->academicYear?->is_current,
        ) ?? $applications->first();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function learnerEnrolmentItems(): HasMany
    {
        return $this->hasMany(LearnerEnrolmentItem::class);
    }

    public function balance(): string
    {
        $this->loadMissing(['invoices.allocations.payment', 'payments']);

        return LearnerAccount::balance($this);
    }

    public function arrearsAmount(): string
    {
        $this->loadMissing(['invoices.allocations.payment']);

        return LearnerAccount::arrears($this);
    }
}
