<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Support\LearnerAccount;
use Carbon\CarbonInterface;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'learner_id',
    'application_id',
    'academic_year_id',
    'code',
    'description',
    'amount',
    'due_on',
    'status',
    'period_start',
    'period_end',
    'archived_at',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'unpaid',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_on' => 'date',
            'status' => InvoiceStatus::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Invoice>  $query
     * @return Builder<Invoice>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<Invoice>  $query
     * @return Builder<Invoice>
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

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /**
     * Amount already applied from recorded payments.
     *
     * @return Attribute<string, never>
     */
    protected function amountPaid(): Attribute
    {
        return Attribute::get(function (): string {
            $paid = $this->allocations
                ->filter(fn (PaymentAllocation $allocation): bool => $allocation->payment?->status === PaymentStatus::Recorded)
                ->reduce(
                    fn (string $carry, PaymentAllocation $allocation): string => LearnerAccount::add($carry, (string) $allocation->amount),
                    '0.00',
                );

            return $paid;
        });
    }

    /**
     * Amount still owed on this invoice.
     *
     * @return Attribute<string, never>
     */
    protected function amountDue(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->status === InvoiceStatus::Cancelled) {
                return '0.00';
            }

            $due = LearnerAccount::subtract((string) $this->amount, $this->amount_paid);

            return LearnerAccount::compare($due, '0.00') < 0 ? '0.00' : $due;
        });
    }

    public function isOverdue(): bool
    {
        return $this->archived_at === null
            && $this->status !== InvoiceStatus::Cancelled
            && $this->status !== InvoiceStatus::Paid
            && $this->due_on !== null
            && $this->due_on->lt(today());
    }

    /**
     * Recalculate unpaid, partial, or paid from recorded allocations.
     */
    public function refreshStatus(): void
    {
        if ($this->status === InvoiceStatus::Cancelled) {
            return;
        }

        $this->load(['allocations.payment']);

        $paid = $this->amount_paid;
        $amount = LearnerAccount::normalize((string) $this->amount);

        $status = match (true) {
            LearnerAccount::compare($paid, '0.00') <= 0 => InvoiceStatus::Unpaid,
            LearnerAccount::compare($paid, $amount) >= 0 => InvoiceStatus::Paid,
            default => InvoiceStatus::Partial,
        };

        $this->update(['status' => $status]);
    }

    /**
     * @param  Builder<Invoice>  $query
     * @return Builder<Invoice>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query
            ->whereNull('archived_at')
            ->whereIn('status', [InvoiceStatus::Unpaid, InvoiceStatus::Partial]);
    }

    /**
     * Unpaid or partial invoices whose due date is before today.
     *
     * @param  Builder<Invoice>  $query
     * @return Builder<Invoice>
     */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->whereNull('archived_at')
            ->whereNotIn('status', [InvoiceStatus::Cancelled, InvoiceStatus::Paid])
            ->whereNotNull('due_on')
            ->whereDate('due_on', '<', today());
    }

    /**
     * @param  Builder<Invoice>  $query
     * @return Builder<Invoice>
     */
    public function scopeNotCancelled(Builder $query): Builder
    {
        return $query->where('status', '!=', InvoiceStatus::Cancelled);
    }

    /**
     * Monthly or term school-fee invoices.
     *
     * @param  Builder<Invoice>  $query
     * @return Builder<Invoice>
     */
    public function scopeTuition(Builder $query): Builder
    {
        return $query->whereNull('code');
    }

    /**
     * One-off school-list fee invoices.
     *
     * @param  Builder<Invoice>  $query
     * @return Builder<Invoice>
     */
    public function scopeSchoolListFee(Builder $query): Builder
    {
        return $query->whereNotNull('code');
    }

    public function isTuition(): bool
    {
        return $this->code === null;
    }

    /**
     * Invoices whose billing period has started on or before the given date.
     *
     * @param  Builder<Invoice>  $query
     * @return Builder<Invoice>
     */
    public function scopeStartedBy(Builder $query, CarbonInterface|string $date): Builder
    {
        return $query->whereDate('period_start', '<=', $date);
    }

    /**
     * Invoices whose billing period overlaps the given month.
     *
     * @param  Builder<Invoice>  $query
     * @return Builder<Invoice>
     */
    public function scopeOverlappingMonth(Builder $query, CarbonInterface $monthStart): Builder
    {
        return $query
            ->whereDate('period_start', '<=', $monthStart->copy()->endOfMonth())
            ->whereDate('period_end', '>=', $monthStart->copy()->startOfMonth());
    }
}
