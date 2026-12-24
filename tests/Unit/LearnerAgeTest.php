<?php

use App\Models\Learner;
use Tests\TestCase;

uses(TestCase::class);

it('derives age from the date of birth', function () {
    $this->travelTo('2027-06-01');

    $learner = Learner::factory()->make([
        'date_of_birth' => '2020-06-01',
    ]);

    expect($learner->age)->toBe(7);
});
