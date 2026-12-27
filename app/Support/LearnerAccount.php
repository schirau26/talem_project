<?php

namespace App\Support;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\Payment;
use Illuminate\Support\Collection;

class LearnerAccount
{
    public static function normalize(string|int|null $amount): string
    {
        return bcadd((string) ($amount ?? '0'), '0', 2);
    }

    public static function add(string $left, string $right): string
    {
        return bcadd(self::normalize($left), self::normalize($right), 2);
    }

    public static function subtract(string $left, string $right): string
    {
        return bcsub(self::normalize($left), self::normalize($right), 2);
    }

    public static function compare(string $left, string $right): int
    {
        return bccomp(self::normalize($left), self::normalize($right), 2);
    }

    public static function invoiced(Learner $learner): string
    {
        $total = $learner->invoices
            ->reject(fn (Invoice $invoice): bool => $invoice->isArchived() || $invoice->status === InvoiceStatus::Cancelled)
            ->reduce(
                fn (string $carry, Invoice $invoice): string => self::add($carry, (string) $invoice->amount),
                '0.00',
            );

        return $total;
    }

    public static function paid(Learner $learner): string
    {
        return $learner->payments
            ->filter(fn (Payment $payment): bool => $payment->status === PaymentStatus::Recorded && ! $payment->isArchived())
            ->reduce(
                fn (string $carry, Payment $payment): string => self::add($carry, (string) $payment->amount),
                '0.00',
            );
    }

    public static function balance(Learner $learner): string
    {
        return self::subtract(self::invoiced($learner), self::paid($learner));
    }

    public static function arrears(Learner $learner): string
    {
        return $learner->invoices
            ->filter(fn (Invoice $invoice): bool => $invoice->isOverdue())
            ->reduce(
                fn (string $carry, Invoice $invoice): string => self::add($carry, $invoice->amount_due),
                '0.00',
            );
    }

    /**
     * Combined balance for every learner linked to the given collection.
     *
     * @param  Collection<int, Learner>  $learners
     */
    public static function familyBalance(Collection $learners): string
    {
        return $learners->reduce(
            fn (string $carry, Learner $learner): string => self::add($carry, self::balance($learner)),
            '0.00',
        );
    }
}
