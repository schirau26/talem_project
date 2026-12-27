<?php

namespace App\Models;

use Database\Factories\SchoolListFeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'code',
    'name',
    'amount',
    'reregistration_amount',
    'sort_order',
    'is_active',
])]
class SchoolListFee extends Model
{
    /** @use HasFactory<SchoolListFeeFactory> */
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
            'amount' => 'decimal:2',
            'reregistration_amount' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<SchoolListFee>  $query
     * @return Builder<SchoolListFee>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Price used when an invoice is created for this fee.
     */
    public function amountFor(bool $isReregistration): string
    {
        if ($isReregistration && $this->reregistration_amount !== null) {
            return (string) $this->reregistration_amount;
        }

        return (string) $this->amount;
    }
}
