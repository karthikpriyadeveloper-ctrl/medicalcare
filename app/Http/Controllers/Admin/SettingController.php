<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicSetting;
use App\Models\WebsiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = WebsiteSetting::query()->orderBy('group')->orderBy('id')->get()->groupBy('group');
        $clinicSettingsGroups = ClinicSetting::query()->orderBy('group')->orderBy('id')->get()->groupBy('group');

        return view('admin.settings.index', compact('settings', 'clinicSettingsGroups'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['nullable', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
            'clinic_settings' => ['nullable', 'array'],
            'clinic_settings.*' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach ($validated['settings'] ?? [] as $key => $value) {
            WebsiteSetting::query()->where('key', $key)->update(['value' => $value]);
        }

        foreach ($validated['clinic_settings'] ?? [] as $key => $value) {
            ClinicSetting::query()->where('key', $key)->update(['value' => $value]);

            // Keep overlapping website identity keys synchronized
            if (in_array($key, ['clinic_name', 'clinic_phone', 'clinic_email', 'clinic_address', 'tax_rate'], true)) {
                WebsiteSetting::query()->where('key', $key)->update(['value' => $value]);
            }
        }

        WebsiteSetting::clearCache();
        ClinicSetting::clearCache();

        return back()->with('success', 'Clinic and website settings saved successfully.');
    }
}
