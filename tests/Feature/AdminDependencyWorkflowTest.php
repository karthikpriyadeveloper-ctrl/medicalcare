<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\ClinicRoom;
use App\Models\ClinicSetting;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\LabTest;
use App\Models\Nurse;
use App\Models\Patient;
use App\Models\PharmacyMedicine;
use App\Models\Role;
use App\Models\Specialization;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDependencyWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_database_has_baseline_settings_roles_and_helpful_prerequisite_guidance(): void
    {
        $admin = User::query()->where('email', 'admin@medicare.com')->firstOrFail();

        // Baseline settings and all 9 system roles exist automatically without running seeders
        $this->assertGreaterThanOrEqual(8, ClinicSetting::query()->count());
        $this->assertGreaterThanOrEqual(12, WebsiteSetting::query()->count());
        $this->assertSame(count(UserRole::cases()), Role::query()->count());

        $this->actingAs($admin)->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Clinic Display Name')
            ->assertSee('Public Website');

        $this->actingAs($admin)->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Doctor')
            ->assertSee('Nurse')
            ->assertSee('Receptionist');

        // Missing prerequisites show clear guidance and direct action links
        $this->actingAs($admin)->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('Create Category First')
            ->assertSee(route('admin.categories.index'));

        $this->actingAs($admin)->get(route('admin.departments.heads'))
            ->assertOk()
            ->assertSee('Create Department');

        $this->actingAs($admin)->get(route('admin.doctors.schedules'))
            ->assertOk()
            ->assertSee('Add Doctor');

        $this->actingAs($admin)->get(route('clinic.orders.index'))
            ->assertOk()
            ->assertSee('Register Patient');

        $this->actingAs($admin)->get(route('lab.dashboard'))
            ->assertOk()
            ->assertSee('Register Patient')
            ->assertSee('Add Lab Tests');

        $this->actingAs($admin)->get(route('billing.dashboard'))
            ->assertOk()
            ->assertSee('Register Patient');

        $this->actingAs($admin)->get(route('reception.dashboard'))
            ->assertOk()
            ->assertSee('Add Doctor');

        $this->actingAs($admin)->get(route('nurse.dashboard'))
            ->assertOk()
            ->assertSee('Add Doctor');
    }

    public function test_complete_dependency_order_department_doctor_head_assignment_and_schedules(): void
    {
        $admin = User::query()->where('email', 'admin@medicare.com')->firstOrFail();

        // 1. Create Department WITHOUT Head Doctor (no circular dependency)
        $this->actingAs($admin)->post(route('admin.departments.store'), [
            'code' => ' card ',
            'name' => 'Cardiology',
            'specialization' => 'Cardiology',
            'description' => 'Heart and vascular care',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $department = Department::query()->where('code', 'CARD')->firstOrFail();
        $this->assertNull($department->head_doctor_id);
        $this->assertTrue($department->is_active);

        // Duplicate normalized code is caught cleanly by validation (no 500)
        $this->actingAs($admin)->post(route('admin.departments.store'), [
            'code' => 'card',
            'name' => 'Duplicate Cardiology',
        ])->assertSessionHasErrors('code');

        // 2. Create Specialization linked to Department
        $this->actingAs($admin)->post(route('admin.specializations.store'), [
            'name' => 'Interventional Cardiology',
            'department_id' => $department->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $spec = Specialization::query()->where('name', 'Interventional Cardiology')->firstOrFail();
        $this->assertSame($department->id, $spec->department_id);

        // 3. Create Doctor assigned to existing Department + optional Doctor Portal login account
        $this->actingAs($admin)->post(route('admin.doctors.store'), [
            'name' => 'Dr. Priya Menon',
            'department_id' => $department->id,
            'qualification' => 'MBBS, MD, DM (Cardiology)',
            'specialization' => 'Interventional Cardiology',
            'experience_years' => 14,
            'consultation_fee' => 1200,
            'email' => 'priya.doctor@medicare.test',
            'phone' => '+91 98100 44444',
            'login_password' => 'DoctorPass@123',
            'available_days' => ['Monday', 'Wednesday', 'Friday'],
            'available_time' => '09:00 AM - 01:00 PM',
            'schedule_start' => '09:00',
            'schedule_end' => '13:00',
            'slot_duration_minutes' => 20,
            'is_active' => '1',
        ])->assertRedirect(route('admin.doctors.index'))->assertSessionHasNoErrors();

        $doctor = Doctor::query()->where('name', 'Dr. Priya Menon')->firstOrFail();
        $this->assertSame($department->id, $doctor->department_id);
        $this->assertNotNull($doctor->user_id);
        $this->assertSame(UserRole::Doctor, $doctor->user->role);

        // 4. Assign Head Doctor to Department after Doctor exists
        $this->actingAs($admin)->patch(route('admin.departments.assign-head', $department), [
            'head_doctor_id' => $doctor->id,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame($doctor->id, $department->fresh()->head_doctor_id);

        // 5. Deactivate and re-activate Department cleanly (checkbox uncheck works)
        $this->actingAs($admin)->put(route('admin.departments.update', $department), [
            'code' => 'CARD',
            'name' => 'Cardiology',
            'specialization' => 'Cardiology',
            'head_doctor_id' => $doctor->id,
            'is_active' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertFalse($department->fresh()->is_active);

        // 6. Update Doctor Schedule from dedicated Doctor Schedules screen
        $this->actingAs($admin)->put(route('admin.doctors.schedules.update', $doctor), [
            'available_days' => ['Monday', 'Tuesday', 'Thursday', 'Saturday'],
            'available_time' => '10:00 AM - 02:00 PM',
            'schedule_start' => '10:00',
            'schedule_end' => '14:00',
            'slot_duration_minutes' => 30,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(4, $doctor->schedules()->count());
        $this->assertSame('10:00 AM - 02:00 PM', $doctor->fresh()->available_time);
    }

    public function test_data_integrity_guards_and_bug_fixes_across_master_and_clinical_modules(): void
    {
        $admin = User::query()->where('email', 'admin@medicare.com')->firstOrFail();

        // Settings: explicit website edit is not overwritten by unchanged clinic setting
        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'clinic_settings' => ['clinic_name' => 'Medicare Clinic'],
            'settings' => ['clinic_name' => 'Medicare Public Storefront'],
        ])->assertRedirect();

        $this->assertSame('Medicare Public Storefront', WebsiteSetting::query()->where('key', 'clinic_name')->value('value'));

        // Supplier deactivation works
        $this->actingAs($admin)->post(route('admin.suppliers.store'), [
            'name' => 'Apex Pharma',
        ])->assertRedirect();

        $supplier = Supplier::query()->where('name', 'Apex Pharma')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.suppliers.update', $supplier), [
            'name' => 'Apex Pharma',
            'is_active' => '0',
        ])->assertRedirect();
        $this->assertFalse($supplier->fresh()->is_active);

        // Room & Bed duplicate composite unique validation (no 500)
        $this->actingAs($admin)->post(route('admin.rooms.store'), [
            'room_number' => 'r-201',
            'name' => 'Recovery Room',
            'room_type' => 'ward',
            'bed_capacity' => 1,
            'daily_charge' => 1000,
            'status' => 'available',
            'auto_create_beds' => '1',
        ])->assertRedirect();

        $room = ClinicRoom::query()->where('room_number', 'R-201')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.rooms.beds.store', $room), [
            'bed_number' => 'r-201-b1',
            'status' => 'available',
        ])->assertSessionHasErrors('bed_number');

        // Category + Store Product workflow
        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Diagnostics',
            'is_active' => '1',
        ])->assertRedirect();

        $category = Category::query()->where('name', 'Diagnostics')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Digital BP Monitor',
            'sku' => 'BP-001',
            'description' => 'Upper arm digital blood pressure monitor.',
            'price' => 2500,
            'stock_quantity' => 10,
            'status' => ProductStatus::Active->value,
        ])->assertRedirect(route('admin.products.index'));

        // Pharmacy: duplicate batch returns validation error & edit preserves timing/duration/rx
        $this->actingAs($admin)->post(route('pharmacy.medicines.store'), [
            'sku' => 'med-900',
            'name' => 'Azithromycin 500mg',
            'category' => 'Tablet',
            'default_dosage' => '1-0-0',
            'default_timing' => 'After Food',
            'default_duration' => '3 Days',
            'unit_price' => 25,
            'reorder_level' => 10,
            'requires_prescription' => '1',
            'initial_batch_number' => 'BATCH-1',
            'initial_quantity' => 50,
            'initial_expiry_date' => now()->addMonths(6)->toDateString(),
        ])->assertRedirect(route('pharmacy.inventory'));

        $medicine = PharmacyMedicine::query()->where('sku', 'MED-900')->firstOrFail();
        $this->actingAs($admin)->post(route('pharmacy.batches.store', $medicine), [
            'batch_number' => 'batch-1',
            'quantity_received' => 20,
            'expiry_date' => now()->addMonths(6)->toDateString(),
        ])->assertSessionHasErrors('batch_number');

        $this->actingAs($admin)->put(route('pharmacy.medicines.update', $medicine), [
            'sku' => 'MED-900',
            'name' => 'Azithromycin 500mg Strip',
            'category' => 'Tablet',
            'unit_price' => 28,
            'reorder_level' => 10,
        ])->assertRedirect();

        $medicine->refresh();
        $this->assertSame('After Food', $medicine->default_timing);
        $this->assertSame('3 Days', $medicine->default_duration);
        $this->assertTrue($medicine->requires_prescription);

        // Nurse: RBAC role synced, edit preserves department, delete deactivates user login
        $dept = Department::query()->create(['code' => 'OPD', 'name' => 'Outpatient', 'is_active' => true]);
        $this->actingAs($admin)->post(route('admin.nurses.store'), [
            'name' => 'Sister Anitha',
            'phone' => '+91 98100 77777',
            'email' => 'anitha.nurse@medicare.test',
            'department_id' => $dept->id,
            'qualification' => 'B.Sc Nursing',
            'shift' => '08:00 AM - 04:00 PM',
            'experience_years' => 5,
            'password' => 'NursePass@123',
        ])->assertRedirect();

        $nurse = Nurse::query()->where('email', 'anitha.nurse@medicare.test')->firstOrFail();
        $this->assertTrue($nurse->user->roles()->where('slug', UserRole::Nurse->value)->exists());

        $this->actingAs($admin)->put(route('admin.nurses.update', $nurse), [
            'name' => 'Sister Anitha K',
            'phone' => '+91 98100 77777',
            'email' => 'anitha.nurse@medicare.test',
            'qualification' => 'B.Sc Nursing',
            'shift' => '08:00 AM - 04:00 PM',
            'experience_years' => 6,
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame($dept->id, $nurse->fresh()->user->department_id);

        $nurseUserId = $nurse->user_id;
        $this->actingAs($admin)->delete(route('admin.nurses.destroy', $nurse))->assertRedirect();
        $this->assertFalse(User::query()->findOrFail($nurseUserId)->is_active);

        // Lab Test & Patient delete protection when clinical records exist
        $this->actingAs($admin)->post(route('clinic.patients.store'), [
            'name' => 'Ramesh Kumar',
            'phone' => '+91 98400 88888',
        ])->assertRedirect();
        $patient = Patient::query()->where('name', 'Ramesh Kumar')->firstOrFail();

        // Blank vitals rejected
        $this->actingAs($admin)->post(route('clinic.patients.vitals.store', $patient), [])
            ->assertSessionHas('error');
        $this->assertSame(0, $patient->vitalRecords()->count());

        // Deactivating patient is preserved on edit
        $this->actingAs($admin)->put(route('clinic.patients.update', $patient), [
            'name' => 'Ramesh Kumar',
            'phone' => '+91 98400 88888',
            'is_active' => '0',
        ])->assertRedirect();
        $this->assertFalse($patient->fresh()->is_active);

        // Lab test referenced by an order cannot be cascade-deleted
        $this->actingAs($admin)->post(route('lab.catalog.store'), [
            'code' => 'cbc',
            'name' => 'Complete Blood Count',
            'category' => 'Hematology',
            'sample_type' => 'Blood',
            'price' => 400,
            'turnaround_hours' => 6,
        ])->assertRedirect(route('lab.catalog'));
        $labTest = LabTest::query()->where('code', 'CBC')->firstOrFail();

        $this->actingAs($admin)->post(route('lab.orders.store'), [
            'patient_id' => $patient->id,
            'priority' => 'routine',
            'lab_test_ids' => [$labTest->id],
        ])->assertRedirect();

        $this->actingAs($admin)->delete(route('lab.catalog.destroy', $labTest))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('lab_tests', ['id' => $labTest->id]);

        // Patient with lab orders cannot be cascade-deleted
        $this->actingAs($admin)->delete(route('clinic.patients.destroy', $patient))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('patients', ['id' => $patient->id]);
    }
}
