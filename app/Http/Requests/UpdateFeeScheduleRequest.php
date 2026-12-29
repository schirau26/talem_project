<?php

namespace App\Http\Requests;

use App\Models\FeeSchedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateFeeScheduleRequest extends StoreFeeScheduleRequest
{
    public function authorize(): bool
    {
        $feeSchedule = $this->route('fee_schedule');

        return $feeSchedule instanceof FeeSchedule
            && ($this->user()?->can('update', $feeSchedule) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $feeSchedule = $this->route('fee_schedule');

        return [
            'academic_year_id' => [
                'required',
                'integer',
                'exists:academic_years,id',
                Rule::unique('fee_schedules', 'academic_year_id')->ignore($feeSchedule),
            ],
            'due_day' => ['required', 'integer', 'min:1', 'max:28'],
        ];
    }
}
