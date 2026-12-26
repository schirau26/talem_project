<?php

namespace App\Http\Requests;

use App\Models\Learner;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateLearnerRequest extends StoreLearnerRequest
{
    public function authorize(): bool
    {
        $learner = $this->route('learner');

        return $learner instanceof Learner
            && ($this->user()?->can('update', $learner) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'passport_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'passport_photo' => 'profile photo',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'passport_photo.max' => 'The profile photo must be 2 MB or smaller.',
            'passport_photo.uploaded' => 'The profile photo could not be uploaded. Please choose a file that is 2 MB or smaller.',
            'passport_photo.image' => 'The profile photo must be a JPG, PNG, or WebP image.',
            'passport_photo.mimes' => 'The profile photo must be a JPG, PNG, or WebP image.',
        ];
    }
}
