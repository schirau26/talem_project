<?php

namespace App\Models;

use Database\Factories\ReceivedPaymentMethodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'requires_reference',
    'is_active',
    'sort_order',
])]
class ReceivedPaymentMethod extends Model
{
    /** @use HasFactory<ReceivedPaymentMethodFactory> */
    use HasFactory;

    /**
     * @var string
     */
    protected $table = 'payment_methods';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'requires_reference' => false,
        'is_active' => true,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requires_reference' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'payment_method_id');
    }

    /**
     * Match the label helper used by the old received-method enum.
     */
    public function getLabel(): string
    {
        return $this->name;
    }

    /**
     * @param  Builder<ReceivedPaymentMethod>  $query
     * @return Builder<ReceivedPaymentMethod>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * @param  Builder<ReceivedPaymentMethod>  $query
     * @return Builder<ReceivedPaymentMethod>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
