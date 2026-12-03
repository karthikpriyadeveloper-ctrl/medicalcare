<?php

namespace App\Support;

class WebsiteSettingsDefaults
{
    /**
     * Canonical list of all dynamic website, clinic info, homepage, about, contact, legal, and SEO settings.
     *
     * @return list<array{key: string, value: string, group: string, label: string, type: string}>
     */
    public static function definitions(): array
    {
        return [
            // Clinic Information
            ['key' => 'clinic_name', 'value' => 'Medicare Clinic', 'group' => 'clinic_info', 'label' => 'Clinic Name', 'type' => 'text'],
            ['key' => 'clinic_tagline', 'value' => 'Trusted Multi-Specialty Care for Every Generation', 'group' => 'clinic_info', 'label' => 'Clinic Tagline', 'type' => 'text'],
            ['key' => 'clinic_logo', 'value' => '', 'group' => 'clinic_info', 'label' => 'Clinic Logo', 'type' => 'image'],
            ['key' => 'clinic_established_year', 'value' => '2008', 'group' => 'clinic_info', 'label' => 'Established Year', 'type' => 'text'],
            ['key' => 'clinic_registration_no', 'value' => 'NABH Accredited Multi-Specialty Clinic', 'group' => 'clinic_info', 'label' => 'Accreditation / Registration', 'type' => 'text'],
            ['key' => 'clinic_footer_about', 'value' => 'Delivering compassionate, evidence-based clinical consultations, modern diagnostics, and specialist care in a calm, patient-first environment.', 'group' => 'clinic_info', 'label' => 'Footer Clinic Description', 'type' => 'textarea'],
            ['key' => 'currency_symbol', 'value' => '₹', 'group' => 'clinic_info', 'label' => 'Currency Symbol', 'type' => 'text'],

            // Home Page Management
            ['key' => 'home_hero_badge', 'value' => 'Trusted Healthcare Center', 'group' => 'homepage', 'label' => 'Hero Badge Text', 'type' => 'text'],
            ['key' => 'hero_headline', 'value' => 'Compassionate Medical Care You Can Trust.', 'group' => 'homepage', 'label' => 'Hero Headline', 'type' => 'text'],
            ['key' => 'hero_subheadline', 'value' => 'Connect with experienced specialist doctors, modern diagnostic facilities, and attentive clinical teams dedicated to your family\'s lifelong health.', 'group' => 'homepage', 'label' => 'Hero Subheadline', 'type' => 'textarea'],
            ['key' => 'home_hero_image', 'value' => '', 'group' => 'homepage', 'label' => 'Hero Banner Image', 'type' => 'image'],
            ['key' => 'home_hero_cta_text', 'value' => 'Request Appointment', 'group' => 'homepage', 'label' => 'Primary Button Label', 'type' => 'text'],
            ['key' => 'home_hero_secondary_cta_text', 'value' => 'Meet Our Doctors', 'group' => 'homepage', 'label' => 'Secondary Button Label', 'type' => 'text'],
            ['key' => 'stat_patients', 'value' => '25,000+', 'group' => 'homepage', 'label' => 'Stat 1 Value', 'type' => 'text'],
            ['key' => 'stat_patients_label', 'value' => 'Patients Cared For', 'group' => 'homepage', 'label' => 'Stat 1 Label', 'type' => 'text'],
            ['key' => 'stat_doctors', 'value' => '20+', 'group' => 'homepage', 'label' => 'Stat 2 Value', 'type' => 'text'],
            ['key' => 'stat_doctors_label', 'value' => 'Specialist Doctors', 'group' => 'homepage', 'label' => 'Stat 2 Label', 'type' => 'text'],
            ['key' => 'stat_years', 'value' => '18+', 'group' => 'homepage', 'label' => 'Stat 3 Value', 'type' => 'text'],
            ['key' => 'stat_years_label', 'value' => 'Years of Excellence', 'group' => 'homepage', 'label' => 'Stat 3 Label', 'type' => 'text'],
            ['key' => 'stat_satisfaction', 'value' => '99%', 'group' => 'homepage', 'label' => 'Stat 4 Value', 'type' => 'text'],
            ['key' => 'stat_satisfaction_label', 'value' => 'Patient Satisfaction', 'group' => 'homepage', 'label' => 'Stat 4 Label', 'type' => 'text'],
            ['key' => 'home_show_departments', 'value' => '1', 'group' => 'homepage', 'label' => 'Show Departments Section', 'type' => 'boolean'],
            ['key' => 'home_departments_title', 'value' => 'Clinical Departments', 'group' => 'homepage', 'label' => 'Departments Section Title', 'type' => 'text'],
            ['key' => 'home_departments_subtitle', 'value' => 'Organized multi-specialty departments working together for accurate diagnosis and coordinated care.', 'group' => 'homepage', 'label' => 'Departments Section Subtitle', 'type' => 'textarea'],
            ['key' => 'home_show_services', 'value' => '1', 'group' => 'homepage', 'label' => 'Show Services Section', 'type' => 'boolean'],
            ['key' => 'home_services_title', 'value' => 'Medical Services & Treatments', 'group' => 'homepage', 'label' => 'Services Section Title', 'type' => 'text'],
            ['key' => 'home_services_subtitle', 'value' => 'Comprehensive outpatient care, preventive health checkups, and modern clinical treatments.', 'group' => 'homepage', 'label' => 'Services Section Subtitle', 'type' => 'textarea'],
            ['key' => 'home_show_doctors', 'value' => '1', 'group' => 'homepage', 'label' => 'Show Doctors Section', 'type' => 'boolean'],
            ['key' => 'home_doctors_title', 'value' => 'Our Experienced Doctors', 'group' => 'homepage', 'label' => 'Doctors Section Title', 'type' => 'text'],
            ['key' => 'home_doctors_subtitle', 'value' => 'Board-certified physicians committed to ethical medical guidance and personalized treatment.', 'group' => 'homepage', 'label' => 'Doctors Section Subtitle', 'type' => 'textarea'],
            ['key' => 'home_show_facilities', 'value' => '1', 'group' => 'homepage', 'label' => 'Show Facilities Section', 'type' => 'boolean'],
            ['key' => 'home_facilities_title', 'value' => 'Modern Clinic Facilities', 'group' => 'homepage', 'label' => 'Facilities Section Title', 'type' => 'text'],
            ['key' => 'home_facilities_subtitle', 'value' => 'Clean, comfortable consultation suites and diagnostic infrastructure built around patient safety.', 'group' => 'homepage', 'label' => 'Facilities Section Subtitle', 'type' => 'textarea'],
            ['key' => 'home_show_gallery', 'value' => '1', 'group' => 'homepage', 'label' => 'Show Gallery Section', 'type' => 'boolean'],
            ['key' => 'home_gallery_title', 'value' => 'Inside Our Clinic', 'group' => 'homepage', 'label' => 'Gallery Section Title', 'type' => 'text'],
            ['key' => 'home_show_testimonials', 'value' => '1', 'group' => 'homepage', 'label' => 'Show Testimonials Section', 'type' => 'boolean'],
            ['key' => 'home_testimonials_title', 'value' => 'What Our Patients Say', 'group' => 'homepage', 'label' => 'Testimonials Section Title', 'type' => 'text'],
            ['key' => 'home_cta_title', 'value' => 'Need a Medical Consultation?', 'group' => 'homepage', 'label' => 'Bottom CTA Title', 'type' => 'text'],
            ['key' => 'home_cta_subtitle', 'value' => 'Submit an appointment request online and our clinic coordinator will confirm your visit promptly.', 'group' => 'homepage', 'label' => 'Bottom CTA Subtitle', 'type' => 'textarea'],

            // About Us Management
            ['key' => 'about_page_title', 'value' => 'About Medicare Clinic', 'group' => 'about', 'label' => 'About Page Banner Title', 'type' => 'text'],
            ['key' => 'about_page_subtitle', 'value' => 'Dedicated to accessible, ethical, and evidence-based medical care for individuals and families.', 'group' => 'about', 'label' => 'About Page Banner Subtitle', 'type' => 'textarea'],
            ['key' => 'about_heading', 'value' => 'Combining Compassionate Physicians with Modern Clinical Excellence', 'group' => 'about', 'label' => 'Main Heading', 'type' => 'text'],
            ['key' => 'about_story', 'value' => "Founded with a patient-first vision, Medicare Clinic brings together experienced specialists, modern diagnostics, and warm clinical care under one roof.\n\nFrom routine preventive checkups to chronic care management, our team takes time to listen, explain clearly, and guide every patient toward lasting wellness.", 'group' => 'about', 'label' => 'Clinic Overview / Story', 'type' => 'textarea'],
            ['key' => 'about_image', 'value' => '', 'group' => 'about', 'label' => 'About Clinic Photo', 'type' => 'image'],
            ['key' => 'about_mission', 'value' => 'To deliver timely, transparent, and evidence-based healthcare with dignity and empathy for every patient who walks through our doors.', 'group' => 'about', 'label' => 'Our Mission', 'type' => 'textarea'],
            ['key' => 'about_vision', 'value' => 'To be the most trusted neighborhood multi-specialty clinic recognized for clinical integrity, modern facilities, and lifelong patient relationships.', 'group' => 'about', 'label' => 'Our Vision', 'type' => 'textarea'],
            ['key' => 'about_pillar_1_title', 'value' => 'Experienced Specialists', 'group' => 'about', 'label' => 'Core Pillar 1 Title', 'type' => 'text'],
            ['key' => 'about_pillar_1_text', 'value' => 'Qualified physicians across key clinical specialties delivering evidence-based diagnosis and clear treatment plans.', 'group' => 'about', 'label' => 'Core Pillar 1 Description', 'type' => 'textarea'],
            ['key' => 'about_pillar_2_title', 'value' => 'Modern Diagnostic Care', 'group' => 'about', 'label' => 'Core Pillar 2 Title', 'type' => 'text'],
            ['key' => 'about_pillar_2_text', 'value' => 'Well-equipped examination rooms, ECG screening, sample collection, and hygienic outpatient procedure suites.', 'group' => 'about', 'label' => 'Core Pillar 2 Description', 'type' => 'textarea'],
            ['key' => 'about_pillar_3_title', 'value' => 'Patient-Centered Experience', 'group' => 'about', 'label' => 'Core Pillar 3 Title', 'type' => 'text'],
            ['key' => 'about_pillar_3_text', 'value' => 'Simple appointment requests, respectful communication, minimal waiting times, and dedicated follow-up guidance.', 'group' => 'about', 'label' => 'Core Pillar 3 Description', 'type' => 'textarea'],

            // Contact Information
            ['key' => 'clinic_email', 'value' => 'care@medicareclinic.com', 'group' => 'contact', 'label' => 'Clinic Email', 'type' => 'email'],
            ['key' => 'clinic_phone', 'value' => '+91 80 4123 8900', 'group' => 'contact', 'label' => 'Clinic Phone', 'type' => 'text'],
            ['key' => 'emergency_phone', 'value' => '+91 80 4123 9911', 'group' => 'contact', 'label' => 'Emergency Helpline', 'type' => 'text'],
            ['key' => 'whatsapp_number', 'value' => '+91 98100 10001', 'group' => 'contact', 'label' => 'WhatsApp Number', 'type' => 'text'],
            ['key' => 'clinic_address', 'value' => '120 Healthcare Avenue, Indiranagar, Bengaluru, Karnataka 560038', 'group' => 'contact', 'label' => 'Clinic Address', 'type' => 'textarea'],
            ['key' => 'clinic_hours', 'value' => 'Mon - Sat: 08:00 AM - 08:30 PM | Sun: 09:00 AM - 01:00 PM', 'group' => 'contact', 'label' => 'Clinic Operating Hours', 'type' => 'text'],
            ['key' => 'google_maps_embed_url', 'value' => 'https://www.google.com/maps?q=Indiranagar,+Bengaluru&output=embed', 'group' => 'contact', 'label' => 'Google Maps Embed URL', 'type' => 'text'],
            ['key' => 'google_maps_link', 'value' => 'https://maps.google.com/?q=Indiranagar,+Bengaluru', 'group' => 'contact', 'label' => 'Google Maps Directions Link', 'type' => 'text'],
            ['key' => 'social_facebook', 'value' => '', 'group' => 'contact', 'label' => 'Facebook URL', 'type' => 'text'],
            ['key' => 'social_instagram', 'value' => '', 'group' => 'contact', 'label' => 'Instagram URL', 'type' => 'text'],
            ['key' => 'social_linkedin', 'value' => '', 'group' => 'contact', 'label' => 'LinkedIn URL', 'type' => 'text'],
            ['key' => 'social_youtube', 'value' => '', 'group' => 'contact', 'label' => 'YouTube URL', 'type' => 'text'],

            // Website Settings & Legal Pages
            ['key' => 'theme_primary_color', 'value' => '#0b63ce', 'group' => 'website', 'label' => 'Primary Brand Color', 'type' => 'color'],
            ['key' => 'theme_secondary_color', 'value' => '#38bdf8', 'group' => 'website', 'label' => 'Secondary Accent Color', 'type' => 'color'],
            ['key' => 'theme_preset', 'value' => 'medicare_sky', 'group' => 'website', 'label' => 'Color Palette Preset', 'type' => 'text'],
            ['key' => 'theme_mode', 'value' => 'light', 'group' => 'website', 'label' => 'Default Theme Mode', 'type' => 'text'],
            ['key' => 'footer_copyright', 'value' => 'All rights reserved.', 'group' => 'website', 'label' => 'Footer Copyright Suffix', 'type' => 'text'],
            ['key' => 'privacy_policy_content', 'value' => "## Information We Collect\nWhen you submit an appointment request or contact inquiry through our website, we collect your name, phone number, email address, preferred consultation date/time, and any health notes you choose to share.\n\n## How We Use Your Information\nWe use your submitted details solely to schedule and confirm clinic consultations, respond to your questions, and coordinate patient care. We never sell or rent patient information to third parties.\n\n## Data Security & Retention\nAccess to submitted inquiries and appointment requests is restricted exclusively to authorized clinic administration over encrypted connections.\n\n## Contact Regarding Privacy\nIf you would like to update or remove your inquiry details, please contact our clinic administration using the phone number or email listed on our Contact Us page.", 'group' => 'website', 'label' => 'Privacy Policy Content', 'type' => 'textarea'],
            ['key' => 'terms_conditions_content', 'value' => "## General Website Use\nInformation published on this website—including doctor profiles, departments, services, and facilities—is intended for general informational purposes and does not replace an in-person clinical evaluation.\n\n## Appointment Requests\nSubmitting an online appointment request reserves a preference and is subject to clinic confirmation. For medical emergencies, please call our emergency helpline or visit the nearest emergency center immediately.\n\n## Consultation Policies\nConsultation timings, availability, and service fees displayed on the website may be updated periodically by clinic administration.\n\n## Intellectual Property\nAll logos, clinic photography, text, and layouts on this website belong to the clinic and may not be reproduced without written permission.", 'group' => 'website', 'label' => 'Terms and Conditions Content', 'type' => 'textarea'],

            // SEO Settings
            ['key' => 'seo_site_title_suffix', 'value' => 'Medicare Clinic', 'group' => 'seo', 'label' => 'Default Site Title Suffix', 'type' => 'text'],
            ['key' => 'seo_default_description', 'value' => 'Medicare Clinic provides trusted multi-specialty medical consultations, experienced doctors, modern clinic facilities, and easy online appointment requests.', 'group' => 'seo', 'label' => 'Default Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_default_keywords', 'value' => 'Medicare Clinic, doctors, medical clinic, healthcare, book appointment, specialists, departments', 'group' => 'seo', 'label' => 'Default Meta Keywords', 'type' => 'text'],
            ['key' => 'seo_og_image', 'value' => '', 'group' => 'seo', 'label' => 'Default Social Share (OG) Image', 'type' => 'image'],
            ['key' => 'seo_robots_index', 'value' => '1', 'group' => 'seo', 'label' => 'Allow Search Engine Indexing', 'type' => 'boolean'],

            // Per-Page SEO Overrides
            ['key' => 'seo_home_title', 'value' => 'Medicare Clinic - Trusted Multi-Specialty Healthcare', 'group' => 'seo', 'label' => 'Home Page Meta Title', 'type' => 'text'],
            ['key' => 'seo_home_description', 'value' => 'Visit Medicare Clinic for experienced specialist doctors, clinical departments, modern facilities, and quick online appointment requests.', 'group' => 'seo', 'label' => 'Home Page Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_about_title', 'value' => 'About Us - Medicare Clinic', 'group' => 'seo', 'label' => 'About Page Meta Title', 'type' => 'text'],
            ['key' => 'seo_about_description', 'value' => 'Learn about Medicare Clinic, our mission, vision, experienced physicians, and commitment to patient-first healthcare.', 'group' => 'seo', 'label' => 'About Page Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_doctors_title', 'value' => 'Our Doctors - Medicare Clinic', 'group' => 'seo', 'label' => 'Doctors Page Meta Title', 'type' => 'text'],
            ['key' => 'seo_doctors_description', 'value' => 'Meet our qualified specialist doctors, view qualifications, experience, consultation timings, and request an appointment online.', 'group' => 'seo', 'label' => 'Doctors Page Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_departments_title', 'value' => 'Departments - Medicare Clinic', 'group' => 'seo', 'label' => 'Departments Page Meta Title', 'type' => 'text'],
            ['key' => 'seo_departments_description', 'value' => 'Explore clinical departments at Medicare Clinic covering general medicine, cardiology, pediatrics, orthopedics, dermatology, and more.', 'group' => 'seo', 'label' => 'Departments Page Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_specializations_title', 'value' => 'Specializations - Medicare Clinic', 'group' => 'seo', 'label' => 'Specializations Page Meta Title', 'type' => 'text'],
            ['key' => 'seo_specializations_description', 'value' => 'Browse medical specializations offered by our experienced physicians and clinical care teams.', 'group' => 'seo', 'label' => 'Specializations Page Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_services_title', 'value' => 'Medical Services - Medicare Clinic', 'group' => 'seo', 'label' => 'Services Page Meta Title', 'type' => 'text'],
            ['key' => 'seo_services_description', 'value' => 'Discover our outpatient treatments, preventive health checkups, diagnostic screenings, and clinical care services.', 'group' => 'seo', 'label' => 'Services Page Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_facilities_title', 'value' => 'Clinic Facilities - Medicare Clinic', 'group' => 'seo', 'label' => 'Facilities Page Meta Title', 'type' => 'text'],
            ['key' => 'seo_facilities_description', 'value' => 'View our modern consultation rooms, diagnostic equipment, patient lounges, and sterile clinical facilities.', 'group' => 'seo', 'label' => 'Facilities Page Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_gallery_title', 'value' => 'Photo Gallery - Medicare Clinic', 'group' => 'seo', 'label' => 'Gallery Page Meta Title', 'type' => 'text'],
            ['key' => 'seo_gallery_description', 'value' => 'Take a visual tour of Medicare Clinic including our reception, consultation suites, and diagnostic areas.', 'group' => 'seo', 'label' => 'Gallery Page Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_testimonials_title', 'value' => 'Patient Testimonials - Medicare Clinic', 'group' => 'seo', 'label' => 'Testimonials Page Meta Title', 'type' => 'text'],
            ['key' => 'seo_testimonials_description', 'value' => 'Read genuine feedback and stories from patients and families cared for at Medicare Clinic.', 'group' => 'seo', 'label' => 'Testimonials Page Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_appointment_title', 'value' => 'Request an Appointment - Medicare Clinic', 'group' => 'seo', 'label' => 'Appointment Page Meta Title', 'type' => 'text'],
            ['key' => 'seo_appointment_description', 'value' => 'Submit a quick online appointment request with your preferred doctor, date, and time at Medicare Clinic.', 'group' => 'seo', 'label' => 'Appointment Page Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_contact_title', 'value' => 'Contact Us - Medicare Clinic', 'group' => 'seo', 'label' => 'Contact Page Meta Title', 'type' => 'text'],
            ['key' => 'seo_contact_description', 'value' => 'Get clinic address, phone numbers, emergency contact, operating hours, Google Maps directions, and send us a message.', 'group' => 'seo', 'label' => 'Contact Page Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_privacy_title', 'value' => 'Privacy Policy - Medicare Clinic', 'group' => 'seo', 'label' => 'Privacy Page Meta Title', 'type' => 'text'],
            ['key' => 'seo_privacy_description', 'value' => 'Read how Medicare Clinic protects patient privacy and handles appointment and contact information.', 'group' => 'seo', 'label' => 'Privacy Page Meta Description', 'type' => 'textarea'],
            ['key' => 'seo_terms_title', 'value' => 'Terms and Conditions - Medicare Clinic', 'group' => 'seo', 'label' => 'Terms Page Meta Title', 'type' => 'text'],
            ['key' => 'seo_terms_description', 'value' => 'Review the website terms and conditions and online appointment guidelines for Medicare Clinic.', 'group' => 'seo', 'label' => 'Terms Page Meta Description', 'type' => 'textarea'],
        ];
    }

    /**
     * Key => default value map.
     *
     * @return array<string, string>
     */
    public static function defaultsMap(): array
    {
        $map = [];
        foreach (self::definitions() as $item) {
            $map[$item['key']] = $item['value'];
        }

        return $map;
    }

    /**
     * Metadata keyed by setting key.
     *
     * @return array<string, array{key: string, value: string, group: string, label: string, type: string}>
     */
    public static function keyedDefinitions(): array
    {
        $map = [];
        foreach (self::definitions() as $item) {
            $map[$item['key']] = $item;
        }

        return $map;
    }

    /**
     * Public page SEO metadata definitions for the Admin SEO Settings screen.
     *
     * @return array<string, string>
     */
    public static function seoPageLabels(): array
    {
        return [
            'home' => 'Home Page',
            'about' => 'About Us',
            'doctors' => 'Doctors',
            'departments' => 'Departments',
            'specializations' => 'Specializations',
            'services' => 'Services',
            'facilities' => 'Facilities',
            'gallery' => 'Gallery',
            'testimonials' => 'Testimonials',
            'appointment' => 'Appointment Request',
            'contact' => 'Contact Us',
            'privacy' => 'Privacy Policy',
            'terms' => 'Terms and Conditions',
        ];
    }
}
