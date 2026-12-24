<?php

namespace App\Http\Requests;

use App\Models\Learner;

class UpdateLearnerRequest extends StoreLearnerRequest
{
    public function authorize(): bool
    {
        $learner = $this->route('learner');

        return $learner instanceof Learner
            && ($this->user()?->can('update', $learner) ?? false);
    }
}
