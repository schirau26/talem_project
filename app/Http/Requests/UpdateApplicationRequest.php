<?php

namespace App\Http\Requests;

use App\Models\Application;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateApplicationRequest extends StoreApplicationRequest
{
    public function authorize(): bool
    {
        $application = $this->route('application');

        if ($application instanceof Application && $application->isArchived()) {
            abort(404);
        }

        return $application instanceof Application
            && ($this->user()?->can('update', $application) ?? false);
    }

    /**
     * Editing keeps the application’s current learner, so re-registration does not require picking a child again.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['learner.id'] = ['nullable', 'integer', 'exists:learners,id'];

        return $rules;
    }
}
