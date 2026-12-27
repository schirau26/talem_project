<?php

namespace App\View\Components;

use App\Models\Teacher;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class TeacherProfilePhoto extends Component
{
    public function __construct(
        public Teacher $teacher,
        public string $size = 'md',
        public bool $onDark = false,
    ) {}

    public function render(): View|Closure|string
    {
        return view('components.teacher-profile-photo');
    }
}
