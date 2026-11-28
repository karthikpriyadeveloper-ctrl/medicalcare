<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ClinicInvoice;
use App\Models\Doctor;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FullApplicationSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_and_role_routes_render_without_errors(): void
    {
        $this->seed();

        $doctor = Doctor::query()->firstOrFail();
        $service = Service::query()->firstOrFail();
        $product = Product::query()->firstOrFail();
        $patient = Patient::query()->firstOrFail();
        $visit = PatientVisit::query()->firstOrFail();

        // 1. Public routes
        foreach ([
            route('home'),
            route('about'),
            route('faq'),
            route('privacy'),
            route('terms'),
            route('contact.index'),
            route('doctors.index'),
            route('doctors.show', $doctor),
            route('services.index'),
            route('services.show', $service),
            route('appointments.create'),
            route('shop.index'),
            route('shop.show', $product),
            route('cart.index'),
            route('login'),
            route('register'),
            route('password.request'),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        // 2. Phone login works cleanly for Nurse (exact scenario from screenshot: 9810010002)
        $this->post(route('login.post'), [
            'login' => '9810010002',
            'password' => 'Nurse@1234',
        ])->assertRedirect(route('nurse.dashboard'));

        $this->post(route('logout'))->assertRedirect(route('home'));

        // 3. Admin routes (every single dashboard/CRUD page)
        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();
        foreach ([
            route('admin.dashboard'),
            route('admin.queue.index'),
            route('admin.visits.index'),
            route('admin.visits.show', $visit),
            route('admin.visits.print', $visit),
            route('admin.doctors.index'),
            route('admin.doctors.create'),
            route('admin.doctors.edit', $doctor),
            route('admin.nurses.index'),
            route('admin.departments.index'),
            route('admin.suppliers.index'),
            route('admin.rooms.index'),
            route('admin.expenses.index'),
            route('admin.services.index'),
            route('admin.services.create'),
            route('admin.products.index'),
            route('admin.products.create'),
            route('admin.categories.index'),
            route('admin.patients.index'),
            route('admin.appointments.index'),
            route('admin.orders.index'),
            route('admin.payments.index'),
            route('admin.testimonials.index'),
            route('admin.messages.index'),
            route('admin.users.index'),
            route('admin.users.create'),
            route('admin.roles.index'),
            route('admin.audit-logs.index'),
            route('admin.settings.index'),
            route('admin.profile'),
            route('clinic.patients.index'),
            route('clinic.patients.create'),
            route('clinic.patients.show', $patient),
            route('clinic.patients.edit', $patient),
            route('clinic.orders.index'),
            route('pharmacy.dashboard'),
            route('pharmacy.inventory'),
            route('lab.dashboard'),
            route('lab.catalog'),
            route('billing.dashboard'),
            route('reports.index'),
            route('notifications.index'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        // 4. Nurse, Doctor, Receptionist, Pharmacist, Lab Tech, Accountant, Patient dashboards
        $roleEndpoints = [
            'nurse@medicareclinic.com' => [route('nurse.dashboard'), route('nurse.appointments'), route('nurse.history'), route('nurse.staff'), route('clinic.orders.index'), route('clinic.patients.index')],
            'doctor@medicareclinic.com' => [route('doctor.dashboard'), route('doctor.consult', $visit), route('doctor.history'), route('doctor.appointments'), route('doctor.staff'), route('clinic.orders.index'), route('clinic.patients.show', $patient)],
            'receptionist@medicareclinic.com' => [route('reception.dashboard'), route('clinic.patients.index'), route('clinic.patients.create')],
            'pharmacist@medicareclinic.com' => [route('pharmacy.dashboard'), route('pharmacy.inventory')],
            'lab@medicareclinic.com' => [route('lab.dashboard'), route('lab.catalog')],
            'accountant@medicareclinic.com' => [route('billing.dashboard'), route('reports.index')],
            'patient@medicareclinic.com' => [route('patient.dashboard'), route('patient.history'), route('patient.staff'), route('patient.appointments'), route('patient.orders'), route('patient.profile'), route('patient.addresses.index')],
        ];

        foreach ($roleEndpoints as $email => $urls) {
            $user = User::query()->where('email', $email)->firstOrFail();
            foreach ($urls as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }

        // 5. Super Admin in central mode
        config()->set('medicare.mode', 'central');
        $superAdmin = User::query()->create([
            'name' => 'Super Admin Smoke',
            'email' => 'super.smoke@medicareclinic.com',
            'phone' => '+91 98100 00099',
            'password' => Hash::make('Super@1234'),
            'role' => UserRole::SuperAdmin,
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin)->get(route('central.clinics.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.dashboard'))->assertOk();
    }
}
