<?php

namespace App\Http\Requests;

use App\Models\Learner;
use App\Models\Payment;
use App\Models\ReceivedPaymentMethod;
use App\Support\LearnerAccount;
use App\Support\PaymentItemChoice;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Payment::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'guardian_id' => filled($this->input('guardian_id')) ? $this->input('guardian_id') : null,
            'reference' => filled($this->input('reference')) ? $this->input('reference') : null,
            'notes' => filled($this->input('notes')) ? $this->input('notes') : null,
            'items' => array_values(array_filter(
                array_map(strval(...), (array) $this->input('items', [])),
                fn (string $item): bool => $item !== '',
            )),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'learner_id' => ['required', 'integer', 'exists:learners,id'],
            'guardian_id' => ['nullable', 'integer', 'exists:guardians,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => [
                'required',
                'integer',
                Rule::exists('payment_methods', 'id')->where('is_active', true),
            ],
            'paid_on' => ['required', 'date'],
            'reference' => [
                Rule::requiredIf(function (): bool {
                    $method = ReceivedPaymentMethod::query()->find($this->integer('method'));

                    return $method?->requires_reference ?? false;
                }),
                'nullable',
                'string',
                'max:255',
            ],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'method.exists' => 'Choose an active payment method.',
            'reference.required' => 'Enter the payment reference.',
            'items.required' => 'Choose at least one item to pay.',
            'items.min' => 'Choose at least one item to pay.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['learner_id', 'guardian_id']) || ! $this->filled('guardian_id')) {
                    return;
                }

                $learner = Learner::query()->find($this->integer('learner_id'));

                if ($learner === null) {
                    return;
                }

                $linked = $learner->guardians()->whereKey($this->integer('guardian_id'))->exists();

                if (! $linked) {
                    $validator->errors()->add('guardian_id', 'Choose a guardian who is linked to this learner.');
                }
            },
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['learner_id', 'items', 'amount'])) {
                    return;
                }

                $learner = Learner::query()->find($this->integer('learner_id'));

                if ($learner === null) {
                    return;
                }

                $items = array_values($this->input('items', []));
                $allowedItems = collect(PaymentItemChoice::formItems($learner))->pluck('value')->all();

                foreach ($items as $item) {
                    if (! in_array($item, $allowedItems, true)) {
                        $validator->errors()->add('items', 'Choose items that still have an amount due.');

                        return;
                    }
                }

                $remainingDue = PaymentItemChoice::remainingDue($learner, $items);

                if (LearnerAccount::compare(LearnerAccount::normalize((string) $this->input('amount')), $remainingDue) > 0) {
                    $validator->errors()->add('amount', 'The payment is more than the remaining due of the ticked items.');
                }
            },
        ];
    }
}
