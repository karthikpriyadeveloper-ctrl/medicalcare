<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesPublicUploads;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\WebsiteSetting;
use App\Services\ThemeService;
use App\Support\WebsiteSettingsDefaults;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    use HandlesPublicUploads;

    public function clinicInfo(): View
    {
        return view('admin.settings.clinic-info', [
            'settings' => WebsiteSetting::allAsMap(),
        ]);
    }

    public function updateClinicInfo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'clinic_name' => ['required', 'string', 'max:140'],
            'clinic_tagline' => ['nullable', 'string', 'max:240'],
            'clinic_established_year' => ['nullable', 'string', 'max:20'],
            'clinic_registration_no' => ['nullable', 'string', 'max:180'],
            'clinic_footer_about' => ['nullable', 'string', 'max:1000'],
            'currency_symbol' => ['nullable', 'string', 'max:10'],
            'clinic_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
            'remove_clinic_logo' => ['nullable', 'boolean'],
        ]);

        $updates = [
            'clinic_name' => trim($validated['clinic_name']),
            'clinic_tagline' => trim((string) ($validated['clinic_tagline'] ?? '')),
            'clinic_established_year' => trim((string) ($validated['clinic_established_year'] ?? '')),
            'clinic_registration_no' => trim((string) ($validated['clinic_registration_no'] ?? '')),
            'clinic_footer_about' => trim((string) ($validated['clinic_footer_about'] ?? '')),
            'currency_symbol' => trim((string) ($validated['currency_symbol'] ?? '₹')) ?: '₹',
        ];

        $existingLogo = WebsiteSetting::getValue('clinic_logo');
        if ($request->hasFile('clinic_logo')) {
            $updates['clinic_logo'] = $this->replacePublicImage($request->file('clinic_logo'), $existingLogo, 'branding', 400);
        } elseif ($request->boolean('remove_clinic_logo')) {
            $this->deletePublicImage($existingLogo);
            $updates['clinic_logo'] = '';
        }

        WebsiteSetting::putMany($updates, 'clinic_info');

        return back()->with('success', 'Clinic information updated and published to the public website.');
    }

    public function homepage(): View
    {
        return view('admin.settings.homepage', [
            'settings' => WebsiteSetting::allAsMap(),
        ]);
    }

    public function updateHomepage(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'home_hero_badge' => ['nullable', 'string', 'max:120'],
            'hero_headline' => ['required', 'string', 'max:200'],
            'hero_subheadline' => ['nullable', 'string', 'max:1000'],
            'home_hero_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'remove_hero_image' => ['nullable', 'boolean'],
            'home_hero_cta_text' => ['nullable', 'string', 'max:80'],
            'home_hero_secondary_cta_text' => ['nullable', 'string', 'max:80'],
            'stat_patients' => ['nullable', 'string', 'max:40'],
            'stat_patients_label' => ['nullable', 'string', 'max:80'],
            'stat_doctors' => ['nullable', 'string', 'max:40'],
            'stat_doctors_label' => ['nullable', 'string', 'max:80'],
            'stat_years' => ['nullable', 'string', 'max:40'],
            'stat_years_label' => ['nullable', 'string', 'max:80'],
            'stat_satisfaction' => ['nullable', 'string', 'max:40'],
            'stat_satisfaction_label' => ['nullable', 'string', 'max:80'],
            'home_departments_title' => ['nullable', 'string', 'max:140'],
            'home_departments_subtitle' => ['nullable', 'string', 'max:400'],
            'home_services_title' => ['nullable', 'string', 'max:140'],
            'home_services_subtitle' => ['nullable', 'string', 'max:400'],
            'home_doctors_title' => ['nullable', 'string', 'max:140'],
            'home_doctors_subtitle' => ['nullable', 'string', 'max:400'],
            'home_facilities_title' => ['nullable', 'string', 'max:140'],
            'home_facilities_subtitle' => ['nullable', 'string', 'max:400'],
            'home_gallery_title' => ['nullable', 'string', 'max:140'],
            'home_testimonials_title' => ['nullable', 'string', 'max:140'],
            'home_cta_title' => ['nullable', 'string', 'max:160'],
            'home_cta_subtitle' => ['nullable', 'string', 'max:500'],
        ]);

        $updates = [
            'home_hero_badge' => trim((string) ($validated['home_hero_badge'] ?? '')),
            'hero_headline' => trim($validated['hero_headline']),
            'hero_subheadline' => trim((string) ($validated['hero_subheadline'] ?? '')),
            'home_hero_cta_text' => trim((string) ($validated['home_hero_cta_text'] ?? 'Request Appointment')),
            'home_hero_secondary_cta_text' => trim((string) ($validated['home_hero_secondary_cta_text'] ?? 'Meet Our Doctors')),
            'stat_patients' => trim((string) ($validated['stat_patients'] ?? '')),
            'stat_patients_label' => trim((string) ($validated['stat_patients_label'] ?? '')),
            'stat_doctors' => trim((string) ($validated['stat_doctors'] ?? '')),
            'stat_doctors_label' => trim((string) ($validated['stat_doctors_label'] ?? '')),
            'stat_years' => trim((string) ($validated['stat_years'] ?? '')),
            'stat_years_label' => trim((string) ($validated['stat_years_label'] ?? '')),
            'stat_satisfaction' => trim((string) ($validated['stat_satisfaction'] ?? '')),
            'stat_satisfaction_label' => trim((string) ($validated['stat_satisfaction_label'] ?? '')),
            'home_show_departments' => $request->boolean('home_show_departments') ? '1' : '0',
            'home_departments_title' => trim((string) ($validated['home_departments_title'] ?? '')),
            'home_departments_subtitle' => trim((string) ($validated['home_departments_subtitle'] ?? '')),
            'home_show_services' => $request->boolean('home_show_services') ? '1' : '0',
            'home_services_title' => trim((string) ($validated['home_services_title'] ?? '')),
            'home_services_subtitle' => trim((string) ($validated['home_services_subtitle'] ?? '')),
            'home_show_doctors' => $request->boolean('home_show_doctors') ? '1' : '0',
            'home_doctors_title' => trim((string) ($validated['home_doctors_title'] ?? '')),
            'home_doctors_subtitle' => trim((string) ($validated['home_doctors_subtitle'] ?? '')),
            'home_show_facilities' => $request->boolean('home_show_facilities') ? '1' : '0',
            'home_facilities_title' => trim((string) ($validated['home_facilities_title'] ?? '')),
            'home_facilities_subtitle' => trim((string) ($validated['home_facilities_subtitle'] ?? '')),
            'home_show_gallery' => $request->boolean('home_show_gallery') ? '1' : '0',
            'home_gallery_title' => trim((string) ($validated['home_gallery_title'] ?? '')),
            'home_show_testimonials' => $request->boolean('home_show_testimonials') ? '1' : '0',
            'home_testimonials_title' => trim((string) ($validated['home_testimonials_title'] ?? '')),
            'home_cta_title' => trim((string) ($validated['home_cta_title'] ?? '')),
            'home_cta_subtitle' => trim((string) ($validated['home_cta_subtitle'] ?? '')),
        ];

        $existingHero = WebsiteSetting::getValue('home_hero_image');
        if ($request->hasFile('home_hero_image')) {
            $updates['home_hero_image'] = $this->replacePublicImage($request->file('home_hero_image'), $existingHero, 'homepage', 1600);
        } elseif ($request->boolean('remove_hero_image')) {
            $this->deletePublicImage($existingHero);
            $updates['home_hero_image'] = '';
        }

        WebsiteSetting::putMany($updates, 'homepage');

        return back()->with('success', 'Home page content updated successfully.');
    }

    public function about(): View
    {
        return view('admin.settings.about', [
            'settings' => WebsiteSetting::allAsMap(),
        ]);
    }

    public function updateAbout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'about_page_title' => ['required', 'string', 'max:160'],
            'about_page_subtitle' => ['nullable', 'string', 'max:500'],
            'about_heading' => ['required', 'string', 'max:200'],
            'about_story' => ['required', 'string', 'max:6000'],
            'about_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'remove_about_image' => ['nullable', 'boolean'],
            'about_mission' => ['nullable', 'string', 'max:1500'],
            'about_vision' => ['nullable', 'string', 'max:1500'],
            'about_pillar_1_title' => ['nullable', 'string', 'max:140'],
            'about_pillar_1_text' => ['nullable', 'string', 'max:500'],
            'about_pillar_2_title' => ['nullable', 'string', 'max:140'],
            'about_pillar_2_text' => ['nullable', 'string', 'max:500'],
            'about_pillar_3_title' => ['nullable', 'string', 'max:140'],
            'about_pillar_3_text' => ['nullable', 'string', 'max:500'],
        ]);

        $updates = [
            'about_page_title' => trim($validated['about_page_title']),
            'about_page_subtitle' => trim((string) ($validated['about_page_subtitle'] ?? '')),
            'about_heading' => trim($validated['about_heading']),
            'about_story' => trim($validated['about_story']),
            'about_mission' => trim((string) ($validated['about_mission'] ?? '')),
            'about_vision' => trim((string) ($validated['about_vision'] ?? '')),
            'about_pillar_1_title' => trim((string) ($validated['about_pillar_1_title'] ?? '')),
            'about_pillar_1_text' => trim((string) ($validated['about_pillar_1_text'] ?? '')),
            'about_pillar_2_title' => trim((string) ($validated['about_pillar_2_title'] ?? '')),
            'about_pillar_2_text' => trim((string) ($validated['about_pillar_2_text'] ?? '')),
            'about_pillar_3_title' => trim((string) ($validated['about_pillar_3_title'] ?? '')),
            'about_pillar_3_text' => trim((string) ($validated['about_pillar_3_text'] ?? '')),
        ];

        $existingAboutImage = WebsiteSetting::getValue('about_image');
        if ($request->hasFile('about_image')) {
            $updates['about_image'] = $this->replacePublicImage($request->file('about_image'), $existingAboutImage, 'about', 1400);
        } elseif ($request->boolean('remove_about_image')) {
            $this->deletePublicImage($existingAboutImage);
            $updates['about_image'] = '';
        }

        WebsiteSetting::putMany($updates, 'about');

        return back()->with('success', 'About Us page content updated successfully.');
    }

    public function contactInfo(): View
    {
        return view('admin.settings.contact-info', [
            'settings' => WebsiteSetting::allAsMap(),
            'unreadMessagesCount' => ContactMessage::query()->where('status', 'unread')->count(),
            'totalMessagesCount' => ContactMessage::query()->count(),
        ]);
    }

    public function updateContactInfo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'clinic_email' => ['nullable', 'email', 'max:150'],
            'clinic_phone' => ['nullable', 'string', 'max:60'],
            'emergency_phone' => ['nullable', 'string', 'max:60'],
            'whatsapp_number' => ['nullable', 'string', 'max:60'],
            'clinic_address' => ['nullable', 'string', 'max:600'],
            'clinic_hours' => ['nullable', 'string', 'max:240'],
            'google_maps_embed_url' => ['nullable', 'url', 'max:1000'],
            'google_maps_link' => ['nullable', 'url', 'max:1000'],
            'social_facebook' => ['nullable', 'url', 'max:255'],
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_linkedin' => ['nullable', 'url', 'max:255'],
            'social_youtube' => ['nullable', 'url', 'max:255'],
        ]);

        $updates = [];
        foreach ($validated as $key => $value) {
            $updates[$key] = trim((string) ($value ?? ''));
        }

        WebsiteSetting::putMany($updates, 'contact');

        return back()->with('success', 'Contact information and map settings updated.');
    }

    public function websiteSettings(): View
    {
        return view('admin.settings.website', [
            'settings' => WebsiteSetting::allAsMap(),
            'themeConfig' => ThemeService::resolveClinicTheme(),
            'themeSwatches' => ThemeService::colorSwatches(),
            'themePresets' => ThemeService::presets(),
        ]);
    }

    public function updateWebsiteSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'theme_primary_color' => ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})$/'],
            'theme_secondary_color' => ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})$/'],
            'theme_preset' => ['nullable', 'string', 'max:60'],
            'theme_mode' => ['nullable', 'string', Rule::in(ThemeService::VALID_MODES)],
            'footer_copyright' => ['nullable', 'string', 'max:200'],
            'privacy_policy_content' => ['required', 'string', 'max:20000'],
            'terms_conditions_content' => ['required', 'string', 'max:20000'],
        ]);

        $updates = [
            'theme_primary_color' => ThemeService::sanitizeHex($validated['theme_primary_color'] ?? null, ThemeService::DEFAULT_PRIMARY),
            'theme_secondary_color' => ThemeService::sanitizeHex($validated['theme_secondary_color'] ?? null, ThemeService::DEFAULT_SECONDARY),
            'theme_preset' => trim((string) ($validated['theme_preset'] ?? 'custom')) ?: 'custom',
            'theme_mode' => ThemeService::sanitizeMode($validated['theme_mode'] ?? null, ThemeService::DEFAULT_MODE),
            'footer_copyright' => trim((string) ($validated['footer_copyright'] ?? 'All rights reserved.')),
            'privacy_policy_content' => trim($validated['privacy_policy_content']),
            'terms_conditions_content' => trim($validated['terms_conditions_content']),
        ];

        WebsiteSetting::putMany($updates, 'website');

        return back()->with('success', 'Website settings and legal pages updated successfully.');
    }

    public function seo(): View
    {
        return view('admin.settings.seo', [
            'settings' => WebsiteSetting::allAsMap(),
            'seoPages' => WebsiteSettingsDefaults::seoPageLabels(),
        ]);
    }

    public function updateSeo(Request $request): RedirectResponse
    {
        $rules = [
            'seo_site_title_suffix' => ['nullable', 'string', 'max:120'],
            'seo_default_description' => ['nullable', 'string', 'max:320'],
            'seo_default_keywords' => ['nullable', 'string', 'max:400'],
            'seo_og_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
            'remove_seo_og_image' => ['nullable', 'boolean'],
        ];

        $pageKeys = array_keys(WebsiteSettingsDefaults::seoPageLabels());
        foreach ($pageKeys as $pageKey) {
            $rules["seo_{$pageKey}_title"] = ['nullable', 'string', 'max:160'];
            $rules["seo_{$pageKey}_description"] = ['nullable', 'string', 'max:320'];
        }

        $validated = $request->validate($rules);

        $updates = [
            'seo_site_title_suffix' => trim((string) ($validated['seo_site_title_suffix'] ?? '')),
            'seo_default_description' => trim((string) ($validated['seo_default_description'] ?? '')),
            'seo_default_keywords' => trim((string) ($validated['seo_default_keywords'] ?? '')),
            'seo_robots_index' => $request->boolean('seo_robots_index') ? '1' : '0',
        ];

        foreach ($pageKeys as $pageKey) {
            $updates["seo_{$pageKey}_title"] = trim((string) ($validated["seo_{$pageKey}_title"] ?? ''));
            $updates["seo_{$pageKey}_description"] = trim((string) ($validated["seo_{$pageKey}_description"] ?? ''));
        }

        $existingOg = WebsiteSetting::getValue('seo_og_image');
        if ($request->hasFile('seo_og_image')) {
            $updates['seo_og_image'] = $this->replacePublicImage($request->file('seo_og_image'), $existingOg, 'seo', 1200);
        } elseif ($request->boolean('remove_seo_og_image')) {
            $this->deletePublicImage($existingOg);
            $updates['seo_og_image'] = '';
        }

        WebsiteSetting::putMany($updates, 'seo');

        return back()->with('success', 'SEO settings updated across all website pages.');
    }
}
