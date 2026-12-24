<?php

use App\Support\LearnerAccount;

it('adds and subtracts money without floating point drift', function () {
    expect(LearnerAccount::add('500.10', '0.20'))->toBe('500.30')
        ->and(LearnerAccount::subtract('500.00', '125.50'))->toBe('374.50')
        ->and(LearnerAccount::compare('200.00', '199.99'))->toBe(1);
});
