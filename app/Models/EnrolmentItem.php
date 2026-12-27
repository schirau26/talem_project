<?php

namespace App\Models;

use App\Enums\EnrolmentItemKind;
use App\Enums\Gender;
use Database\Factories\EnrolmentItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'code',
    'name',
    'kind',
    'amount',
    'reregistration_amount',
    'gender',
    'school_class_id',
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

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * Limit the catalog to active items that apply to this application.
     *
     * @param  Builder<EnrolmentItem>  $query
     * @return Builder<EnrolmentItem>
     */
    public function scopeForApplication(Builder $query, Application $application): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $query) use ($application): void {
                $query->whereNull('school_class_id');

                if ($application->school_class_id !== null) {
                    $query->orWhere('school_class_id', $application->school_class_id);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Whether this catalog item belongs on the given application's live school list.
     */
    public function appliesToApplication(Application $application): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return $this->school_class_id === null
            || $this->school_class_id === $application->school_class_id;
    }

    /**
     * Staff-facing label for the Applies to dropdown.
     */
    public function appliesToLabel(): string
    {
        return $this->schoolClass?->name ?? 'All classes';
    }

    /**
     * Build a unique catalog code from the item name.
     */
    public static function uniqueCodeFromName(string $name): string
    {
        $base = Str::slug($name, '_');

        if ($base === '') {
            $base = 'item';
        }

        $code = $base;
        $suffix = 2;

        while (static::query()->where('code', $code)->exists()) {
            $code = $base.'_'.$suffix;
            $suffix++;
        }

        return $code;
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
