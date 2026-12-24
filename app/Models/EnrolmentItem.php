<?php

namespace App\Models;

use App\Enums\EnrolmentItemKind;
use App\Enums\Gender;
use Database\Factories\EnrolmentItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'name',
    'kind',
    'amount',
    'reregistration_amount',
    'gender',
    'term_number',
    'description',
    'sort_order',
    'is_active',
])]
class EnrolmentItem extends Model
{
    /** @use HasFactory<EnrolmentItemFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => EnrolmentItemKind::class,
            'amount' => 'decimal:2',
            'reregistration_amount' => 'decimal:2',
            'gender' => Gender::class,
            'term_number' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function learnerEnrolmentItems(): HasMany
    {
        return $this->hasMany(LearnerEnrolmentItem::class);
    }

    /**
     * Limit the catalog to active items that apply to this learner.
     *
     * @param  Builder<EnrolmentItem>  $query
     * @return Builder<EnrolmentItem>
     */
    public function scopeForLearner(Builder $query, Learner $learner): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $query) use ($learner): void {
                $query->whereNull('gender');

                if ($learner->gender !== null) {
                    $query->orWhere('gender', $learner->gender);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function amountFor(bool $isReregistration): ?string
    {
        if ($this->kind !== EnrolmentItemKind::Paid) {
            return null;
        }

        if ($isReregistration && $this->reregistration_amount !== null) {
            return (string) $this->reregistration_amount;
        }

        return $this->amount !== null ? (string) $this->amount : null;
    }
}
