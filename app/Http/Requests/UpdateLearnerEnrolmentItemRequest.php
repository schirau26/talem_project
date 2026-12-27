<?php

namespace App\Http\Requests;

use App\Enums\EnrolmentItemKind;
use App\Enums\LearnerEnrolmentItemStatus;
use App\Models\LearnerEnrolmentItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateLearnerEnrolmentItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $learnerEnrolmentItem = $this->route('learner_enrolment_item');

        if ($learnerEnrolmentItem instanceof LearnerEnrolmentItem && $learnerEnrolmentItem->isArchived()) {
            abort(404);
        }

        return $learnerEnrolmentItem instanceof LearnerEnrolmentItem
            && ($this->user()?->can('update', $learnerEnrolmentItem) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(LearnerEnrolmentItemStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $learnerEnrolmentItem = $this->route('learner_enrolment_item');

                if (! $learnerEnrolmentItem instanceof LearnerEnrolmentItem) {
                    return;
                }

                $learnerEnrolmentItem->loadMissing('enrolmentItem');
                $status = LearnerEnrolmentItemStatus::from($this->string('status')->toString());
                $kind = $learnerEnrolmentItem->enrolmentItem?->kind;

                if ($status === LearnerEnrolmentItemStatus::Paid && $kind !== EnrolmentItemKind::Paid) {
                    $validator->errors()->add('status', 'This item is marked as received, not paid.');
                }

                if ($status === LearnerEnrolmentItemStatus::Received && $kind !== EnrolmentItemKind::Received) {
                    $validator->errors()->add('status', 'This item is marked as paid, not received.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Choose whether this item is outstanding, paid, or received.',
        ];
    }
}
