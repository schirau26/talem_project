<?php

use App\Models\Guardian;
use App\Models\Learner;
use App\Models\User;

it('redirects guests away from the guardians table', function () {
    $this->get('/admin/guardians')
        ->assertRedirect('/admin/login');
});

it('lists guardians for a signed-in admin', function () {
    $admin = User::factory()->create();
    $guardian = Guardian::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
        'id_number' => '90010100001',
        'cell_number' => '0811111111',
    ]);

    $this->actingAs($admin)
        ->get('/admin/guardians')
        ->assertOk()
        ->assertSee($guardian->first_names)
        ->assertSee($guardian->cell_number)
        ->assertSee('Filters')
        ->assertSee('All guardians')
        ->assertSee('Search')
        ->assertSee('Filter by guardian')
        ->assertSee('Filter by name')
        ->assertSee('Filter by surname')
        ->assertSee('Filter by cell number')
        ->assertSee('data-row-href="'.route('admin.guardians.show', $guardian).'"', false)
        ->assertSee('Open '.$guardian->full_name)
        ->assertDontSee('Search name or cell number')
        ->assertDontSee('90010100001');
});

it('keeps the guardian edit link on a clickable table row', function () {
    $admin = User::factory()->create();
    $guardian = Guardian::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
    ]);

    $this->actingAs($admin)
        ->get('/admin/guardians')
        ->assertOk()
        ->assertSee(route('admin.guardians.edit', $guardian), false);
});

it('filters the guardians table by the selected guardian', function () {
    $admin = User::factory()->create();
    $maria = Guardian::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
    ]);
    $petrus = Guardian::factory()->create([
        'first_names' => 'Petrus',
        'surname' => 'Amutenya',
    ]);

    $this->actingAs($admin)
        ->get('/admin/guardians?guardian_id='.$maria->id)
        ->assertOk()
        ->assertSee('Maria')
        ->assertSee('Petrus Amutenya')
        ->assertDontSee('>Petrus</a>', false);
});

it('filters the guardians table by a column', function (string $query) {
    $admin = User::factory()->create();
    Guardian::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
        'cell_number' => '0811111111',
    ]);
    Guardian::factory()->create([
        'first_names' => 'Petrus',
        'surname' => 'Amutenya',
        'cell_number' => '0812222222',
    ]);

    $this->actingAs($admin)
        ->get('/admin/guardians?'.$query)
        ->assertOk()
        ->assertSee('>Maria</a>', false)
        ->assertDontSee('>Petrus</a>', false);
})->with([
    'name' => 'first_names=Mar',
    'surname' => 'surname=Shilongo',
    'cell number' => 'cell_number=0811111111',
]);

it('sorts the guardians table by first name', function (string $direction, array $order) {
    $admin = User::factory()->create();
    Guardian::factory()->create([
        'first_names' => 'Zara',
        'surname' => 'Bekker',
    ]);
    Guardian::factory()->create([
        'first_names' => 'Anna',
        'surname' => 'Shilongo',
    ]);

    $this->actingAs($admin)
        ->get('/admin/guardians?sort=first_names&direction='.$direction)
        ->assertOk()
        ->assertSeeInOrder($order, false);
})->with([
    'ascending' => ['asc', ['>Anna</a>', '>Zara</a>']],
    'descending' => ['desc', ['>Zara</a>', '>Anna</a>']],
]);

it('ignores an unknown guardians table sort column', function () {
    $admin = User::factory()->create();
    Guardian::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
    ]);

    $this->actingAs($admin)
        ->get('/admin/guardians?sort=id_number&direction=desc')
        ->assertOk()
        ->assertSee('Maria')
        ->assertSee('Sorted ascending');
});

it('escapes a guardian column filter value', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/guardians?first_names='.urlencode('<script>alert(1)</script>'))
        ->assertOk()
        ->assertSee('value="&lt;script&gt;alert(1)&lt;/script&gt;"', false)
        ->assertDontSee('value="<script>alert(1)</script>"', false);
});

it('escapes a guardian name on the guardians table', function () {
    $admin = User::factory()->create();
    Guardian::factory()->create([
        'first_names' => '<script>alert(1)</script>',
        'surname' => 'Shilongo',
    ]);

    $this->actingAs($admin)
        ->get('/admin/guardians')
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('shows linked children with invoice and payment links on the guardian view', function () {
    $admin = User::factory()->create();
    $guardian = Guardian::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
        'id_number' => '90010100001',
        'cell_number' => '0811111111',
    ]);
    $learner = Learner::factory()->create([
        'first_names' => 'Helvi',
        'surname' => 'Amupolo',
    ]);
    $learner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.guardians.show', $guardian))
        ->assertOk()
        ->assertSee('Maria Shilongo')
        ->assertSee('ID number')
        ->assertSee('90010100001')
        ->assertSee('Linked children')
        ->assertSee('Helvi Amupolo')
        ->assertSee('Mother')
        ->assertSee('Invoice')
        ->assertSee('Arrears')
        ->assertSee('Payment')
        ->assertSee(route('admin.invoices.index', ['learner_id' => $learner->id]), false)
        ->assertSee(e(route('admin.invoices.index', ['learner_id' => $learner->id, 'overdue' => 1])), false)
        ->assertSee(route('admin.payments.index', ['learner_id' => $learner->id]), false);
});

it('shows an empty linked children message on the guardian view', function () {
    $admin = User::factory()->create();
    $guardian = Guardian::factory()->create([
        'first_names' => 'Maria',
        'surname' => 'Shilongo',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.guardians.show', $guardian))
        ->assertOk()
        ->assertSee('Linked children')
        ->assertSee('No children linked.');
});

it('escapes a linked child name on the guardian view', function () {
    $admin = User::factory()->create();
    $guardian = Guardian::factory()->create();
    $learner = Learner::factory()->create([
        'first_names' => '<script>alert(1)</script>',
        'surname' => 'Amupolo',
    ]);
    $learner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.guardians.show', $guardian))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('does not offer a standalone guardian create page', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get('/admin/guardians')
        ->assertOk()
        ->assertDontSee('New guardian');

    $this->actingAs($admin)
        ->get('/admin/guardians/create')
        ->assertNotFound();
});

it('does not create a guardian from the guardians page', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->post('/admin/guardians', [
            'first_names' => 'Maria',
            'surname' => 'Shilongo',
            'id_number' => '90010100001',
            'cell_number' => '0813333333',
        ])
        ->assertMethodNotAllowed();

    $this->assertDatabaseMissing('guardians', [
        'cell_number' => '0813333333',
    ]);
});

it('does not delete a guardian who is still linked to a child', function () {
    $admin = User::factory()->create();
    $guardian = Guardian::factory()->create();
    $learner = Learner::factory()->create();
    $learner->guardians()->attach($guardian->id, [
        'relationship' => 'Mother',
        'is_primary' => true,
    ]);

    $this->actingAs($admin)
        ->from('/admin/guardians/'.$guardian->id)
        ->delete('/admin/guardians/'.$guardian->id)
        ->assertRedirect('/admin/guardians/'.$guardian->id)
        ->assertSessionHasErrors(['guardian']);

    $this->assertModelExists($guardian);
});

it('deletes a guardian who has no linked child', function () {
    $admin = User::factory()->create();
    $guardian = Guardian::factory()->create();

    $this->actingAs($admin)
        ->delete('/admin/guardians/'.$guardian->id)
        ->assertRedirect('/admin/guardians');

    $this->assertModelMissing($guardian);
});
