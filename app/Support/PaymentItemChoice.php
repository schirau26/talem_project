<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\Learner;
use App\Models\SchoolListFee;
use Illuminate\Support\Collection;

class PaymentItemChoice
{
    public const SCHOOL_FEES = 'school_fees';

    /**
     * Tick boxes for a learner's open live invoices.
     *
     * @return list<array{value: string, label: string, remaining: string}>
     */
    public static function formItems(Learner $learner): array
    {
        $openInvoices = self::openInvoices($learner);
        $items = [];

        $tuitionRemaining = self::sumDue($openInvoices->filter(fn (Invoice $invoice): bool => $invoice->isTuition()));

        if (LearnerAccount::compare($tuitionRemaining, '0.00') > 0) {
            $items[] = [
                'value' => self::SCHOOL_FEES,
                'label' => 'School fees',
                'remaining' => $tuitionRemaining,
            ];
        }

        foreach (self::extraInvoicesInSortOrder($openInvoices) as $invoice) {
            $items[] = [
                'value' => (string) $invoice->code,
                'label' => (string) $invoice->description,
                'remaining' => $invoice->amount_due,
            ];
        }

        return $items;
    }

    /**
     * Remaining due of the ticked items only.
     *
     * @param  list<string>  $items
     */
    public static function remainingDue(Learner $learner, array $items): string
    {
        return self::sumDue(self::invoicesFor($learner, $items));
    }

    /**
     * Invoices a payment may cover, extras first, then oldest tuition.
     *
     * @param  list<string>  $items
     * @return Collection<int, Invoice>
     */
    public static function invoicesFor(Learner $learner, array $items, bool $lockForUpdate = false): Collection
    {
        $openInvoices = self::openInvoices($learner, $lockForUpdate);
        $selected = collect();

        $extraCodes = array_values(array_filter(
            $items,
            fn (string $item): bool => $item !== self::SCHOOL_FEES,
        ));

        if ($extraCodes !== []) {
            $selected = $selected->concat(
                self::extraInvoicesInSortOrder($openInvoices)
                    ->filter(fn (Invoice $invoice): bool => in_array($invoice->code, $extraCodes, true)),
            );
        }

        if (in_array(self::SCHOOL_FEES, $items, true)) {
            $selected = $selected->concat(
                $openInvoices
                    ->filter(fn (Invoice $invoice): bool => $invoice->isTuition())
                    ->sortBy(fn (Invoice $invoice): string => ($invoice->due_on?->toDateString() ?? '').'|'.str_pad((string) $invoice->id, 10, '0', STR_PAD_LEFT))
                    ->values(),
            );
        }

        return $selected->values();
    }

    /**
     * @return Collection<int, Invoice>
     */
    protected static function openInvoices(Learner $learner, bool $lockForUpdate = false): Collection
    {
        $query = Invoice::query()
            ->whereBelongsTo($learner)
            ->open()
            ->with(['allocations.payment']);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    /**
     * @param  Collection<int, Invoice>  $openInvoices
     * @return Collection<int, Invoice>
     */
    protected static function extraInvoicesInSortOrder(Collection $openInvoices): Collection
    {
        $sortOrders = SchoolListFee::query()->pluck('sort_order', 'code');

        return $openInvoices
            ->filter(fn (Invoice $invoice): bool => ! $invoice->isTuition())
            ->sortBy(fn (Invoice $invoice): string => str_pad((string) ((int) ($sortOrders[$invoice->code] ?? 999)), 5, '0', STR_PAD_LEFT).'|'.str_pad((string) $invoice->id, 10, '0', STR_PAD_LEFT))
            ->values();
    }

    /**
     * @param  Collection<int, Invoice>  $invoices
     */
    protected static function sumDue(Collection $invoices): string
    {
        return $invoices->reduce(
            fn (string $carry, Invoice $invoice): string => LearnerAccount::add($carry, $invoice->amount_due),
            '0.00',
        );
    }
}
