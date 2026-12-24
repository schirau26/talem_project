<?php

namespace App\Http\Requests;

use App\Models\FeeSchedule;
use Illuminate\Validation\Validator;

class UpdateFeeScheduleRequest extends StoreFeeScheduleRequest
{
    public function authorize(): bool
    {
        $feeSchedule = $this->route('fee_schedule');

        return $feeSchedule instanceof FeeSchedule
            && ($this->user()?->can('update', $feeSchedule) ?? false);
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->boolean('is_active')) {
                    return;
                }

                $feeSchedule = $this->route('fee_schedule');

                $duplicateExists = FeeSchedule::query()
                    ->where('is_active', true)
                    ->where('academic_year_id', $this->integer('academic_year_id'))
                    ->where('payment_method', $this->string('payment_method')->toString())
                    ->when(
                        $this->filled('school_class_id'),
                        fn ($query) => $query->where('school_class_id', $this->integer('school_class_id')),
                        fn ($query) => $query->whereNull('school_class_id'),
                    )
                    ->when($feeSchedule instanceof FeeSchedule, fn ($query) => $query->whereKeyNot($feeSchedule->id))
                    ->exists();

                if ($duplicateExists) {
                    $validator->errors()->add('payment_method', 'An active fee schedule already exists for this year, class, and payment method.');
                }
            },
        ];
    }
}
