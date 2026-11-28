<?php

namespace Tests\Feature;

use App\Models\DoctorOrder;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase5DoctorOrdersAndPrescriptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_can_issue_stat_order_and_nurse_can_execute_with_notifications(): void
    {
        $this->seed();

        $doctor = User::query()->where('email', 'doctor@medicareclinic.com')->firstOrFail();
        $nurse = User::query()->where('email', 'nurse@medicareclinic.com')->firstOrFail();
        $patient = Patient::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();

        $this->actingAs($doctor)->post(route('clinic.orders.store'), [
            'patient_id' => $patient->id,
            'assigned_to' => $nurse->id,
            'order_type' => 'injection',
            'priority' => 'stat',
            'title' => 'Diclofenac 75mg IM Injection',
            'instructions' => 'Administer deep IM in gluteal region and observe 15 mins.',
        ])->assertRedirect();

        $order = DoctorOrder::query()->where('title', 'Diclofenac 75mg IM Injection')->firstOrFail();
        $this->assertSame('pending', $order->status);
        $this->assertStringStartsWith('DORD-', $order->order_number);

        // Nurse receives database notification
        $this->assertGreaterThanOrEqual(1, $nurse->fresh()->unreadNotifications()->count());

        // Nurse views orders queue and starts order
        $this->actingAs($nurse)->get(route('clinic.orders.index'))
            ->assertOk()
            ->assertSee('Diclofenac 75mg IM Injection');

        $this->actingAs($nurse)->patch(route('clinic.orders.execute', $order), [
            'status' => 'in_progress',
            'execution_notes' => 'Preparing injection site.',
        ])->assertRedirect();

        $this->assertSame('in_progress', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->started_at);

        // Nurse completes order -> doctor notified
        $this->actingAs($nurse)->patch(route('clinic.orders.execute', $order), [
            'status' => 'completed',
            'execution_notes' => 'Administered safely, patient vitals stable after 15 mins.',
        ])->assertRedirect();

        $completed = $order->fresh();
        $this->assertSame('completed', $completed->status);
        $this->assertSame($nurse->id, $completed->completed_by);
        $this->assertNotNull($completed->completed_at);
        $this->assertGreaterThanOrEqual(1, $doctor->fresh()->unreadNotifications()->count());
    }

    public function test_doctor_order_permissions_and_cancellation_are_enforced(): void
    {
        $this->seed();

        $doctor = User::query()->where('email', 'doctor@medicareclinic.com')->firstOrFail();
        $nurse = User::query()->where('email', 'nurse@medicareclinic.com')->firstOrFail();
        $accountant = User::query()->where('email', 'accountant@medicareclinic.com')->firstOrFail();
        $patient = Patient::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();

        // Nurse and accountant cannot issue doctor orders
        $this->actingAs($nurse)->post(route('clinic.orders.store'), [
            'patient_id' => $patient->id,
            'order_type' => 'nursing',
            'priority' => 'routine',
            'title' => 'Unauthorized Nurse Order',
            'instructions' => 'Should be blocked.',
        ])->assertForbidden();

        $this->actingAs($accountant)->get(route('clinic.orders.index'))->assertForbidden();

        // Doctor creates then cancels a pending order
        $this->actingAs($doctor)->post(route('clinic.orders.store'), [
            'patient_id' => $patient->id,
            'order_type' => 'procedure',
            'priority' => 'urgent',
            'title' => 'ECG Lead Check',
            'instructions' => 'Perform 12-lead ECG.',
        ])->assertRedirect();

        $order = DoctorOrder::query()->where('title', 'ECG Lead Check')->firstOrFail();

        $this->actingAs($doctor)->patch(route('clinic.orders.cancel', $order), [
            'execution_notes' => 'Patient deferred test to next visit.',
        ])->assertRedirect();

        $this->assertSame('cancelled', $order->fresh()->status);

        // Patient chart displays orders section
        $this->actingAs($doctor)->get(route('clinic.patients.show', $patient))
            ->assertOk()
            ->assertSee('Doctor Orders');
    }
}
