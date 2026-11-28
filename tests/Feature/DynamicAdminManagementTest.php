<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ClinicBed;
use App\Models\ClinicExpense;
use App\Models\ClinicRoom;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\LabTest;
use App\Models\Nurse;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\PharmacyMedicine;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\ClinicCleanSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicAdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_clean_setup_starts_with_zero_hardcoded_clinic_data_and_admin_can_crud_everything_dynamically(): void
    {
        $this->seed(ClinicCleanSetupSeeder::class);

        // Starts completely empty of doctors, nurses, medicines, patients, departments, rooms, suppliers
        $this->assertSame(0, Doctor::query()->count());
        $this->assertSame(0, Nurse::query()->count());
        $this->assertSame(0, PharmacyMedicine::query()->count());
        $this->assertSame(0, Patient::query()->count());
        $this->assertSame(0, Department::query()->count());

        $admin = User::query()->where('email', 'admin@medicareclinic.com')->firstOrFail();

        // 1. Department Add / Edit / Delete
        $this->actingAs($admin)->post(route('admin.departments.store'), [
            'code' => 'GEN',
            'name' => 'General Medicine',
            'specialization' => 'Family Medicine',
        ])->assertRedirect();

        $dept = Department::query()->where('code', 'GEN')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.departments.update', $dept), [
            'code' => 'GEN',
            'name' => 'General & Family Medicine',
            'specialization' => 'Internal Medicine',
            'is_active' => '1',
        ])->assertRedirect();
        $this->assertSame('General & Family Medicine', $dept->fresh()->name);

        // 2. Staff with salary, qualification, experience, shift
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Karthik Lab Tech',
            'email' => 'karthik.lab@clinic.test',
            'phone' => '+91 90000 11111',
            'role' => UserRole::LabTechnician->value,
            'department_id' => $dept->id,
            'qualification' => 'DMLT',
            'experience_years' => 5,
            'salary' => 28500,
            'shift' => '08:00 AM - 04:00 PM',
            'password' => 'StrongPass@123',
            'password_confirmation' => 'StrongPass@123',
        ])->assertRedirect(route('admin.users.index'));

        $staff = User::query()->where('email', 'karthik.lab@clinic.test')->firstOrFail();
        $this->assertSame('28500.00', (string) $staff->salary);
        $this->assertSame('DMLT', $staff->qualification);

        // 3. Doctor & Nurse with department and salary
        $this->actingAs($admin)->post(route('admin.doctors.store'), [
            'name' => 'Dr. Selvam K',
            'department_id' => $dept->id,
            'qualification' => 'MBBS, MD',
            'specialization' => 'Internal Medicine',
            'experience_years' => 11,
            'consultation_fee' => 450,
            'salary' => 120000,
            'available_days' => ['Monday', 'Wednesday', 'Friday'],
            'available_time' => '09:00 AM - 01:00 PM',
            'schedule_start' => '09:00',
            'schedule_end' => '13:00',
            'slot_duration_minutes' => 20,
            'is_active' => '1',
        ])->assertRedirect(route('admin.doctors.index'));

        $doctor = Doctor::query()->where('name', 'Dr. Selvam K')->firstOrFail();
        $this->assertSame('120000.00', (string) $doctor->salary);

        $this->actingAs($admin)->post(route('admin.nurses.store'), [
            'name' => 'Sister Revathi',
            'phone' => '+91 90000 22222',
            'email' => 'revathi.nurse@clinic.test',
            'department_id' => $dept->id,
            'qualification' => 'B.Sc Nursing',
            'shift' => '09:00 AM - 05:00 PM',
            'experience_years' => 6,
            'salary' => 24000,
            'password' => 'NursePass@123',
        ])->assertRedirect();

        $nurse = Nurse::query()->where('email', 'revathi.nurse@clinic.test')->firstOrFail();
        $this->assertSame('24000.00', (string) $nurse->salary);

        // 4. Supplier Add / Edit
        $this->actingAs($admin)->post(route('admin.suppliers.store'), [
            'name' => 'Apollo Med Distributors',
            'contact_person' => 'Senthil',
            'phone' => '+91 98400 12345',
            'gst_number' => '33AAAAA0000A1Z5',
        ])->assertRedirect();

        $supplier = Supplier::query()->where('name', 'Apollo Med Distributors')->firstOrFail();

        // 5. Medicine Add / Edit / Dynamic Quick-Pick in Visit Consultation / Delete
        $this->actingAs($admin)->post(route('pharmacy.medicines.store'), [
            'sku' => 'TAB-CUSTOM-01',
            'name' => 'Custom Fever Tablet 500mg',
            'brand' => 'MediBrand',
            'generic_name' => 'Acetaminophen',
            'category' => 'Tablet',
            'strength' => '500mg',
            'default_dosage' => '1-0-1',
            'default_timing' => 'After Food',
            'default_duration' => '3 Days',
            'manufacturer' => 'MedCorp',
            'supplier_id' => $supplier->id,
            'purchase_price' => 3.50,
            'unit_price' => 6.00,
            'reorder_level' => 15,
            'initial_batch_number' => 'B2026',
            'initial_quantity' => 100,
            'initial_expiry_date' => now()->addMonths(12)->toDateString(),
        ])->assertRedirect(route('pharmacy.inventory'));

        $med = PharmacyMedicine::query()->where('sku', 'TAB-CUSTOM-01')->firstOrFail();

        $this->actingAs($admin)->put(route('pharmacy.medicines.update', $med), [
            'sku' => 'TAB-CUSTOM-01',
            'name' => 'Custom Fever Tablet Updated',
            'brand' => 'MediBrand Plus',
            'generic_name' => 'Acetaminophen',
            'category' => 'Tablet',
            'strength' => '650mg',
            'supplier_id' => $supplier->id,
            'purchase_price' => 4.00,
            'unit_price' => 7.50,
            'reorder_level' => 20,
            'is_active' => '1',
        ])->assertRedirect();

        $this->assertSame('Custom Fever Tablet Updated', $med->fresh()->name);

        // Verify visit prescription view loads medicines dynamically from DB (not hardcoded Dolo 650mg)
        $visit = PatientVisit::query()->create([
            'visit_number' => 'VIS-DYN-001',
            'token_number' => 1,
            'visit_date' => now()->toDateString(),
            'doctor_id' => $doctor->id,
            'patient_name' => 'Dynamic Test Patient',
            'patient_phone' => '9876543210',
            'visit_type' => 'walk_in',
        ]);

        $this->actingAs($admin)->get(route('admin.visits.show', $visit))
            ->assertOk()
            ->assertSee('Custom Fever Tablet Updated')
            ->assertDontSee('Dolo 650mg (Paracetamol)');

        // 6. Patient Add + Rooms & Beds Allocation + Patient Delete
        $this->actingAs($admin)->post(route('clinic.patients.store'), [
            'name' => 'Muthu Kumar',
            'phone' => '+91 98401 55555',
            'gender' => 'Male',
            'allergies' => 'Dust allergy',
        ])->assertRedirect();

        $patient = Patient::query()->where('name', 'Muthu Kumar')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.rooms.store'), [
            'room_number' => 'W-101',
            'name' => 'Observation Ward A',
            'room_type' => 'ward',
            'department_id' => $dept->id,
            'floor' => '1st Floor',
            'bed_capacity' => 2,
            'daily_charge' => 1500,
            'status' => 'available',
            'auto_create_beds' => '1',
        ])->assertRedirect();

        $room = ClinicRoom::query()->where('room_number', 'W-101')->firstOrFail();
        $this->assertSame(2, $room->beds()->count());

        $bed = ClinicBed::query()->where('clinic_room_id', $room->id)->firstOrFail();
        $this->actingAs($admin)->put(route('admin.beds.update', $bed), [
            'status' => 'occupied',
            'patient_id' => $patient->id,
        ])->assertRedirect();

        $this->assertSame('occupied', $bed->fresh()->status);
        $this->assertSame($patient->id, $bed->fresh()->patient_id);

        // 7. Lab Test Add / Edit / Delete
        $this->actingAs($admin)->post(route('lab.catalog.store'), [
            'code' => 'VITD',
            'name' => 'Vitamin D Total',
            'category' => 'Biochemistry',
            'sample_type' => 'Serum',
            'normal_range' => '30 - 100',
            'unit' => 'ng/mL',
            'price' => 950,
            'turnaround_hours' => 24,
        ])->assertRedirect(route('lab.catalog'));

        $labTest = LabTest::query()->where('code', 'VITD')->firstOrFail();
        $this->actingAs($admin)->put(route('lab.catalog.update', $labTest), [
            'code' => 'VITD',
            'name' => 'Vitamin D (25-OH)',
            'category' => 'Biochemistry',
            'sample_type' => 'Serum',
            'price' => 1100,
            'turnaround_hours' => 18,
            'is_active' => '1',
        ])->assertRedirect(route('lab.catalog'));
        $this->assertSame('1100.00', (string) $labTest->fresh()->price);

        $this->actingAs($admin)->delete(route('lab.catalog.destroy', $labTest))->assertRedirect();
        $this->assertDatabaseMissing('lab_tests', ['id' => $labTest->id]);

        // 8. Expenses Add / Edit / Delete + Report integration
        $this->actingAs($admin)->post(route('admin.expenses.store'), [
            'category' => 'medicines',
            'title' => 'Monthly Medicine Restock',
            'supplier_id' => $supplier->id,
            'amount' => 18500,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'bank_transfer',
        ])->assertRedirect();

        $expense = ClinicExpense::query()->firstOrFail();
        $this->assertStringStartsWith('EXP-', $expense->expense_number);

        $this->actingAs($admin)->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Operating Expenses')
            ->assertSee('18,500.00');

        // Delete operations work cleanly
        $this->actingAs($admin)->delete(route('pharmacy.medicines.destroy', $med))->assertRedirect();
        $this->actingAs($admin)->delete(route('admin.expenses.destroy', $expense))->assertRedirect();
        $this->actingAs($admin)->delete(route('admin.rooms.destroy', $room))->assertRedirect();
        $this->actingAs($admin)->delete(route('admin.suppliers.destroy', $supplier))->assertRedirect();
        $this->actingAs($admin)->delete(route('clinic.patients.destroy', $patient))->assertRedirect();
        $this->actingAs($admin)->delete(route('admin.departments.destroy', $dept))->assertRedirect();

        $this->assertDatabaseMissing('pharmacy_medicines', ['id' => $med->id]);
        $this->assertDatabaseMissing('clinic_expenses', ['id' => $expense->id]);
        $this->assertDatabaseMissing('clinic_rooms', ['id' => $room->id]);
        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
        $this->assertDatabaseMissing('patients', ['id' => $patient->id]);
        $this->assertDatabaseMissing('departments', ['id' => $dept->id]);
    }
}
