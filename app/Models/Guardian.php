<?php

namespace App\Models;

use Database\Factories\GuardianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['first_names', 'surname', 'id_number', 'cell_number'])]
#[Hidden(['id_number'])]
class Guardian extends Model
{
    /** @use HasFactory<GuardianFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id_number' => 'encrypted',
        ];
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->first_names.' '.$this->surname));
    }

    public function learners(): BelongsToMany
    {
        return $this->belongsToMany(Learner::class, 'learner_guardian')
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }

    public function signedApplications(): HasMany
    {
        return $this->hasMany(Application::class, 'signed_by_guardian_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
