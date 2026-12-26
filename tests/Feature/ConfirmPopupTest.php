<?php

use App\Models\Application;
use App\Models\FeeSchedule;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\User;

it('includes the custom confirm popup on the login page', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('data-confirm-popup-template', false)
        ->assertDontSee('onsubmit="return confirm(', false);
});

it('asks to confirm application deletion with the custom popup', function () {
    $admin = User::factory()->create();
    $application = Application::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/applications/'.$application->id)
        ->assertOk()
        ->assertSee('data-confirm-popup-template', false)
        ->assertSee('data-confirm="Delete this application?', false)
        ->assertDontSee('onsubmit="return confirm(', false);
});

it('asks to confirm learner deletion with the custom popup', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/learners/'.$learner->id)
        ->assertOk()
        ->assertSee('data-confirm="Delete the application to remove this child."', false)
        ->assertDontSee('onsubmit="return confirm(', false);
});

it('asks to confirm guardian deletion with the custom popup', function () {
    $admin = User::factory()->create();
    $guardian = Guardian::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/guardians/'.$guardian->id)
        ->assertOk()
        ->assertSee('data-confirm="Delete this guardian?', false)
        ->assertDontSee('onsubmit="return confirm(', false);
});

it('asks to confirm school class deletion with the custom popup', function () {
    $admin = User::factory()->create();
    $schoolClass = SchoolClass::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/school-classes/'.$schoolClass->id)
        ->assertOk()
        ->assertSee('data-confirm="Delete this school class?"', false)
        ->assertDontSee('onsubmit="return confirm(', false);
});

it('asks to confirm fee schedule deletion with the custom popup', function () {
    $admin = User::factory()->create();
    $feeSchedule = FeeSchedule::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/fee-schedules/'.$feeSchedule->id)
        ->assertOk()
        ->assertSee('data-confirm="Delete this fee schedule?', false)
        ->assertDontSee('onsubmit="return confirm(', false);
});

it('asks to confirm user deletion with the custom popup', function () {
    $admin = User::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/users/'.$user->id)
        ->assertOk()
        ->assertSee('data-confirm="Delete this user?"', false)
        ->assertDontSee('onsubmit="return confirm(', false);
});

it('asks to confirm payment reversal with the custom popup', function () {
    $admin = User::factory()->create();
    $payment = Payment::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/payments/'.$payment->id)
        ->assertOk()
        ->assertSee('data-confirm="Reverse this payment?', false)
        ->assertDontSee('onsubmit="return confirm(', false);
});
