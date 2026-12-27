<?php

namespace App\Models;

use Database\Factories\TermDateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['academic_year_id', 'name', 'starts_on', 'ends_on'])]
class TermDate extends Model
{
    /** @use HasFactory<TermDateFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * Dropdown label such as Term 1 · 2027 · 13 Jan 2027 to 28 Apr 2027.
     */
    public function registerLabel(): string
    {
        $yearName = $this->academicYear?->name ?? '';

        return trim($this->name.' · '.$yearName.' · '.$this->starts_on?->format('j M Y').' to '.$this->ends_on?->format('j M Y'));
    }
}
