<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\User;
use App\Notifications\ClinicAlertNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class LaboratoryService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  list<int>  $labTestIds
     * @param  array<string, mixed>  $data
     */
    public function createOrder(Patient $patient, array $labTestIds, array $data, User $actor): LabOrder
    {
        $tests = LabTest::query()->whereIn('id', $labTestIds)->where('is_active', true)->get();

        $order = DB::transaction(function () use ($patient, $tests, $data, $actor): LabOrder {
            $total = (float) $tests->sum('price');

            $order = LabOrder::query()->create([
                'patient_id' => $patient->id,
                'patient_visit_id' => $data['patient_visit_id'] ?? null,
                'doctor_id' => $data['doctor_id'] ?? $actor->doctorProfile?->id,
                'ordered_by' => $actor->id,
                'priority' => $data['priority'] ?? 'routine',
                'status' => 'ordered',
                'clinical_notes' => $data['clinical_notes'] ?? null,
                'total_amount' => round($total, 2),
            ]);

            foreach ($tests as $test) {
                LabOrderItem::query()->create([
                    'lab_order_id' => $order->id,
                    'lab_test_id' => $test->id,
                    'test_name' => $test->name,
                    'price' => $test->price,
                    'normal_range' => $test->normal_range,
                    'unit' => $test->unit,
                ]);
            }

            return $order;
        });

        $this->auditLogger->log(
            event: 'lab_order_created',
            auditable: $order,
            description: "Created lab order {$order->order_number} ({$tests->count()} tests) for {$patient->name}",
        );

        $labTechs = User::query()
            ->where('role', UserRole::LabTechnician->value)
            ->where('is_active', true)
            ->get();

        $notification = new ClinicAlertNotification(
            title: 'New Lab Order: '.$order->order_number,
            message: "{$patient->name} ({$patient->patient_code}) — {$tests->pluck('name')->implode(', ')}",
            category: 'lab',
            actionUrl: route('lab.orders.show', $order),
            severity: $order->priority === 'stat' ? 'danger' : 'info',
        );

        foreach ($labTechs as $tech) {
            $tech->notify($notification);
        }

        return $order->load(['patient', 'items.labTest', 'doctor', 'orderedBy']);
    }

    public function collectSample(LabOrder $order, User $actor): LabOrder
    {
        $order->update([
            'status' => 'sample_collected',
            'sample_collected_at' => now(),
            'processed_by' => $actor->id,
        ]);

        $this->auditLogger->log(
            event: 'lab_sample_collected',
            auditable: $order,
            description: "Collected specimen for lab order {$order->order_number}",
        );

        return $order->fresh();
    }

    /**
     * @param  array<int|string, array<string, mixed>>  $itemResults
     */
    public function saveResults(
        LabOrder $order,
        array $itemResults,
        ?UploadedFile $reportFile,
        bool $markCompleted,
        User $actor,
    ): LabOrder {
        DB::transaction(function () use ($order, $itemResults, $reportFile, $markCompleted, $actor): void {
            foreach ($order->items as $item) {
                $payload = $itemResults[$item->id] ?? null;
                if (! is_array($payload)) {
                    continue;
                }

                $item->update([
                    'result_value' => $payload['result_value'] ?? $item->result_value,
                    'is_abnormal' => ! empty($payload['is_abnormal']),
                    'technician_notes' => $payload['technician_notes'] ?? $item->technician_notes,
                    'completed_at' => $markCompleted ? now() : $item->completed_at,
                ]);
            }

            $updates = [
                'processed_by' => $actor->id,
                'sample_collected_at' => $order->sample_collected_at ?? now(),
                'status' => $markCompleted ? 'completed' : 'in_progress',
            ];

            if ($markCompleted) {
                $updates['completed_at'] = now();
            }

            if ($reportFile !== null) {
                $updates['report_path'] = $reportFile->store("private/lab-reports/{$order->patient_id}", 'local');
                $updates['report_original_name'] = $reportFile->getClientOriginalName();
            }

            $order->update($updates);
        });

        $this->auditLogger->log(
            event: $markCompleted ? 'lab_results_completed' : 'lab_results_updated',
            auditable: $order,
            description: ($markCompleted ? 'Published verified lab report ' : 'Updated lab results ').$order->order_number,
        );

        if ($markCompleted) {
            $order->loadMissing(['patient.user', 'orderedBy']);

            $alert = new ClinicAlertNotification(
                title: 'Lab Report Ready: '.$order->order_number,
                message: "Verified diagnostic results are available for {$order->patient?->name}.",
                category: 'lab',
                actionUrl: route('lab.orders.show', $order),
                severity: 'success',
            );

            if ($order->orderedBy && $order->orderedBy->id !== $actor->id) {
                $order->orderedBy->notify($alert);
            }

            if ($order->patient?->user && $order->patient->user->id !== $order->orderedBy?->id) {
                $order->patient->user->notify($alert);
            }
        }

        return $order->fresh(['items', 'patient', 'doctor', 'orderedBy', 'processedBy']);
    }
}
