<?php

namespace App\Http\Requests;

use App\Models\Teacher;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeacherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Teacher::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => filled($this->input('email')) ? $this->input('email') : null,
            'phone' => filled($this->input('phone')) ? $this->input('phone') : null,
            'id_number' => filled($this->input('id_number')) ? $this->input('id_number') : null,
            'qualification' => filled($this->input('qualification')) ? $this->input('qualification') : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_names' => ['required', 'string', 'max:255'],
            'surname' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('teachers', 'email')],
            'phone' => ['nullable', 'string', 'max:50'],
            'id_number' => ['nullable', 'string', 'max:255', Rule::unique('teachers', 'id_number')],
            'qualification' => ['nullable', 'string', 'max:255'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'id_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'qualification_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'id_number' => 'ID number',
            'profile_photo' => 'profile picture',
            'id_document' => 'ID document',
            'qualification_document' => 'qualification document',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'profile_photo.max' => 'The profile picture must be 2 MB or smaller.',
            'profile_photo.uploaded' => 'The profile picture could not be uploaded. Please choose a file that is 2 MB or smaller.',
            'profile_photo.image' => 'The profile picture must be a JPG, PNG, or WebP image.',
            'profile_photo.mimes' => 'The profile picture must be a JPG, PNG, or WebP image.',
            'id_document.max' => 'The ID document must be 10 MB or smaller.',
            'id_document.uploaded' => 'The ID document could not be uploaded. Please choose a smaller file.',
            'id_document.mimes' => 'The ID document must be a PDF, JPG, PNG, or WebP file.',
            'qualification_document.max' => 'The qualification document must be 10 MB or smaller.',
            'qualification_document.uploaded' => 'The qualification document could not be uploaded. Please choose a smaller file.',
            'qualification_document.mimes' => 'The qualification document must be a PDF, JPG, PNG, or WebP file.',
        ];
    }
}
