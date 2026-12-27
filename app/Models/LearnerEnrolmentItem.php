<?php

namespace App\Models;

use App\Enums\LearnerEnrolmentItemStatus;
use Database\Factories\LearnerEnrolmentItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'learner_id',
    'application_id',
    'academic_year_id',
    'enrolment_item_id',
    'amount',
    'status',
    'recorded_on',
    'recorded_by_user_id',
    'notes',
    'archived_at',
])]
class LearnerEnrolmentItem extends Model
{
    /** @use HasFactory<LearnerEnrolmentItemFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'outstanding',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => LearnerEnrolmentItemStatus::class,
            'recorded_on' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<LearnerEnrolmentItem>  $query
     * @return Builder<LearnerEnrolmentItem>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<LearnerEnrolmentItem>  $query
     * @return Builder<LearnerEnrolmentItem>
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

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function enrolmentItem(): BelongsTo
    {
        return $this->belongsTo(EnrolmentItem::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    /**
     * @param  Builder<LearnerEnrolmentItem>  $query
     * @return Builder<LearnerEnrolmentItem>
     */
    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->where('status', LearnerEnrolmentItemStatus::Outstanding);
    }

    /**
     * Limit rows to catalog items that still appear on the child's live school list.
     *
     * @param  Builder<LearnerEnrolmentItem>  $query
     * @return Builder<LearnerEnrolmentItem>
     */
    public function scopeForCurrentCatalog(Builder $query): Builder
    {
        return $query->whereHas('enrolmentItem', function (Builder $query): void {
            $query->where('is_active', true)
                ->where(function (Builder $query): void {
                    $query->whereNull('school_class_id')
                        ->orWhereExists(function ($exists): void {
                            $exists->selectRaw('1')
                                ->from('applications')
                                ->whereColumn('applications.id', 'learner_enrolment_items.application_id')
                                ->whereColumn('applications.school_class_id', 'enrolment_items.school_class_id');
                        });
                });
        });
    }

    public function isOutstanding(): bool
    {
        return $this->status === LearnerEnrolmentItemStatus::Outstanding;
    }
}
