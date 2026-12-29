<?php

use App\Models\Application;
use App\Models\Invoice;
use App\Models\Learner;
use App\Models\Payment;
use App\Models\Teacher;
use App\Models\User;

it('links a live application show page back to the applications list', function () {
    $admin = User::factory()->create();
    $application = Application::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.applications.show', $application))
        ->assertOk()
        ->assertSee('href="'.route('admin.applications.index').'" class="ui-btn-secondary">Back to applications', false);
});

it('links an archived application show page back to the archived applications list', function () {
    $admin = User::factory()->create();
    $application = Application::factory()->create([
        'archived_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.archives.applications.show', $application))
        ->assertOk()
        ->assertSee('href="'.route('admin.archives.applications.index').'" class="ui-btn-secondary">Back to applications', false);
});

it('links a live invoice show page back to the invoices list', function () {
    $admin = User::factory()->create();
    $invoice = Invoice::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.invoices.show', $invoice))
        ->assertOk()
        ->assertSee('href="'.route('admin.invoices.index').'" class="ui-btn-secondary">Back to invoices', false);
});

it('links an archived invoice show page back to the archived invoices list', function () {
    $admin = User::factory()->create();
    $invoice = Invoice::factory()->create([
        'archived_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.archives.invoices.show', $invoice))
        ->assertOk()
        ->assertSee('href="'.route('admin.archives.invoices.index').'" class="ui-btn-secondary">Back to invoices', false);
});

it('links a live payment show page back to the payments list', function () {
    $admin = User::factory()->create();
    $payment = Payment::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.payments.show', $payment))
        ->assertOk()
        ->assertSee('href="'.route('admin.payments.index').'" class="ui-btn-secondary">Back to payments', false);
});

it('links an archived payment show page back to the archived payments list', function () {
    $admin = User::factory()->create();
    $payment = Payment::factory()->create([
        'archived_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.archives.payments.show', $payment))
        ->assertOk()
        ->assertSee('href="'.route('admin.archives.payments.index').'" class="ui-btn-secondary">Back to payments', false);
});

it('links a learner show page back to the learners list', function () {
    $admin = User::factory()->create();
    $learner = Learner::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.learners.show', $learner))
        ->assertOk()
        ->assertSee('href="'.route('admin.learners.index').'" class="ui-btn-secondary">Back to learners', false);
});

it('links a teacher show page back to the teachers list', function () {
    $admin = User::factory()->create();
    $teacher = Teacher::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.teachers.show', $teacher))
        ->assertOk()
        ->assertSee('href="'.route('admin.teachers.index').'" class="ui-btn-secondary">Back to teachers', false);
});
