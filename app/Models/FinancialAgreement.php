<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Database\Factories\FinancialAgreementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'application_id',
    'payment_method',
    'amount_per_month',
    'payment_starts_on',
    'signed_by_guardian_id',
    'signed_on',
])]
class FinancialAgreement extends Model
{
    /** @use HasFactory<FinancialAgreementFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_method' => PaymentMethod::class,
            'amount_per_month' => 'decimal:2',
            'payment_starts_on' => 'date',
            'signed_on' => 'date',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function signedByGuardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class, 'signed_by_guardian_id');
    }
}
