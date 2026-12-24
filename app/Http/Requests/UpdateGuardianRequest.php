<?php

namespace App\Http\Requests;

use App\Models\Guardian;

class UpdateGuardianRequest extends StoreGuardianRequest
{
    public function authorize(): bool
    {
        $guardian = $this->route('guardian');

        return $guardian instanceof Guardian
            && ($this->user()?->can('update', $guardian) ?? false);
    }
}
