<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Facility;
use App\Models\GalleryItem;
use App\Models\Service;
use App\Models\Specialization;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Support\WebsiteSettingsDefaults;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Single Clinic Administrator account
        User::query()->updateOrCreate(
            ['email' => 'admin@medicareclinic.com'],
            [
                'name' => 'Clinic Administrator',
                'phone' => '+91 98100 10001',
                'password' => Hash::make('Admin@1234'),
                'role' => UserRole::Admin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Baseline website, homepage, about, contact, legal & SEO settings
        foreach (WebsiteSettingsDefaults::definitions() as $setting) {
            WebsiteSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
        WebsiteSetting::clearCache();

        // Departments
        $departmentsData = [
            ['code' => 'GEN', 'name' => 'General Medicine', 'specialization' => 'General Medicine', 'icon' => 'bi-heart-pulse', 'description' => 'Comprehensive primary care, chronic illness management, fever & infection evaluation, and preventive annual health checkups.', 'sort_order' => 1],
            ['code' => 'CAR', 'name' => 'Cardiology', 'specialization' => 'Cardiology', 'icon' => 'bi-activity', 'description' => 'Preventive cardiac screening, ECG evaluation, hypertension management, cholesterol guidance, and heart wellness consultations.', 'sort_order' => 2],
            ['code' => 'PED', 'name' => 'Pediatrics', 'specialization' => 'Pediatrics', 'icon' => 'bi-emoji-smile', 'description' => 'Compassionate medical care for newborns, infants, children, and adolescents including vaccinations and growth tracking.', 'sort_order' => 3],
            ['code' => 'ORT', 'name' => 'Orthopedics', 'specialization' => 'Orthopedics', 'icon' => 'bi-bandaid', 'description' => 'Joint pain treatment, back and spine consultation, fracture follow-up, sports injury management, and mobility care.', 'sort_order' => 4],
            ['code' => 'DER', 'name' => 'Dermatology', 'specialization' => 'Dermatology', 'icon' => 'bi-shield-check', 'description' => 'Clinical dermatology for skin allergies, eczema, acne, fungal infections, hair & scalp wellness, and pediatric skin care.', 'sort_order' => 5],
            ['code' => 'NEU', 'name' => 'Neurology', 'specialization' => 'Neurology', 'icon' => 'bi-cpu', 'description' => 'Specialist evaluation for migraines, dizziness, neuropathy, sleep disorders, and long-term neurological wellness.', 'sort_order' => 6],
        ];

        $departments = [];
        foreach ($departmentsData as $dept) {
            $departments[$dept['name']] = Department::query()->updateOrCreate(
                ['code' => $dept['code']],
                array_merge($dept, [
                    'slug' => Str::slug($dept['name']),
                    'is_active' => true,
                ])
            );
        }

        // Specializations
        $specializationsData = [
            ['name' => 'General Medicine', 'department' => 'General Medicine', 'icon' => 'bi-thermometer-half', 'description' => 'Internal medicine, diabetes & thyroid management, viral fevers, and preventive health assessments.', 'sort_order' => 1],
            ['name' => 'Cardiology', 'department' => 'Cardiology', 'icon' => 'bi-heart-pulse-fill', 'description' => 'Hypertension care, cardiac risk screening, ECG interpretation, and heart health optimization.', 'sort_order' => 2],
            ['name' => 'Pediatrics', 'department' => 'Pediatrics', 'icon' => 'bi-emoji-smile', 'description' => 'Childhood immunizations, newborn wellness checks, respiratory care, and pediatric nutrition.', 'sort_order' => 3],
            ['name' => 'Orthopedics', 'department' => 'Orthopedics', 'icon' => 'bi-person-walking', 'description' => 'Bone, joint, ligament, and spine consultations with non-surgical rehabilitation plans.', 'sort_order' => 4],
            ['name' => 'Dermatology', 'department' => 'Dermatology', 'icon' => 'bi-droplet-half', 'description' => 'Evidence-based clinical dermatology for allergies, acne, pigmentation, and hair loss.', 'sort_order' => 5],
            ['name' => 'Neurology', 'department' => 'Neurology', 'icon' => 'bi-clipboard2-pulse', 'description' => 'Diagnosis and management of headaches, migraines, nerve pain, and neurological conditions.', 'sort_order' => 6],
        ];

        foreach ($specializationsData as $spec) {
            Specialization::query()->updateOrCreate(
                ['name' => $spec['name']],
                [
                    'department_id' => $departments[$spec['department']]->id ?? null,
                    'icon' => $spec['icon'],
                    'description' => $spec['description'],
                    'sort_order' => $spec['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        // Doctors
        $doctorsData = [
            [
                'name' => 'Dr. Ananya Rao',
                'qualification' => 'MBBS, MD, DM (Cardiology)',
                'specialization' => 'Cardiology',
                'department' => 'Cardiology',
                'experience_years' => 14,
                'consultation_fee' => 900.00,
                'consultation_info' => 'In-clinic consultation & ECG review',
                'available_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'available_time' => 'Mon - Sat, 09:00 AM - 01:00 PM',
                'description' => 'Senior Consultant Cardiologist specializing in preventive cardiology, blood pressure care, ECG assessment, and lifestyle heart health.',
                'phone' => '+91 80 4123 8911',
                'email' => 'ananya.rao@medicareclinic.com',
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Dr. Arjun Patel',
                'qualification' => 'MBBS, MD (General Medicine)',
                'specialization' => 'General Medicine',
                'department' => 'General Medicine',
                'experience_years' => 16,
                'consultation_fee' => 600.00,
                'consultation_info' => 'Primary & family consultation',
                'available_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'available_time' => 'Mon - Sat, 08:30 AM - 06:30 PM',
                'description' => 'Senior Physician specializing in diabetes care, thyroid disorders, seasonal infections, and preventive family medicine.',
                'phone' => '+91 80 4123 8916',
                'email' => 'arjun.patel@medicareclinic.com',
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Dr. Meera Krishnan',
                'qualification' => 'MBBS, MD (Pediatrics)',
                'specialization' => 'Pediatrics',
                'department' => 'Pediatrics',
                'experience_years' => 10,
                'consultation_fee' => 700.00,
                'consultation_info' => 'Child checkups & immunization clinic',
                'available_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'available_time' => 'Mon - Sat, 09:30 AM - 05:30 PM',
                'description' => 'Compassionate Pediatrician dedicated to infant nutrition, childhood immunizations, respiratory care, and developmental screenings.',
                'phone' => '+91 80 4123 8913',
                'email' => 'meera.krishnan@medicareclinic.com',
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Dr. Siddharth Verma',
                'qualification' => 'MBBS, MS (Orthopedics)',
                'specialization' => 'Orthopedics',
                'department' => 'Orthopedics',
                'experience_years' => 15,
                'consultation_fee' => 850.00,
                'consultation_info' => 'Joint, spine & sports injury evaluation',
                'available_days' => ['Monday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'available_time' => 'Mon, Wed - Sat, 11:00 AM - 04:00 PM',
                'description' => 'Orthopedic specialist experienced in joint preservation, spine ergonomics, sports injury care, and post-trauma rehabilitation.',
                'phone' => '+91 80 4123 8914',
                'email' => 'siddharth.verma@medicareclinic.com',
                'is_featured' => true,
                'sort_order' => 4,
            ],
            [
                'name' => 'Dr. Kavya Deshmukh',
                'qualification' => 'MBBS, MD (Dermatology)',
                'specialization' => 'Dermatology',
                'department' => 'Dermatology',
                'experience_years' => 9,
                'consultation_fee' => 750.00,
                'consultation_info' => 'Clinical skin, allergy & hair consultation',
                'available_days' => ['Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'available_time' => 'Tue - Sat, 10:00 AM - 06:00 PM',
                'description' => 'Clinical Dermatologist managing eczema, acne, skin allergies, fungal infections, and hair wellness with safe, evidence-based protocols.',
                'phone' => '+91 80 4123 8915',
                'email' => 'kavya.deshmukh@medicareclinic.com',
                'is_featured' => false,
                'sort_order' => 5,
            ],
            [
                'name' => 'Dr. Rohan Kulkarni',
                'qualification' => 'MBBS, MD, DM (Neurology)',
                'specialization' => 'Neurology',
                'department' => 'Neurology',
                'experience_years' => 12,
                'consultation_fee' => 1000.00,
                'consultation_info' => 'Migraine, headache & nerve consultation',
                'available_days' => ['Monday', 'Tuesday', 'Thursday', 'Friday', 'Saturday'],
                'available_time' => 'Mon, Tue, Thu - Sat, 10:00 AM - 02:00 PM',
                'description' => 'Board-certified Neurologist focusing on migraine therapy, stroke prevention, peripheral neuropathy, and headache care.',
                'phone' => '+91 80 4123 8912',
                'email' => 'rohan.kulkarni@medicareclinic.com',
                'is_featured' => false,
                'sort_order' => 6,
            ],
        ];

        foreach ($doctorsData as $docData) {
            $deptName = $docData['department'];
            unset($docData['department']);

            Doctor::query()->updateOrCreate(
                ['slug' => Str::slug($docData['name'])],
                array_merge($docData, [
                    'department_id' => $departments[$deptName]->id ?? null,
                    'is_active' => true,
                ])
            );
        }

        // Services
        $servicesData = [
            [
                'title' => 'General Family Consultation',
                'icon' => 'bi-thermometer-half',
                'department' => 'General Medicine',
                'short_description' => 'Prompt evaluation for fever, seasonal flu, infections, digestive issues, and routine family health checkups.',
                'description' => "Our General Medicine clinic offers thorough evaluations for acute illnesses and long-term wellness.\n\nEach consultation covers complete vital signs checks, symptom review, clear medical explanations, and personalized follow-up guidance.",
                'price' => 500.00,
                'duration' => '20 mins',
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'title' => 'Heart & Blood Pressure Care',
                'icon' => 'bi-heart-pulse',
                'department' => 'Cardiology',
                'short_description' => 'ECG screening, hypertension monitoring, cholesterol guidance, and preventive cardiac checkups.',
                'description' => "Structured outpatient cardiac care for blood pressure control, preventive risk assessments, and ECG evaluation.\n\nOur cardiology specialists partner with patients to build sustainable heart-healthy routines.",
                'price' => 800.00,
                'duration' => '30 mins',
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'title' => 'Child Care & Vaccination',
                'icon' => 'bi-emoji-smile',
                'department' => 'Pediatrics',
                'short_description' => 'Gentle pediatric checkups, immunization schedules, growth tracking, and newborn nutrition guidance.',
                'description' => "Warm, child-friendly consultations covering immunizations, childhood fever care, nebulization, and milestone monitoring.",
                'price' => 600.00,
                'duration' => '25 mins',
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'title' => 'Joint, Spine & Orthopedic Care',
                'icon' => 'bi-bandaid',
                'department' => 'Orthopedics',
                'short_description' => 'Knee, back, and shoulder pain consultations, sprain care, ergonomic guidance, and injury follow-up.',
                'description' => "Focused musculoskeletal evaluation for arthritis, sports injuries, neck and lower-back pain, and mobility restoration.",
                'price' => 750.00,
                'duration' => '25 mins',
                'is_featured' => true,
                'sort_order' => 4,
            ],
            [
                'title' => 'Skin Allergy & Dermatology Care',
                'icon' => 'bi-shield-check',
                'department' => 'Dermatology',
                'short_description' => 'Safe treatment plans for rashes, acne, eczema, fungal infections, and hair fall concerns.',
                'description' => "Evidence-based clinical dermatology tailored for sensitive skin, chronic allergies, pediatric dermatology, and scalp care.",
                'price' => 700.00,
                'duration' => '25 mins',
                'is_featured' => true,
                'sort_order' => 5,
            ],
            [
                'title' => 'Preventive Health & Diagnostics',
                'icon' => 'bi-clipboard2-pulse',
                'department' => 'General Medicine',
                'short_description' => 'Annual preventive wellness packages, blood sugar & lipid panels, thyroid screening, and ECG.',
                'description' => "Comprehensive preventive checkups designed for early detection and proactive wellness across every age group.",
                'price' => 1200.00,
                'duration' => '40 mins',
                'is_featured' => true,
                'sort_order' => 6,
            ],
        ];

        foreach ($servicesData as $item) {
            Service::query()->updateOrCreate(
                ['slug' => Str::slug($item['title'])],
                array_merge($item, ['is_active' => true])
            );
        }

        // Facilities
        $facilitiesData = [
            [
                'title' => 'Modern Consultation Suites',
                'category' => 'Clinical Care',
                'icon' => 'bi-hospital',
                'short_description' => 'Private, calm, well-lit consultation rooms designed for comfortable doctor-patient conversations.',
                'description' => 'Each consultation room is equipped with digital vitals monitors, hygienic examination beds, and quiet acoustic insulation to ensure complete privacy.',
                'availability_info' => 'Mon - Sat: 08:00 AM - 08:30 PM',
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'title' => 'In-House ECG & Diagnostic Suite',
                'category' => 'Diagnostics',
                'icon' => 'bi-activity',
                'short_description' => 'Rapid 12-lead ECG testing, blood pressure monitoring, and diagnostic sample collection.',
                'description' => 'Receive timely baseline diagnostics without traveling across town. Our trained technicians conduct hygienic sample collection and ECG recordings with prompt physician review.',
                'availability_info' => 'Mon - Sat: 08:00 AM - 07:00 PM',
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'title' => 'Minor Procedure & Dressing Room',
                'category' => 'Outpatient Care',
                'icon' => 'bi-bandaid-fill',
                'short_description' => 'Sterile outpatient bay for wound dressings, nebulization, vaccinations, and observation.',
                'description' => 'Maintained under strict infection-control standards for sterile dressing changes, pediatric nebulization therapy, and routine immunizations.',
                'availability_info' => 'During all clinic hours',
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'title' => 'Patient Waiting Lounge & Accessibility',
                'category' => 'Patient Comfort',
                'icon' => 'bi-building-check',
                'short_description' => 'Wheelchair-accessible entrance, sanitized seating lounge, filtered water, and senior-friendly assistance.',
                'description' => 'Our ground-floor layout welcomes seniors, families with strollers, and patients needing mobility assistance with comfortable seating and clean restrooms.',
                'availability_info' => 'Open daily',
                'is_featured' => false,
                'sort_order' => 4,
            ],
        ];

        foreach ($facilitiesData as $facility) {
            Facility::query()->updateOrCreate(
                ['slug' => Str::slug($facility['title'])],
                array_merge($facility, ['is_active' => true])
            );
        }

        // Gallery Items
        $galleryData = [
            [
                'title' => 'Clinic Reception & Welcome Desk',
                'category' => 'Clinic Interior',
                'image' => 'images/service-placeholder.svg',
                'caption' => 'Bright, welcoming front reception desk designed for smooth patient check-in.',
                'alt_text' => 'Medicare Clinic Reception Desk',
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'title' => 'Specialist Consultation Suite',
                'category' => 'Consultation Rooms',
                'image' => 'images/doctor-placeholder.svg',
                'caption' => 'Calm, private examination suites equipped for thorough specialist care.',
                'alt_text' => 'Specialist Consultation Room',
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'title' => 'ECG & Diagnostic Area',
                'category' => 'Diagnostics',
                'image' => 'images/service-placeholder.svg',
                'caption' => 'Clean diagnostic room supporting ECG screenings and preventive checkups.',
                'alt_text' => 'Diagnostic Room at Medicare Clinic',
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'title' => 'Family Waiting Lounge',
                'category' => 'Patient Comfort',
                'image' => 'images/service-placeholder.svg',
                'caption' => 'Spacious, airy patient waiting area with comfortable seating.',
                'alt_text' => 'Medicare Clinic Patient Lounge',
                'is_featured' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($galleryData as $item) {
            GalleryItem::query()->updateOrCreate(
                ['title' => $item['title']],
                array_merge($item, ['is_active' => true])
            );
        }

        // Testimonials
        $testimonialsData = [
            [
                'patient_name' => 'Neha Kapoor',
                'patient_title' => 'Cardiology Patient',
                'rating' => 5,
                'message' => 'Requesting an appointment with Dr. Ananya Rao was effortless. The clinic is spotless, punctual, and every detail of my cardiac checkup was explained clearly.',
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'patient_name' => 'Sneha Menon',
                'patient_title' => 'Pediatrics Parent',
                'rating' => 5,
                'message' => 'Dr. Meera Krishnan is wonderful with children. From vaccinations to seasonal fever visits, we always feel listened to and well cared for.',
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'patient_name' => 'Vikramaditya Joshi',
                'patient_title' => 'Orthopedic Care Patient',
                'rating' => 5,
                'message' => 'Dr. Siddharth Verma guided my knee recovery with clear exercises and practical advice. Highly recommend Medicare Clinic for ethical, modern care.',
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'patient_name' => 'Rajesh Iyer',
                'patient_title' => 'General Medicine Patient',
                'rating' => 5,
                'message' => 'Clean facilities, friendly staff, and doctors who never rush a consultation. Our entire family visits Medicare Clinic for routine checkups.',
                'is_featured' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($testimonialsData as $t) {
            Testimonial::query()->updateOrCreate(
                ['patient_name' => $t['patient_name']],
                array_merge($t, ['is_active' => true])
            );
        }

        // Sample Appointment Request
        $firstDoctor = Doctor::query()->ordered()->first();
        if ($firstDoctor && ! Appointment::query()->exists()) {
            Appointment::query()->create([
                'appointment_number' => 'APT-'.now()->format('Ymd').'-1001',
                'doctor_id' => $firstDoctor->id,
                'specialization' => $firstDoctor->specialization,
                'appointment_date' => now()->addDays(2)->toDateString(),
                'appointment_time' => '10:00:00',
                'preferred_time_label' => '10:00 AM',
                'patient_name' => 'Aarav Sharma',
                'patient_email' => 'aarav.sharma@example.com',
                'patient_phone' => '+91 98200 20002',
                'symptoms' => 'Annual preventive checkup and blood pressure evaluation.',
                'status' => AppointmentStatus::Pending,
                'consultation_fee' => $firstDoctor->consultation_fee,
            ]);
        }
    }
}
