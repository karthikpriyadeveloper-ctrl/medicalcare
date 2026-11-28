<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PrescriptionStatus;
use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Enums\VisitQueueStatus;
use App\Models\Address;
use App\Models\Appointment;
use App\Models\Category;
use App\Models\ClinicSetting;
use App\Models\ContactMessage;
use App\Models\Doctor;
use App\Models\DoctorOrder;
use App\Models\DoctorSchedule;
use App\Models\LabTest;
use App\Models\MedicalRecord;
use App\Models\Nurse;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Payment;
use App\Models\PharmacyBatch;
use App\Models\PharmacyMedicine;
use App\Models\Product;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\VisitPrescription;
use App\Models\VitalRecord;
use App\Models\WebsiteSetting;
use App\Services\PatientRecordService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@medicareclinic.com'],
            [
                'name' => 'Dr. Vikram Mehta (Admin)',
                'phone' => '+91 98100 10001',
                'password' => Hash::make('Admin@1234'),
                'role' => UserRole::Admin,
                'gender' => 'Male',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $nurseUser = User::query()->updateOrCreate(
            ['email' => 'nurse@medicareclinic.com'],
            [
                'name' => 'Sister Kavitha R.',
                'phone' => '+91 98100 10002',
                'password' => Hash::make('Nurse@1234'),
                'role' => UserRole::Nurse,
                'gender' => 'Female',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $nurseTwoUser = User::query()->updateOrCreate(
            ['email' => 'divya.nurse@medicareclinic.com'],
            [
                'name' => 'Sister Divya S.',
                'phone' => '+91 98100 10004',
                'password' => Hash::make('Nurse@1234'),
                'role' => UserRole::Nurse,
                'gender' => 'Female',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $doctorUser = User::query()->updateOrCreate(
            ['email' => 'doctor@medicareclinic.com'],
            [
                'name' => 'Dr. Arjun Patel',
                'phone' => '+91 98100 10003',
                'password' => Hash::make('Doctor@1234'),
                'role' => UserRole::Doctor,
                'gender' => 'Male',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $primaryNurse = Nurse::query()->updateOrCreate(
            ['email' => 'nurse@medicareclinic.com'],
            [
                'user_id' => $nurseUser->id,
                'name' => 'Sister Kavitha R.',
                'phone' => '+91 98100 10002',
                'qualification' => 'B.Sc Nursing',
                'shift' => '08:30 AM - 04:30 PM',
                'experience_years' => 6,
                'is_active' => true,
            ]
        );

        Nurse::query()->updateOrCreate(
            ['email' => 'divya.nurse@medicareclinic.com'],
            [
                'user_id' => $nurseTwoUser->id,
                'name' => 'Sister Divya S.',
                'phone' => '+91 98100 10004',
                'qualification' => 'GNM Nursing',
                'shift' => '01:00 PM - 09:00 PM',
                'experience_years' => 4,
                'is_active' => true,
            ]
        );

        $patient = User::query()->updateOrCreate(
            ['email' => 'patient@medicareclinic.com'],
            [
                'name' => 'Aarav Sharma',
                'phone' => '+91 98200 20002',
                'password' => Hash::make('Patient@1234'),
                'role' => UserRole::Patient,
                'date_of_birth' => '1992-05-14',
                'gender' => 'Male',
                'blood_group' => 'O+',
                'emergency_contact' => '+91 98200 20099',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $patientTwo = User::query()->updateOrCreate(
            ['email' => 'priya@medicareclinic.com'],
            [
                'name' => 'Priya Nair',
                'phone' => '+91 98300 30003',
                'password' => Hash::make('Patient@1234'),
                'role' => UserRole::Patient,
                'date_of_birth' => '1988-11-22',
                'gender' => 'Female',
                'blood_group' => 'A+',
                'emergency_contact' => '+91 98300 30088',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        $defaultAddress = Address::query()->firstOrCreate(
            ['user_id' => $patient->id, 'label' => 'Home'],
            [
                'full_name' => $patient->name,
                'phone' => $patient->phone ?? '+91 98200 20002',
                'address_line_1' => '42 Lotus Residency, MG Road',
                'address_line_2' => 'Near City Hospital',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'postal_code' => '560001',
                'country' => 'India',
                'is_default' => true,
            ]
        );

        $settings = [
            ['key' => 'clinic_name', 'value' => 'Medicare Clinic & Pharmacy', 'group' => 'general', 'label' => 'Clinic Name', 'type' => 'text'],
            ['key' => 'clinic_tagline', 'value' => 'Comprehensive Care & Trusted Pharmacy Under One Roof', 'group' => 'general', 'label' => 'Clinic Tagline', 'type' => 'text'],
            ['key' => 'hero_headline', 'value' => 'Your Health, Our Priority.', 'group' => 'homepage', 'label' => 'Hero Headline', 'type' => 'text'],
            ['key' => 'hero_subheadline', 'value' => 'Experience compassionate clinical care from board-certified specialists and shop verified medical supplies & pharmacy essentials online.', 'group' => 'homepage', 'label' => 'Hero Subheadline', 'type' => 'textarea'],
            ['key' => 'clinic_email', 'value' => 'care@medicareclinic.com', 'group' => 'contact', 'label' => 'Clinic Email', 'type' => 'email'],
            ['key' => 'clinic_phone', 'value' => '+91 80 4123 8900', 'group' => 'contact', 'label' => 'Clinic Phone', 'type' => 'text'],
            ['key' => 'emergency_phone', 'value' => '+91 80 4123 9911', 'group' => 'contact', 'label' => '24/7 Emergency Helpline', 'type' => 'text'],
            ['key' => 'clinic_address', 'value' => '120 Healthcare Avenue, Indiranagar, Bengaluru, Karnataka 560038', 'group' => 'contact', 'label' => 'Clinic Address', 'type' => 'textarea'],
            ['key' => 'clinic_hours', 'value' => 'Mon - Sat: 08:00 AM - 09:00 PM | Sun: Emergency & Pharmacy Open', 'group' => 'contact', 'label' => 'Clinic Operating Hours', 'type' => 'text'],
            ['key' => 'shipping_fee', 'value' => '50.00', 'group' => 'commerce', 'label' => 'Standard Shipping Fee (INR)', 'type' => 'number'],
            ['key' => 'free_shipping_threshold', 'value' => '1500.00', 'group' => 'commerce', 'label' => 'Free Shipping Above (INR)', 'type' => 'number'],
            ['key' => 'tax_rate', 'value' => '5', 'group' => 'commerce', 'label' => 'GST / Tax Rate (%)', 'type' => 'number'],
            ['key' => 'stat_patients', 'value' => '25000+', 'group' => 'stats', 'label' => 'Happy Patients Treated', 'type' => 'text'],
            ['key' => 'stat_doctors', 'value' => '35+', 'group' => 'stats', 'label' => 'Specialist Doctors', 'type' => 'text'],
            ['key' => 'stat_years', 'value' => '18+', 'group' => 'stats', 'label' => 'Years of Excellence', 'type' => 'text'],
            ['key' => 'stat_satisfaction', 'value' => '99%', 'group' => 'stats', 'label' => 'Patient Satisfaction', 'type' => 'text'],
        ];

        foreach ($settings as $setting) {
            WebsiteSetting::query()->updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }

        $servicesData = [
            [
                'title' => 'Fever, Cold & General Consultation',
                'icon' => 'bi-thermometer-half',
                'department' => 'General Medicine',
                'short_description' => 'Same-day consultation for viral fever, cough, cold, body pain, infections, stomach upset, and routine family health checkups.',
                'description' => "Our General Family Clinic provides prompt evaluation and compassionate treatment for everyday illnesses including fever, seasonal flu, throat infections, gastritis, and fatigue.\n\nEvery visit includes vital signs monitoring (BP, Temperature, Pulse, SpO2), clear digital tablet prescriptions, and scheduled follow-ups.",
                'price' => 300.00,
                'duration' => '20 mins',
                'is_featured' => true,
            ],
            [
                'title' => 'BP, Sugar & Heart Care',
                'icon' => 'bi-heart-pulse',
                'department' => 'Cardiology',
                'short_description' => 'Regular blood pressure monitoring, diabetes sugar review, ECG screening, and long-term medication management.',
                'description' => "Dedicated chronic care clinic for hypertension, Type 2 diabetes, cholesterol control, and preventive cardiac evaluations.\n\nWe maintain a complete visit-by-visit reading history and structured monthly tablet schedules so patients never miss a dose.",
                'price' => 500.00,
                'duration' => '30 mins',
                'is_featured' => true,
            ],
            [
                'title' => 'Child Care & Vaccination',
                'icon' => 'bi-emoji-smile',
                'department' => 'Pediatrics',
                'short_description' => 'Gentle pediatric checkups, child fever & cough care, immunization schedules, growth monitoring, and nutrition advice.',
                'description' => "Friendly care for infants, children, and school-going kids.\n\nIncludes routine vaccinations, nebulization for wheezing/cough, pediatric fever management, and developmental checkups.",
                'price' => 400.00,
                'duration' => '25 mins',
                'is_featured' => true,
            ],
            [
                'title' => 'Wound Dressing & Joint Pain Care',
                'icon' => 'bi-bandaid',
                'department' => 'Orthopedics',
                'short_description' => 'Sterile wound dressing, minor injury care, stitches removal, sprain support, back/knee pain relief, and injections.',
                'description' => "Walk-in outpatient procedure care for minor cuts, diabetic foot dressing, joint pain, muscle sprains, and post-surgical dressing changes.\n\nHandled safely with sterile clinical equipment and clear home-care instructions.",
                'price' => 350.00,
                'duration' => '25 mins',
                'is_featured' => true,
            ],
            [
                'title' => 'Skin Allergy & Dermatology Care',
                'icon' => 'bi-shield-check',
                'department' => 'Dermatology',
                'short_description' => 'Treatment for skin rashes, fungal infections, acne, eczema, itching, and allergy consultations.',
                'description' => "Evidence-based neighborhood skin clinic managing acute allergies, rashes, fungal infections, hair fall, and chronic eczema with safe topical and oral regimens.",
                'price' => 450.00,
                'duration' => '25 mins',
                'is_featured' => true,
            ],
            [
                'title' => 'ECG, Blood Tests & Health Checkup',
                'icon' => 'bi-clipboard2-pulse',
                'department' => 'Neurology',
                'short_description' => 'In-clinic ECG, fasting blood sugar, CBC/thyroid/lipid lab collection, headache evaluation, and full preventive checkups.',
                'description' => "Convenient neighborhood diagnostic screening with same-day report review by our clinic physician.\n\nIncludes blood sample collection, ECG, migraine evaluation, and personalized preventive wellness guidance.",
                'price' => 600.00,
                'duration' => '30 mins',
                'is_featured' => true,
            ],
        ];

        foreach ($servicesData as $item) {
            Service::query()->updateOrCreate(
                ['slug' => Str::slug($item['title'])],
                array_merge($item, ['is_active' => true])
            );
        }

        $doctorsData = [
            [
                'name' => 'Dr. Ananya Rao',
                'qualification' => 'MBBS, MD, DM (Cardiology)',
                'specialization' => 'Cardiology',
                'experience_years' => 14,
                'consultation_fee' => 1200.00,
                'available_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'available_time' => '09:00 AM - 01:00 PM',
                'description' => 'Senior Consultant Cardiologist specializing in preventive cardiology, heart failure management, echocardiography, and hypertension care with over 14 years of clinical leadership.',
                'phone' => '+91 80 4123 8911',
                'email' => 'ananya.rao@medicareclinic.com',
                'is_featured' => true,
                'schedules' => [
                    ['start' => '09:00:00', 'end' => '13:00:00', 'duration' => 30],
                ],
            ],
            [
                'name' => 'Dr. Rohan Kulkarni',
                'qualification' => 'MBBS, MD, DM (Neurology)',
                'specialization' => 'Neurology',
                'experience_years' => 12,
                'consultation_fee' => 1400.00,
                'available_days' => ['Monday', 'Tuesday', 'Thursday', 'Friday', 'Saturday'],
                'available_time' => '10:00 AM - 02:00 PM',
                'description' => 'Board-certified Neurologist focusing on migraine therapy, stroke prevention, peripheral neuropathy, and epilepsy management.',
                'phone' => '+91 80 4123 8912',
                'email' => 'rohan.kulkarni@medicareclinic.com',
                'is_featured' => true,
                'schedules' => [
                    ['start' => '10:00:00', 'end' => '14:00:00', 'duration' => 30],
                ],
            ],
            [
                'name' => 'Dr. Meera Krishnan',
                'qualification' => 'MBBS, MD (Pediatrics)',
                'specialization' => 'Pediatrics',
                'experience_years' => 10,
                'consultation_fee' => 700.00,
                'available_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'available_time' => '09:30 AM - 05:30 PM',
                'description' => 'Compassionate Pediatrician dedicated to infant nutrition, childhood immunizations, respiratory wellness, and developmental screenings.',
                'phone' => '+91 80 4123 8913',
                'email' => 'meera.krishnan@medicareclinic.com',
                'is_featured' => true,
                'schedules' => [
                    ['start' => '09:30:00', 'end' => '13:00:00', 'duration' => 30],
                    ['start' => '14:30:00', 'end' => '17:30:00', 'duration' => 30],
                ],
            ],
            [
                'name' => 'Dr. Siddharth Verma',
                'qualification' => 'MBBS, MS (Orthopedics)',
                'specialization' => 'Orthopedics',
                'experience_years' => 15,
                'consultation_fee' => 1000.00,
                'available_days' => ['Monday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'available_time' => '11:00 AM - 04:00 PM',
                'description' => 'Orthopedic Surgeon and Sports Injury specialist experienced in joint preservation, spine ergonomics, and post-trauma rehabilitation.',
                'phone' => '+91 80 4123 8914',
                'email' => 'siddharth.verma@medicareclinic.com',
                'is_featured' => true,
                'schedules' => [
                    ['start' => '11:00:00', 'end' => '16:00:00', 'duration' => 30],
                ],
            ],
            [
                'name' => 'Dr. Kavya Deshmukh',
                'qualification' => 'MBBS, MD (Dermatology)',
                'specialization' => 'Dermatology',
                'experience_years' => 9,
                'consultation_fee' => 850.00,
                'available_days' => ['Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'available_time' => '10:00 AM - 06:00 PM',
                'description' => 'Clinical and Aesthetic Dermatologist managing chronic eczema, acne, fungal infections, pediatric skin care, and trichology.',
                'phone' => '+91 80 4123 8915',
                'email' => 'kavya.deshmukh@medicareclinic.com',
                'is_featured' => false,
                'schedules' => [
                    ['start' => '10:00:00', 'end' => '13:30:00', 'duration' => 30],
                    ['start' => '15:00:00', 'end' => '18:00:00', 'duration' => 30],
                ],
            ],
            [
                'name' => 'Dr. Arjun Patel',
                'qualification' => 'MBBS, MD (General Medicine)',
                'specialization' => 'General Medicine',
                'experience_years' => 16,
                'consultation_fee' => 600.00,
                'available_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'available_time' => '08:30 AM - 06:30 PM',
                'description' => 'Senior Physician specializing in diabetes care, thyroid disorders, infectious diseases, geriatric medicine, and preventive health assessments.',
                'phone' => '+91 80 4123 8916',
                'email' => 'arjun.patel@medicareclinic.com',
                'is_featured' => false,
                'schedules' => [
                    ['start' => '08:30:00', 'end' => '13:00:00', 'duration' => 30],
                    ['start' => '14:30:00', 'end' => '18:30:00', 'duration' => 30],
                ],
            ],
        ];

        foreach ($doctorsData as $docData) {
            $schedules = $docData['schedules'];
            unset($docData['schedules']);

            $doctor = Doctor::query()->updateOrCreate(
                ['slug' => Str::slug($docData['name'])],
                array_merge($docData, [
                    'is_active' => true,
                    'user_id' => $docData['name'] === 'Dr. Arjun Patel' ? $doctorUser->id : null,
                ])
            );

            $doctor->schedules()->delete();
            foreach ($docData['available_days'] as $day) {
                foreach ($schedules as $window) {
                    DoctorSchedule::query()->create([
                        'doctor_id' => $doctor->id,
                        'day_of_week' => $day,
                        'start_time' => $window['start'],
                        'end_time' => $window['end'],
                        'slot_duration_minutes' => $window['duration'],
                        'is_active' => true,
                    ]);
                }
            }
        }

        $categoriesData = [
            ['name' => 'Medical Equipment', 'icon' => 'bi-hospital', 'sort_order' => 1, 'description' => 'Hospital-grade nebulizers, oxygen concentrators, CPAP masks, and clinical home-care devices.'],
            ['name' => 'First Aid Products', 'icon' => 'bi-bandaid-fill', 'sort_order' => 2, 'description' => 'Sterile bandages, emergency trauma kits, antiseptic solutions, and burn dressings.'],
            ['name' => 'Healthcare Accessories', 'icon' => 'bi-bag-heart', 'sort_order' => 3, 'description' => 'Pill organizers, compression sleeves, hot/cold therapy packs, and posture supports.'],
            ['name' => 'Personal Care', 'icon' => 'bi-droplet-half', 'sort_order' => 4, 'description' => 'Dermatologist-tested sanitizers, hypoallergenic cleansers, oral care, and hygiene essentials.'],
            ['name' => 'Diagnostic Equipment', 'icon' => 'bi-thermometer-half', 'sort_order' => 5, 'description' => 'Digital BP monitors, pulse oximeters, glucometers, and infrared thermometers.'],
            ['name' => 'Mobility Aids', 'icon' => 'bi-person-wheelchair', 'sort_order' => 6, 'description' => 'Lightweight folding wheelchairs, ergonomic walking canes, crutches, and rollators.'],
            ['name' => 'General Medical Supplies', 'icon' => 'bi-capsule', 'sort_order' => 7, 'description' => 'Nitrile examination gloves, N95 respirators, sterile syringes, and prescription pharmacy formulations.'],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['name']] = Category::query()->updateOrCreate(
                ['slug' => Str::slug($cat['name'])],
                array_merge($cat, ['is_active' => true])
            );
        }

        $productsData = [
            [
                'category' => 'Diagnostic Equipment',
                'name' => 'Omron Digital Blood Pressure Monitor',
                'sku' => 'MC-DIAG-1001',
                'short_description' => 'Clinically validated upper-arm automatic BP monitor with irregular heartbeat indicator.',
                'description' => "Accurate oscillometric upper-arm blood pressure monitor designed for daily home hypertension tracking.\n\nIncludes IntelliSense cuff (22-42 cm), 60-reading memory log, hypertension alert indicator, and carrying pouch.",
                'price' => 3299.00,
                'discount_price' => 2699.00,
                'stock_quantity' => 35,
                'requires_prescription' => false,
                'is_featured' => true,
                'manufacturer' => 'Omron Healthcare',
            ],
            [
                'category' => 'Diagnostic Equipment',
                'name' => 'Fingertip Pulse Oximeter OLED',
                'sku' => 'MC-DIAG-1002',
                'short_description' => 'Dual-color OLED SpO2 oxygen saturation & pulse rate monitor with perfusion index.',
                'description' => "Compact, fast-reading fingertip pulse oximeter providing SpO2 percentage, pulse rate (BPM), and waveform bar graph within 5 seconds.",
                'price' => 1499.00,
                'discount_price' => 1149.00,
                'stock_quantity' => 60,
                'requires_prescription' => false,
                'is_featured' => true,
                'manufacturer' => 'Dr. Trust Medical',
            ],
            [
                'category' => 'Diagnostic Equipment',
                'name' => 'AccuSure Blood Glucose Glucometer Kit',
                'sku' => 'MC-DIAG-1003',
                'short_description' => 'No-coding blood sugar testing meter with 25 test strips, lancing device, and lancets.',
                'description' => "Rapid 5-second blood glucose monitoring kit requiring only a 0.5 uL blood sample. Stores 500 readings with 7/14/30-day averages.",
                'price' => 1850.00,
                'discount_price' => 1490.00,
                'stock_quantity' => 42,
                'requires_prescription' => false,
                'is_featured' => false,
                'manufacturer' => 'AccuSure',
            ],
            [
                'category' => 'Medical Equipment',
                'name' => 'Compressor Nebulizer Machine (Adult & Pediatric)',
                'sku' => 'MC-EQP-2001',
                'short_description' => 'Low-noise piston compressor nebulizer for asthma, COPD, and respiratory therapy.',
                'description' => "Medical-grade nebulizer delivering fine aerosol particle size (MMAD 3.0 um) for effective lower airway medication delivery. Includes adult mask, pediatric mask, mouthpiece, and air tubing.",
                'price' => 2950.00,
                'discount_price' => 2390.00,
                'stock_quantity' => 22,
                'requires_prescription' => false,
                'is_featured' => true,
                'manufacturer' => 'Philips Respironics',
            ],
            [
                'category' => 'Medical Equipment',
                'name' => 'Budesonide Respules Inhalation Suspension (Rx)',
                'sku' => 'MC-RX-2002',
                'short_description' => 'Prescription-only respiratory nebulizer ampoules (20 x 2mL). Valid physician prescription required.',
                'description' => "Sterile inhalation suspension used with compressor nebulizers for maintenance management of bronchial asthma.\n\nImportant: This is a Schedule-H prescription-only formulation. A valid doctor's prescription must be uploaded and verified before dispatch.",
                'price' => 680.00,
                'discount_price' => null,
                'stock_quantity' => 40,
                'requires_prescription' => true,
                'is_featured' => false,
                'manufacturer' => 'Cipla Respiratory',
            ],
            [
                'category' => 'First Aid Products',
                'name' => 'Medicare 120-Piece Emergency First Aid Kit',
                'sku' => 'MC-FA-3001',
                'short_description' => 'Complete trauma & family first aid box with sterile dressings, antiseptic wipes, and scissors.',
                'description' => "Water-resistant portable clinic-grade first aid kit equipped with sterile gauze pads, adhesive bandages, povidone-iodine swabs, triangular bandage, thermal blanket, and stainless shears.",
                'price' => 1299.00,
                'discount_price' => 999.00,
                'stock_quantity' => 50,
                'requires_prescription' => false,
                'is_featured' => true,
                'manufacturer' => 'Medicare Supplies',
            ],
            [
                'category' => 'First Aid Products',
                'name' => 'Sterile Hydrocolloid Wound Dressing Pack (10s)',
                'sku' => 'MC-FA-3002',
                'short_description' => 'Waterproof breathable dressings that accelerate moist wound healing.',
                'description' => "Individually wrapped sterile hydrocolloid patches ideal for minor burns, surgical incisions, and abrasions.",
                'price' => 540.00,
                'discount_price' => 450.00,
                'stock_quantity' => 75,
                'requires_prescription' => false,
                'is_featured' => false,
                'manufacturer' => '3M Health Care',
            ],
            [
                'category' => 'Healthcare Accessories',
                'name' => 'Orthopedic Lumbar Support Back Brace',
                'sku' => 'MC-ACC-4001',
                'short_description' => 'Breathable dual-compression lumbar belt for lower back pain and posture stability.',
                'description' => "Ergonomically contoured lumbar belt featuring flexible aluminum stays and double-pull elastic straps for customized spinal support.",
                'price' => 1399.00,
                'discount_price' => 1099.00,
                'stock_quantity' => 28,
                'requires_prescription' => false,
                'is_featured' => false,
                'manufacturer' => 'Tynor Orthotics',
            ],
            [
                'category' => 'Healthcare Accessories',
                'name' => 'Digital Weekly Pill & Dosage Organizer',
                'sku' => 'MC-ACC-4002',
                'short_description' => '7-day AM/PM BPA-free medication box with tactile braille markings and reminder alarm.',
                'description' => "Keep daily prescriptions organized cleanly with 14 removable compartments and programmable medication alert chimes.",
                'price' => 650.00,
                'discount_price' => 520.00,
                'stock_quantity' => 45,
                'requires_prescription' => false,
                'is_featured' => false,
                'manufacturer' => 'MediSafe',
            ],
            [
                'category' => 'Personal Care',
                'name' => 'Clinical Alcohol Hand Rub Sanitizer (500ml)',
                'sku' => 'MC-PC-5001',
                'short_description' => 'WHO-recommended 75% isopropyl formulation with aloe moisturizers.',
                'description' => "Hospital-grade fast-drying hand antiseptic effective against 99.9% of common bacteria and enveloped viruses without drying skin.",
                'price' => 349.00,
                'discount_price' => 279.00,
                'stock_quantity' => 120,
                'requires_prescription' => false,
                'is_featured' => false,
                'manufacturer' => 'Microshield',
            ],
            [
                'category' => 'Personal Care',
                'name' => 'Cetaphil Gentle Skin Barrier Cleanser (250ml)',
                'sku' => 'MC-PC-5002',
                'short_description' => 'Dermatologist-recommended soap-free cleanser for sensitive and eczema-prone skin.',
                'description' => "Non-irritating, fragrance-free hydrating facial and body wash formulated with niacinamide and panthenol.",
                'price' => 699.00,
                'discount_price' => 599.00,
                'stock_quantity' => 55,
                'requires_prescription' => false,
                'is_featured' => false,
                'manufacturer' => 'Galderma',
            ],
            [
                'category' => 'Mobility Aids',
                'name' => 'Lightweight Folding Aluminum Wheelchair',
                'sku' => 'MC-MOB-6001',
                'short_description' => 'Powder-coated folding transit wheelchair with flip-up armrests and dual hand brakes.',
                'description' => "Durable 11.5 kg aluminum wheelchair supporting up to 115 kg, featuring puncture-proof solid wheels, detachable footrests, and breathable nylon seat.",
                'price' => 12499.00,
                'discount_price' => 10499.00,
                'stock_quantity' => 10,
                'requires_prescription' => false,
                'is_featured' => true,
                'manufacturer' => 'Karma Healthcare',
            ],
            [
                'category' => 'Mobility Aids',
                'name' => 'Ergonomic Height-Adjustable Quad Walking Cane',
                'sku' => 'MC-MOB-6002',
                'short_description' => '4-prong anti-slip aluminum walking stick with soft contoured grip.',
                'description' => "Provides superior stability during post-operative recovery or geriatric mobility with 10-level push-button height adjustment.",
                'price' => 1199.00,
                'discount_price' => 949.00,
                'stock_quantity' => 30,
                'requires_prescription' => false,
                'is_featured' => false,
                'manufacturer' => 'Vissco Rehab',
            ],
            [
                'category' => 'General Medical Supplies',
                'name' => 'Powder-Free Nitrile Examination Gloves (Box of 100)',
                'sku' => 'MC-SUP-7001',
                'short_description' => 'Latex-free medical-grade blue nitrile gloves, textured fingertips (Size M/L).',
                'description' => "Puncture-resistant AQL 1.5 clinical nitrile examination gloves suitable for home care, wound dressing, and clinical procedures.",
                'price' => 799.00,
                'discount_price' => 649.00,
                'stock_quantity' => 90,
                'requires_prescription' => false,
                'is_featured' => false,
                'manufacturer' => 'Medline',
            ],
            [
                'category' => 'General Medical Supplies',
                'name' => 'Amoxicillin + Clavulanate 625mg Antibiotic Tablets (Rx)',
                'sku' => 'MC-RX-7002',
                'short_description' => 'Prescription-only broad-spectrum antibiotic strip (10 tablets). Doctor prescription mandatory.',
                'description' => "Dispensed strictly upon presentation and pharmacist verification of a valid registered medical practitioner's prescription.",
                'price' => 245.00,
                'discount_price' => null,
                'stock_quantity' => 80,
                'requires_prescription' => true,
                'is_featured' => false,
                'manufacturer' => 'Medicare Pharmacy Lab',
            ],
        ];

        foreach ($productsData as $prod) {
            $category = $categories[$prod['category']];
            unset($prod['category']);

            Product::query()->updateOrCreate(
                ['sku' => $prod['sku']],
                array_merge($prod, [
                    'category_id' => $category->id,
                    'slug' => Str::slug($prod['name']),
                    'status' => ProductStatus::Active,
                ])
            );
        }

        $testimonialsData = [
            [
                'patient_name' => 'Neha Kapoor',
                'patient_title' => 'Cardiology Patient',
                'rating' => 5,
                'message' => 'Booking my ECG and consultation with Dr. Ananya Rao took less than two minutes online. The clinic is spotless, punctual, and deeply reassuring.',
                'is_featured' => true,
            ],
            [
                'patient_name' => 'Rajesh Iyer',
                'patient_title' => 'Pharmacy & Home Care Customer',
                'rating' => 5,
                'message' => 'Ordered an Omron BP monitor and my father\'s wheelchair from the Medicare store. Authentic products arrived the next day with clear instructions.',
                'is_featured' => true,
            ],
            [
                'patient_name' => 'Sneha Menon',
                'patient_title' => 'Pediatrics Parent',
                'rating' => 5,
                'message' => 'Dr. Meera Krishnan is wonderful with kids. Being able to track appointments and order pediatric supplies from one dashboard saves so much time.',
                'is_featured' => true,
            ],
            [
                'patient_name' => 'Vikramaditya Joshi',
                'patient_title' => 'Orthopedic Rehab Patient',
                'rating' => 5,
                'message' => 'The orthopedic team guided my knee recovery seamlessly. Even prescription verification for my medication order was handled professionally.',
                'is_featured' => true,
            ],
        ];

        foreach ($testimonialsData as $t) {
            Testimonial::query()->updateOrCreate(
                ['patient_name' => $t['patient_name']],
                array_merge($t, ['is_active' => true])
            );
        }

        $firstDoctor = Doctor::query()->first();
        if ($firstDoctor && ! Appointment::query()->exists()) {
            Appointment::query()->create([
                'appointment_number' => 'APT-' . now()->format('Ymd') . '-1001',
                'user_id' => $patient->id,
                'doctor_id' => $firstDoctor->id,
                'specialization' => $firstDoctor->specialization,
                'appointment_date' => now()->addDays(2)->toDateString(),
                'appointment_time' => '10:00:00',
                'patient_name' => $patient->name,
                'patient_email' => $patient->email,
                'patient_phone' => $patient->phone ?? '+91 98200 20002',
                'patient_age' => 34,
                'patient_gender' => 'Male',
                'symptoms' => 'Routine annual cardiac screening and blood pressure check.',
                'status' => AppointmentStatus::Confirmed,
                'consultation_fee' => $firstDoctor->consultation_fee,
            ]);
        }

        $sampleProduct = Product::query()->where('requires_prescription', false)->first();
        if ($sampleProduct && ! Order::query()->exists()) {
            $subtotal = $sampleProduct->effective_price;
            $tax = round($subtotal * 0.05, 2);
            $shipping = 0.00;
            $total = $subtotal + $tax + $shipping;

            $order = Order::query()->create([
                'order_number' => 'ORD-' . now()->format('Ymd') . '-1001',
                'user_id' => $patient->id,
                'address_id' => $defaultAddress->id,
                'shipping_name' => $defaultAddress->full_name,
                'shipping_email' => $patient->email,
                'shipping_phone' => $defaultAddress->phone,
                'shipping_address' => $defaultAddress->address_line_1,
                'shipping_city' => $defaultAddress->city,
                'shipping_state' => $defaultAddress->state,
                'shipping_postal_code' => $defaultAddress->postal_code,
                'subtotal' => $subtotal,
                'shipping_cost' => $shipping,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'status' => OrderStatus::Delivered,
                'payment_method' => PaymentMethod::CashOnDelivery,
                'payment_status' => PaymentStatus::Paid,
                'requires_prescription' => false,
                'prescription_status' => PrescriptionStatus::NotRequired,
            ]);

            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $sampleProduct->id,
                'product_name' => $sampleProduct->name,
                'product_sku' => $sampleProduct->sku,
                'quantity' => 1,
                'unit_price' => $sampleProduct->effective_price,
                'total_price' => $sampleProduct->effective_price,
                'requires_prescription' => false,
            ]);

            Payment::query()->create([
                'order_id' => $order->id,
                'user_id' => $patient->id,
                'payment_method' => PaymentMethod::CashOnDelivery,
                'transaction_id' => 'COD-' . strtoupper(Str::random(10)),
                'amount' => $total,
                'currency' => 'INR',
                'status' => PaymentStatus::Paid,
                'paid_at' => now()->subDays(1),
            ]);
        }

        if (! PatientVisit::query()->exists()) {
            $generalDoctor = Doctor::query()->where('specialization', 'General Medicine')->first() ?? $firstDoctor;
            $feverService = Service::query()->where('department', 'General Medicine')->first();
            $bpService = Service::query()->where('department', 'Cardiology')->first();

            if ($generalDoctor) {
                $pastVisit = PatientVisit::query()->create([
                    'visit_number' => 'VIS-' . now()->subDays(10)->format('Ymd') . '-1001',
                    'token_number' => 1,
                    'visit_date' => now()->subDays(10)->toDateString(),
                    'user_id' => $patient->id,
                    'doctor_id' => $generalDoctor->id,
                    'nurse_id' => $primaryNurse->id,
                    'service_id' => $feverService?->id,
                    'patient_name' => $patient->name,
                    'patient_phone' => $patient->phone ?? '+91 98200 20002',
                    'patient_age' => 34,
                    'patient_gender' => 'Male',
                    'visit_type' => 'walk_in',
                    'queue_status' => VisitQueueStatus::Completed,
                    'blood_pressure' => '122/80 mmHg',
                    'temperature' => '100.4',
                    'pulse_rate' => '84 bpm',
                    'weight_kg' => 72.5,
                    'spo2' => '98%',
                    'chief_complaint' => 'Fever, mild throat pain, and body ache for 2 days.',
                    'diagnosis' => 'Acute Viral Fever with Upper Respiratory Infection',
                    'doctor_notes' => 'Drink warm fluids, take adequate rest, and avoid cold beverages.',
                    'nurse_instructions' => 'Give Paracetamol IM injection and explain 1-1-1 tablets after food.',
                    'follow_up_date' => now()->subDays(5)->toDateString(),
                    'consultation_fee' => 300.00,
                    'injection_fee' => 150.00,
                    'treatment_fee' => 0.00,
                    'medicine_fee' => 111.00,
                    'total_bill' => 561.00,
                    'payment_mode' => 'upi',
                    'payment_status' => 'paid',
                    'nurse_notified_at' => now()->subDays(10),
                    'nurse_completed_at' => now()->subDays(10),
                ]);

                $sampleRxOne = [
                    ['sort_order' => 1, 'medicine_name' => 'Paracetamol 1g Injection (IM)', 'medicine_type' => 'Injection', 'dosage' => '1 Dose', 'timing' => 'At Clinic', 'duration' => 'Stat', 'quantity' => 1, 'unit_price' => 150, 'line_total' => 150, 'instructions' => 'IM injection given at clinic', 'is_given' => true],
                    ['sort_order' => 2, 'medicine_name' => 'Dolo 650mg (Paracetamol)', 'medicine_type' => 'Tablet', 'dosage' => '1-1-1', 'timing' => 'After Food', 'duration' => '3 Days', 'quantity' => 9, 'unit_price' => 4, 'line_total' => 36, 'instructions' => 'Take for fever & body pain', 'is_given' => true],
                    ['sort_order' => 3, 'medicine_name' => 'Pantoprazole 40mg', 'medicine_type' => 'Tablet', 'dosage' => '1-0-0', 'timing' => 'Before Food', 'duration' => '5 Days', 'quantity' => 5, 'unit_price' => 10, 'line_total' => 50, 'instructions' => 'Morning empty stomach', 'is_given' => true],
                    ['sort_order' => 4, 'medicine_name' => 'Cetirizine 10mg', 'medicine_type' => 'Tablet', 'dosage' => '0-0-1', 'timing' => 'After Food', 'duration' => '5 Days', 'quantity' => 5, 'unit_price' => 5, 'line_total' => 25, 'instructions' => 'Take at bedtime', 'is_given' => true],
                ];

                foreach ($sampleRxOne as $rx) {
                    VisitPrescription::query()->create(array_merge($rx, ['patient_visit_id' => $pastVisit->id]));
                }

                $todayVisit = PatientVisit::query()->create([
                    'visit_number' => 'VIS-' . now()->format('Ymd') . '-1002',
                    'token_number' => 1,
                    'visit_date' => now()->toDateString(),
                    'user_id' => $patient->id,
                    'doctor_id' => $firstDoctor?->id ?? $generalDoctor->id,
                    'nurse_id' => $primaryNurse->id,
                    'service_id' => $bpService?->id,
                    'patient_name' => $patient->name,
                    'patient_phone' => $patient->phone ?? '+91 98200 20002',
                    'patient_age' => 34,
                    'patient_gender' => 'Male',
                    'visit_type' => 'follow_up',
                    'queue_status' => VisitQueueStatus::Completed,
                    'blood_pressure' => '132/84 mmHg',
                    'temperature' => '98.4',
                    'pulse_rate' => '76 bpm',
                    'weight_kg' => 72.0,
                    'spo2' => '99%',
                    'chief_complaint' => 'Routine blood pressure and fasting sugar checkup.',
                    'diagnosis' => 'Borderline Hypertension - Lifestyle & Routine Review',
                    'doctor_notes' => 'Reduce salt intake, walk 30 minutes daily, recheck BP in 2 weeks.',
                    'follow_up_date' => now()->addDays(14)->toDateString(),
                    'consultation_fee' => 500.00,
                    'injection_fee' => 0.00,
                    'treatment_fee' => 150.00,
                    'medicine_fee' => 150.00,
                    'total_bill' => 800.00,
                    'payment_mode' => 'cash',
                    'payment_status' => 'paid',
                    'nurse_completed_at' => now(),
                ]);

                $sampleRxTwo = [
                    ['sort_order' => 1, 'medicine_name' => 'Amlodipine 5mg', 'medicine_type' => 'Tablet', 'dosage' => '1-0-0', 'timing' => 'After Food', 'duration' => '15 Days', 'quantity' => 15, 'unit_price' => 6, 'line_total' => 90, 'instructions' => 'Take every morning at the same time', 'is_given' => true],
                    ['sort_order' => 2, 'medicine_name' => 'B-Complex Multivitamin', 'medicine_type' => 'Capsule', 'dosage' => '0-1-0', 'timing' => 'After Food', 'duration' => '15 Days', 'quantity' => 15, 'unit_price' => 4, 'line_total' => 60, 'instructions' => 'After lunch', 'is_given' => true],
                ];

                foreach ($sampleRxTwo as $rx) {
                    VisitPrescription::query()->create(array_merge($rx, ['patient_visit_id' => $todayVisit->id]));
                }

                // Live sample patient checked by Nurse & waiting for Doctor in Doctor Panel!
                PatientVisit::query()->create([
                    'visit_number' => 'VIS-' . now()->format('Ymd') . '-1003',
                    'token_number' => 2,
                    'visit_date' => now()->toDateString(),
                    'user_id' => $patientTwo->id,
                    'doctor_id' => $generalDoctor->id,
                    'nurse_id' => $primaryNurse->id,
                    'service_id' => $feverService?->id,
                    'patient_name' => $patientTwo->name,
                    'patient_phone' => $patientTwo->phone ?? '+91 98300 30003',
                    'patient_age' => 37,
                    'patient_gender' => 'Female',
                    'visit_type' => 'walk_in',
                    'queue_status' => VisitQueueStatus::SentToDoctor,
                    'blood_pressure' => '118/76 mmHg',
                    'temperature' => '99.8',
                    'pulse_rate' => '82 bpm',
                    'weight_kg' => 58.5,
                    'spo2' => '99%',
                    'chief_complaint' => 'Body pain, mild fever and headache since morning.',
                    'consultation_fee' => 300.00,
                    'injection_fee' => 0.00,
                    'treatment_fee' => 0.00,
                    'medicine_fee' => 0.00,
                    'total_bill' => 300.00,
                    'payment_mode' => 'cash',
                    'payment_status' => 'unpaid',
                ]);
            }
        }

        if (! ContactMessage::query()->exists()) {
            ContactMessage::query()->create([
                'name' => 'Karthik Rao',
                'email' => 'karthik@example.com',
                'phone' => '+91 98450 11223',
                'subject' => 'Corporate Annual Health Checkup Inquiry',
                'message' => 'Hello, we would like to schedule annual preventive checkups for 25 employees next month.',
                'status' => 'unread',
            ]);
        }

        // Additional Clinic Staff Role Accounts
        $extraStaff = [
            [
                'email' => 'receptionist@medicareclinic.com',
                'name' => 'Anjali Deshpande (Reception)',
                'phone' => '+91 98100 10005',
                'password' => Hash::make('Reception@1234'),
                'role' => UserRole::Receptionist,
                'gender' => 'Female',
            ],
            [
                'email' => 'pharmacist@medicareclinic.com',
                'name' => 'Suresh Kumar (Pharmacist)',
                'phone' => '+91 98100 10006',
                'password' => Hash::make('Pharma@1234'),
                'role' => UserRole::Pharmacist,
                'gender' => 'Male',
            ],
            [
                'email' => 'accountant@medicareclinic.com',
                'name' => 'Ramesh Iyer (Accountant)',
                'phone' => '+91 98100 10007',
                'password' => Hash::make('Account@1234'),
                'role' => UserRole::Accountant,
                'gender' => 'Male',
            ],
            [
                'email' => 'lab@medicareclinic.com',
                'name' => 'Deepak Nair (Lab Tech)',
                'phone' => '+91 98100 10008',
                'password' => Hash::make('LabTech@1234'),
                'role' => UserRole::LabTechnician,
                'gender' => 'Male',
            ],
        ];

        foreach ($extraStaff as $staff) {
            User::query()->updateOrCreate(
                ['email' => $staff['email']],
                array_merge($staff, [
                    'is_active' => true,
                    'email_verified_at' => now(),
                ])
            );
        }

        $clinicOperationalSettings = [
            ['key' => 'clinic_name', 'value' => 'Medicare Clinic & Pharmacy', 'group' => 'identity', 'label' => 'Clinic Display Name', 'type' => 'text'],
            ['key' => 'clinic_code', 'value' => (string) config('medicare.clinic_code', 'default'), 'group' => 'identity', 'label' => 'Clinic Code', 'type' => 'text'],
            ['key' => 'clinic_phone', 'value' => '+91 80 4123 8900', 'group' => 'identity', 'label' => 'Primary Clinic Phone', 'type' => 'text'],
            ['key' => 'clinic_email', 'value' => 'care@medicareclinic.com', 'group' => 'identity', 'label' => 'Clinic Email', 'type' => 'email'],
            ['key' => 'clinic_address', 'value' => '120 Healthcare Avenue, Indiranagar, Bengaluru, Karnataka 560038', 'group' => 'identity', 'label' => 'Clinic Address', 'type' => 'textarea'],
            ['key' => 'currency_code', 'value' => 'INR', 'group' => 'billing', 'label' => 'Currency Code', 'type' => 'text'],
            ['key' => 'currency_symbol', 'value' => '₹', 'group' => 'billing', 'label' => 'Currency Symbol', 'type' => 'text'],
            ['key' => 'invoice_prefix', 'value' => 'INV', 'group' => 'billing', 'label' => 'Invoice Number Prefix', 'type' => 'text'],
            ['key' => 'tax_rate', 'value' => '5', 'group' => 'billing', 'label' => 'Default Tax / GST Rate (%)', 'type' => 'number'],
            ['key' => 'default_slot_minutes', 'value' => '30', 'group' => 'clinical', 'label' => 'Default Appointment Slot (Minutes)', 'type' => 'number'],
            ['key' => 'backup_schedule', 'value' => 'daily_02:00', 'group' => 'operations', 'label' => 'Automated Backup Schedule', 'type' => 'text'],
        ];

        foreach ($clinicOperationalSettings as $cSetting) {
            ClinicSetting::query()->updateOrCreate(
                ['key' => $cSetting['key']],
                $cSetting
            );
        }

        $this->call(RolePermissionSeeder::class);

        // Sync master Patient EMR records + sample vitals & medical history
        $patientService = app(PatientRecordService::class);
        $patientRecordOne = $patientService->findOrCreateFromUser($patient);
        $patientService->findOrCreateFromUser($patientTwo);

        if ($patientRecordOne) {
            $patientRecordOne->update([
                'allergies' => 'Penicillin (mild skin rash)',
                'chronic_conditions' => 'Borderline Hypertension',
                'insurance_provider' => 'Star Health Insurance',
                'insurance_number' => 'SH-BLR-882910',
            ]);

            if (! VitalRecord::query()->where('patient_id', $patientRecordOne->id)->exists()) {
                VitalRecord::query()->create([
                    'patient_id' => $patientRecordOne->id,
                    'recorded_by' => $nurseUser->id,
                    'blood_pressure_systolic' => 126,
                    'blood_pressure_diastolic' => 82,
                    'temperature' => 98.4,
                    'pulse_rate' => 76,
                    'respiratory_rate' => 16,
                    'spo2' => 99,
                    'weight_kg' => 72.5,
                    'height_cm' => 175.0,
                    'blood_glucose' => 96.0,
                    'notes' => 'Baseline annual vitals.',
                    'recorded_at' => now()->subDays(5),
                ]);
            }

            if (! MedicalRecord::query()->where('patient_id', $patientRecordOne->id)->exists()) {
                MedicalRecord::query()->create([
                    'patient_id' => $patientRecordOne->id,
                    'doctor_id' => $firstDoctor?->id,
                    'created_by' => $doctorUser->id,
                    'record_type' => 'chronic_condition',
                    'title' => 'Borderline Essential Hypertension',
                    'summary' => 'Patient advised low-sodium diet, 30 min daily brisk walking, and home BP log.',
                    'diagnosis_code' => 'I10',
                    'treatment_plan' => 'Lifestyle modification + Amlodipine 5mg review on follow-up.',
                    'is_confidential' => false,
                    'recorded_at' => now()->subDays(5),
                ]);
            }

            if (! DoctorOrder::query()->where('patient_id', $patientRecordOne->id)->exists()) {
                DoctorOrder::query()->create([
                    'patient_id' => $patientRecordOne->id,
                    'doctor_id' => $firstDoctor?->id,
                    'ordered_by' => $doctorUser->id,
                    'assigned_to' => $nurseUser->id,
                    'order_type' => 'nursing',
                    'priority' => 'routine',
                    'status' => 'pending',
                    'title' => 'Recheck Resting Blood Pressure (2 Readings)',
                    'instructions' => 'Record seated BP twice 5 minutes apart and log in patient vitals chart.',
                ]);
            }
        }

        if (! PharmacyMedicine::query()->exists()) {
            $pharmacistUser = User::query()->where('email', 'pharmacist@medicareclinic.com')->first();
            $pharmacyMeds = [
                ['sku' => 'PHM-DOLO-650', 'name' => 'Dolo 650mg', 'generic_name' => 'Paracetamol', 'category' => 'Tablet', 'strength' => '650mg', 'manufacturer' => 'Micro Labs', 'unit_price' => 4.00, 'reorder_level' => 50, 'requires_prescription' => false, 'batch' => 'DL26A', 'qty' => 240, 'expiry_days' => 180],
                ['sku' => 'PHM-PAN-40', 'name' => 'Pantoprazole 40mg', 'generic_name' => 'Pantoprazole', 'category' => 'Tablet', 'strength' => '40mg', 'manufacturer' => 'Alkem', 'unit_price' => 10.00, 'reorder_level' => 40, 'requires_prescription' => true, 'batch' => 'PN26B', 'qty' => 120, 'expiry_days' => 240],
                ['sku' => 'PHM-AMLO-5', 'name' => 'Amlodipine 5mg', 'generic_name' => 'Amlodipine Besylate', 'category' => 'Tablet', 'strength' => '5mg', 'manufacturer' => 'Cipla', 'unit_price' => 6.00, 'reorder_level' => 30, 'requires_prescription' => true, 'batch' => 'AM26C', 'qty' => 25, 'expiry_days' => 20],
                ['sku' => 'PHM-PCM-INJ', 'name' => 'Paracetamol 1g Injection', 'generic_name' => 'Paracetamol IV/IM', 'category' => 'Injection', 'strength' => '1g/100mL', 'manufacturer' => 'Sun Pharma', 'unit_price' => 150.00, 'reorder_level' => 15, 'requires_prescription' => true, 'batch' => 'INJ26D', 'qty' => 40, 'expiry_days' => 300],
            ];

            foreach ($pharmacyMeds as $item) {
                $med = PharmacyMedicine::query()->create([
                    'sku' => $item['sku'],
                    'name' => $item['name'],
                    'generic_name' => $item['generic_name'],
                    'category' => $item['category'],
                    'strength' => $item['strength'],
                    'manufacturer' => $item['manufacturer'],
                    'unit_price' => $item['unit_price'],
                    'reorder_level' => $item['reorder_level'],
                    'requires_prescription' => $item['requires_prescription'],
                    'is_active' => true,
                ]);

                PharmacyBatch::query()->create([
                    'pharmacy_medicine_id' => $med->id,
                    'batch_number' => $item['batch'],
                    'supplier_name' => 'Medicare Central Distributors',
                    'expiry_date' => now()->addDays($item['expiry_days'])->toDateString(),
                    'quantity_received' => $item['qty'],
                    'quantity_available' => $item['qty'],
                    'cost_price' => round($item['unit_price'] * 0.65, 2),
                    'unit_price' => $item['unit_price'],
                    'received_by' => $pharmacistUser?->id,
                    'received_at' => now()->subDays(3),
                ]);
            }
        }

        if (! LabTest::query()->exists()) {
            $labTests = [
                ['code' => 'CBC', 'name' => 'Complete Blood Count (CBC)', 'category' => 'Hematology', 'sample_type' => 'EDTA Blood', 'normal_range' => 'Hb 12.0 - 17.0', 'unit' => 'g/dL', 'price' => 350.00, 'turnaround_hours' => 6],
                ['code' => 'FBS', 'name' => 'Fasting Blood Sugar (Glucose)', 'category' => 'Biochemistry', 'sample_type' => 'Fluoride Plasma', 'normal_range' => '70 - 99', 'unit' => 'mg/dL', 'price' => 150.00, 'turnaround_hours' => 4],
                ['code' => 'HBA1C', 'name' => 'Glycated Hemoglobin (HbA1c)', 'category' => 'Biochemistry', 'sample_type' => 'EDTA Blood', 'normal_range' => '4.0 - 5.6', 'unit' => '%', 'price' => 550.00, 'turnaround_hours' => 12],
                ['code' => 'LIPID', 'name' => 'Lipid Profile (Complete)', 'category' => 'Biochemistry', 'sample_type' => 'Serum', 'normal_range' => 'LDL < 100', 'unit' => 'mg/dL', 'price' => 650.00, 'turnaround_hours' => 12],
                ['code' => 'TSH', 'name' => 'Thyroid Stimulating Hormone (TSH)', 'category' => 'Endocrinology', 'sample_type' => 'Serum', 'normal_range' => '0.4 - 4.0', 'unit' => 'mIU/L', 'price' => 400.00, 'turnaround_hours' => 24],
            ];

            foreach ($labTests as $test) {
                LabTest::query()->create(array_merge($test, ['is_active' => true]));
            }
        }

        WebsiteSetting::clearCache();
        ClinicSetting::clearCache();
    }
}
