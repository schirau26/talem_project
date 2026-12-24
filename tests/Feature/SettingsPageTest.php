<?php

use App\Models\Setting;
use App\Models\User;

it('redirects guests away from the settings page', function () {
    $this->get('/admin/settings')
        ->assertRedirect('/admin/login');
});

it('saves the site name and support email', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->put('/admin/settings', [
            'site_name' => 'Talem Admin',
            'support_email' => 'help@talem.test',
        ])
        ->assertRedirect(route('admin.settings.edit'));

    expect(Setting::getValue('site_name'))->toBe('Talem Admin')
        ->and(Setting::getValue('support_email'))->toBe('help@talem.test');
});

it('rejects an invalid support email', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->from('/admin/settings')
        ->put('/admin/settings', [
            'site_name' => 'Talem Admin',
            'support_email' => 'not-an-email',
        ])
        ->assertRedirect('/admin/settings')
        ->assertSessionHasErrors(['support_email']);

    expect(Setting::getValue('support_email'))->toBeNull();
});
