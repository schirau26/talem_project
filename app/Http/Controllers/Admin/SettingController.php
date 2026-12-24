<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings.edit', [
            'siteName' => Setting::getValue('site_name', (string) config('app.name')),
            'supportEmail' => Setting::getValue('support_email'),
        ]);
    }

    public function update(UpdateSettingRequest $request): RedirectResponse
    {
        Setting::setValue('site_name', $request->validated('site_name'));
        Setting::setValue('support_email', $request->validated('support_email'));

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Settings saved.');
    }
}
