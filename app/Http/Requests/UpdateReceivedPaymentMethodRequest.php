<?php

namespace App\Http\Requests;

use App\Models\ReceivedPaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateReceivedPaymentMethodRequest extends StoreReceivedPaymentMethodRequest
{
    public function authorize(): bool
    {
        $receivedPaymentMethod = $this->route('payment_method');

        return $receivedPaymentMethod instanceof ReceivedPaymentMethod
            && ($this->user()?->can('update', $receivedPaymentMethod) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $receivedPaymentMethod = $this->route('payment_method');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('payment_methods', 'name')->ignore($receivedPaymentMethod),
            ],
            'requires_reference' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ];
    }
}
