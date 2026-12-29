<?php

namespace App\Models;

use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'application_number',
    'learner_id',
    'academic_year_id',
    'school_class_id',
    'starts_on',
    'is_reregistration',
    'health_condition',
    'emergency_transport_allowed',
    'declaration_accepted',
    'signed_on',
    'signed_by_guardian_id',
    'application_form_path',
    'financial_agreement_path',
    'parent_id_document_path',
    'birth_certificate_path',
    'archived_at',
])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_reregistration' => false,
        'declaration_accepted' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'is_reregistration' => 'boolean',
            'emergency_transport_allowed' => 'boolean',
            'declaration_accepted' => 'boolean',
            'signed_on' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Application>  $query
     * @return Builder<Application>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<Application>  $query
     * @return Builder<Application>
     */
    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function signedByGuardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'signed_by_guardian_id');
    }

    public function financialAgreement(): HasOne
    {
        return $this->hasOne(FinancialAgreement::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function learnerEnrolmentItems(): HasMany
    {
        return $this->hasMany(LearnerEnrolmentItem::class);
    }

    /**
     * Temporary unique number used until the database assigns an id.
     */
    public static function pendingNumber(): string
    {
        return 'PENDING-'.Str::ulid();
    }

    /**
     * Build the searchable application number from the academic year and row id.
     *
     * Example: year 2027 and id 9 becomes TALEM-2027-0009.
     */
    public static function numberFromId(AcademicYear $academicYear, int $id): string
    {
        return sprintf('TALEM-%s-%04d', $academicYear->name, $id);
    }

    /**
     * Replace the temporary number with the id-based application number.
     */
    public function assignNumberFromId(): void
    {
        $this->loadMissing('academicYear');

        $academicYear = $this->academicYear;

        if ($academicYear === null) {
            return;
        }

        $this->update([
            'application_number' => static::numberFromId($academicYear, $this->id),
        ]);
    }
}
