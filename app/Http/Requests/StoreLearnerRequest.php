<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Models\Learner;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLearnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Learner::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_names' => ['required', 'string', 'max:255'],
            'surname' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['required', 'date', 'before_or_equal:today'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'nationality' => ['nullable', 'string', 'max:255'],
            'home_language' => ['nullable', 'string', 'max:255'],
        ];
    }
}
