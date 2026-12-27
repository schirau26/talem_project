<?php

namespace App\Http\Requests;

use App\Actions\DeleteEnrolmentItem;
use App\Models\EnrolmentItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateEnrolmentItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $enrolmentItem = $this->route('enrolment_item');

        return $enrolmentItem instanceof EnrolmentItem
            && ($this->user()?->can('update', $enrolmentItem) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'description' => filled($this->input('description')) ? $this->input('description') : null,
            'school_class_id' => filled($this->input('school_class_id')) ? $this->input('school_class_id') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'school_class_id' => ['nullable', 'integer', 'exists:school_classes,id'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $enrolmentItem = $this->route('enrolment_item');

                if (! $enrolmentItem instanceof EnrolmentItem || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $schoolClassId = $this->filled('school_class_id') ? $this->integer('school_class_id') : null;

                if (app(DeleteEnrolmentItem::class)->receivedLearnersWouldLoseItem($enrolmentItem, $schoolClassId)) {
                    $validator->errors()->add(
                        'school_class_id',
                        'This list item cannot change Applies to while a learner who would lose it has already received it.',
                    );
                }
            },
        ];
    }
}
