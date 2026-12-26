<?php

namespace App\View\Components;

use App\Models\Learner;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class LearnerPassportPhoto extends Component
{
    public function __construct(
        public Learner $learner,
        public string $size = 'md',
        public bool $onDark = false,
    ) {}

    public function render(): View|Closure|string
    {
        return view('components.learner-passport-photo');
    }
}
