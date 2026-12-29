<?php

namespace App\Actions;

use App\Models\Learner;
use Illuminate\Validation\ValidationException;

class GeneratePaymentReference
{
    public function __construct(private AssignLearnerStudentNumber $assignLearnerStudentNumber) {}

    /**
     * Build the next payment reference for a learner.
     *
     * The number is the learner's student number plus a running count,
     * for example EF061/01. Reversed payments still use up their number.
     */
    public function handle(Learner $learner): string
    {
        $this->ensureStudentNumber($learner);

        return $this->format((string) $learner->student_number, $this->nextSequence($learner));
    }

    /**
     * Show the next reference on the record-payment form without writing data.
     */
    public function preview(Learner $learner): ?string
    {
        if (blank($learner->student_number)) {
            return null;
        }

        return $this->format((string) $learner->student_number, $this->nextSequence($learner));
    }

    /**
     * Assign a student number when the learner does not have one yet.
     */
    protected function ensureStudentNumber(Learner $learner): void
    {
        if (filled($learner->student_number)) {
            return;
        }

        $this->assignLearnerStudentNumber->handle($learner);
        $learner->refresh();

        if (blank($learner->student_number)) {
            throw ValidationException::withMessages([
                'learner_id' => 'This learner needs a student number before a payment can be recorded.',
            ]);
        }
    }

    /**
     * Count every payment for the learner, including reversed ones.
     */
    protected function nextSequence(Learner $learner): int
    {
        return $learner->payments()->count() + 1;
    }

    /**
     * Pad the sequence to 2 digits until the learner goes past 99 payments.
     */
    protected function format(string $studentNumber, int $sequence): string
    {
        $suffix = $sequence < 100
            ? str_pad((string) $sequence, 2, '0', STR_PAD_LEFT)
            : (string) $sequence;

        return $studentNumber.'/'.$suffix;
    }
}
