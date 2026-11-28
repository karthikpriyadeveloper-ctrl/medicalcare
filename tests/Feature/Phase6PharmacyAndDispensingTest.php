<?php

namespace Tests\Feature;

use App\Models\PharmacyBatch;
use App\Models\PharmacyMedicine;
use App\Models\User;
use App\Models\VisitPrescription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase6PharmacyAndDispensingTest extends TestCase
{
    use RefreshDatabase;

    public function test_pharmacist_login_and_fefo_dispensing_skips_expired_batches_and_triggers_low_stock_alert(): void
    {
        $this->seed();

        $pharmacist = User::query()->where('email', 'pharmacist@medicareclinic.com')->firstOrFail();

        $this->post(route('login.post'), [
            'login' => $pharmacist->email,
            'password' => 'Pharma@1234',
        ])->assertRedirect(route('pharmacy.dashboard'));

        $this->actingAs($pharmacist)->get(route('pharmacy.dashboard'))->assertOk();
        $this->actingAs($pharmacist)->get(route('pharmacy.inventory'))->assertOk();

        // Add a new medicine with an expired batch + two valid batches (earlier expiry first)
        $this->actingAs($pharmacist)->post(route('pharmacy.medicines.store'), [
            'sku' => 'PHM-AZI-500',
            'name' => 'Azithromycin 500mg',
            'generic_name' => 'Azithromycin',
            'category' => 'Tablet',
            'unit_price' => 22.50,
            'reorder_level' => 10,
            'requires_prescription' => '1',
        ])->assertRedirect(route('pharmacy.inventory'));

        $medicine = PharmacyMedicine::query()->where('sku', 'PHM-AZI-500')->firstOrFail();

        $expiredBatch = PharmacyBatch::query()->create([
            'pharmacy_medicine_id' => $medicine->id,
            'batch_number' => 'EXP-OLD-01',
            'expiry_date' => now()->subDays(5)->toDateString(),
            'quantity_received' => 50,
            'quantity_available' => 50,
            'unit_price' => 22.50,
            'received_by' => $pharmacist->id,
        ]);

        $this->actingAs($pharmacist)->post(route('pharmacy.batches.store', $medicine), [
            'batch_number' => 'FEFO-EARLY',
            'expiry_date' => now()->addDays(20)->toDateString(),
            'quantity_received' => 6,
            'unit_price' => 22.50,
        ])->assertRedirect();

        $this->actingAs($pharmacist)->post(route('pharmacy.batches.store', $medicine), [
            'batch_number' => 'FEFO-LATER',
            'expiry_date' => now()->addMonths(8)->toDateString(),
            'quantity_received' => 10,
            'unit_price' => 22.50,
        ])->assertRedirect();

        // Available stock ignores expired batch (6 + 10 = 16)
        $this->assertSame(16, $medicine->fresh()->availableStock());

        $visitRx = VisitPrescription::query()->firstOrFail();
        $visitRx->update(['quantity' => 10, 'dispensed_quantity' => 0, 'is_given' => false]);

        // Dispense 8 units: should drain FEFO-EARLY (6) + 2 from FEFO-LATER, leaving expired untouched
        $this->actingAs($pharmacist)->post(route('pharmacy.prescriptions.dispense', $visitRx), [
            'pharmacy_medicine_id' => $medicine->id,
            'quantity' => 8,
            'notes' => 'Counselled patient on 5-day course.',
        ])->assertRedirect();

        $this->assertSame(50, $expiredBatch->fresh()->quantity_available);
        $this->assertSame(0, PharmacyBatch::query()->where('batch_number', 'FEFO-EARLY')->firstOrFail()->quantity_available);
        $this->assertSame(8, PharmacyBatch::query()->where('batch_number', 'FEFO-LATER')->firstOrFail()->quantity_available);
        $this->assertSame(8, $visitRx->fresh()->dispensed_quantity);
        $this->assertSame(2, \App\Models\PrescriptionDispensation::query()->where('pharmacy_medicine_id', $medicine->id)->count());

        // Remaining stock is 8 <= reorder_level (10) -> low-stock notification triggered
        $this->assertGreaterThanOrEqual(1, $pharmacist->fresh()->unreadNotifications()->count());
    }

    public function test_unauthorized_roles_cannot_manage_pharmacy_or_dispense(): void
    {
        $this->seed();

        $receptionist = User::query()->where('email', 'receptionist@medicareclinic.com')->firstOrFail();
        $doctor = User::query()->where('email', 'doctor@medicareclinic.com')->firstOrFail();

        $this->actingAs($receptionist)->get(route('pharmacy.dashboard'))->assertForbidden();
        $this->actingAs($doctor)->post(route('pharmacy.medicines.store'), [
            'sku' => 'NOPE-1',
            'name' => 'Blocked Med',
            'category' => 'Tablet',
            'unit_price' => 10,
            'reorder_level' => 5,
        ])->assertForbidden();
    }
}
