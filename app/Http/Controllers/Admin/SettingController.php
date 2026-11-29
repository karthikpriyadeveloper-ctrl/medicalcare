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
    /**
     * @var list<string>
     */
    private const SHARED_IDENTITY_KEYS = [
        'clinic_name',
        'clinic_phone',
        'clinic_email',
        'clinic_address',
        'tax_rate',
    ];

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

        $websiteSettingsByKey = WebsiteSetting::query()->get()->keyBy('key');
        $clinicSettingsByKey = ClinicSetting::query()->get()->keyBy('key');
        $explicitlyChangedWebsiteKeys = [];

        foreach ($validated['settings'] ?? [] as $key => $value) {
            $setting = $websiteSettingsByKey->get($key);
            if (! $setting) {
                continue;
            }

            if ((string) ($setting->value ?? '') !== (string) ($value ?? '')) {
                $setting->update(['value' => $value]);
                $explicitlyChangedWebsiteKeys[$key] = true;
            }
        }

        foreach ($validated['clinic_settings'] ?? [] as $key => $value) {
            $clinicSetting = $clinicSettingsByKey->get($key);
            if (! $clinicSetting) {
                continue;
            }

            $clinicValueChanged = (string) ($clinicSetting->value ?? '') !== (string) ($value ?? '');
            if ($clinicValueChanged) {
                $clinicSetting->update(['value' => $value]);
            }

            // Sync overlapping website identity keys only when the clinic setting changed and the website copy was not independently edited
            if (
                $clinicValueChanged
                && in_array($key, self::SHARED_IDENTITY_KEYS, true)
                && ! isset($explicitlyChangedWebsiteKeys[$key])
            ) {
                $websiteSetting = $websiteSettingsByKey->get($key);
                if ($websiteSetting) {
                    $websiteSetting->update(['value' => $value]);
                }
            }
        }

        WebsiteSetting::clearCache();
        ClinicSetting::clearCache();

        return back()->with('success', 'Clinic and website settings saved successfully.');
    }
}
