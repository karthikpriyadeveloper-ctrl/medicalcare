<?php

namespace Tests\Feature;

use App\Models\LabOrder;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase7LaboratoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_end_to_end_lab_order_sample_collection_private_report_and_phi_access_control(): void
    {
        Storage::fake('local');
        $this->seed();

        $doctor = User::query()->where('email', 'doctor@medicareclinic.com')->firstOrFail();
        $labTech = User::query()->where('email', 'lab@medicareclinic.com')->firstOrFail();
        $patientUser = User::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();
        $otherPatientUser = User::query()->where('email', 'priya@medicareclinic.com')->firstOrFail();
        $patient = Patient::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();

        // Lab tech login redirects to lab dashboard
        $this->post(route('login.post'), [
            'login' => $labTech->email,
            'password' => 'LabTech@1234',
        ])->assertRedirect(route('lab.dashboard'));

        $tests = LabTest::query()->take(2)->get();
        $this->assertCount(2, $tests);

        // Doctor creates lab order
        $this->actingAs($doctor)->post(route('lab.orders.store'), [
            'patient_id' => $patient->id,
            'priority' => 'urgent',
            'clinical_notes' => 'Morning fasting sample.',
            'lab_test_ids' => $tests->pluck('id')->all(),
        ])->assertRedirect();

        $order = LabOrder::query()->latest('id')->with('items')->firstOrFail();
        $this->assertStringStartsWith('LAB-', $order->order_number);
        $this->assertSame('ordered', $order->status);
        $this->assertGreaterThanOrEqual(1, $labTech->fresh()->unreadNotifications()->count());

        // Lab tech collects specimen
        $this->actingAs($labTech)->patch(route('lab.orders.collect', $order))->assertRedirect();
        $this->assertSame('sample_collected', $order->fresh()->status);

        // Lab tech enters results & uploads private PDF report
        $itemsPayload = [];
        foreach ($order->items as $idx => $item) {
            $itemsPayload[$item->id] = [
                'result_value' => $idx === 0 ? '14.2' : '118',
                'is_abnormal' => $idx === 1 ? '1' : '0',
                'technician_notes' => 'Verified on analyzer.',
            ];
        }

        $this->actingAs($labTech)->put(route('lab.orders.results', $order), [
            'items' => $itemsPayload,
            'mark_completed' => '1',
            'report_file' => UploadedFile::fake()->create('cbc-report.pdf', 150, 'application/pdf'),
        ])->assertRedirect(route('lab.orders.show', $order));

        $completed = $order->fresh(['items']);
        $this->assertSame('completed', $completed->status);
        $this->assertNotNull($completed->report_path);
        Storage::disk('local')->assertExists($completed->report_path);

        // Ordering doctor & patient owner notified
        $this->assertGreaterThanOrEqual(1, $doctor->fresh()->unreadNotifications()->count());
        $this->assertGreaterThanOrEqual(1, $patientUser->fresh()->unreadNotifications()->count());

        // Authorized downloads succeed and log phi_viewed; unrelated patient is forbidden
        $this->actingAs($doctor)->get(route('lab.orders.report', $completed))->assertOk();
        $this->actingAs($patientUser)->get(route('lab.orders.report', $completed))->assertOk();
        $this->actingAs($otherPatientUser)->get(route('lab.orders.report', $completed))->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'phi_viewed',
            'auditable_id' => $completed->id,
        ]);
    }
}
