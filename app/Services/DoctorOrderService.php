<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\DoctorOrder;
use App\Models\Patient;
use App\Models\User;
use App\Notifications\ClinicAlertNotification;

class DoctorOrderService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createOrder(Patient $patient, array $data, User $actor): DoctorOrder
    {
        $doctorProfile = $actor->doctorProfile;

        $order = DoctorOrder::query()->create([
            'patient_id' => $patient->id,
            'patient_visit_id' => $data['patient_visit_id'] ?? null,
            'doctor_id' => $data['doctor_id'] ?? $doctorProfile?->id,
            'ordered_by' => $actor->id,
            'assigned_to' => $data['assigned_to'] ?? null,
            'order_type' => $data['order_type'] ?? 'nursing',
            'priority' => $data['priority'] ?? 'routine',
            'status' => 'pending',
            'title' => $data['title'],
            'instructions' => $data['instructions'],
            'due_at' => $data['due_at'] ?? null,
        ]);

        $this->auditLogger->log(
            event: 'doctor_order_created',
            auditable: $order,
            description: "Created {$order->priority} {$order->order_type} order {$order->order_number} for {$patient->name}",
        );

        $recipients = collect();
        if ($order->assigned_to) {
            $assignedUser = User::query()->where('is_active', true)->find($order->assigned_to);
            if ($assignedUser) {
                $recipients->push($assignedUser);
            }
        } else {
            $targetRole = $order->order_type === 'lab' ? UserRole::LabTechnician : UserRole::Nurse;
            $recipients = User::query()
                ->where('role', $targetRole->value)
                ->where('is_active', true)
                ->get();
        }

        $severity = $order->priority === 'stat' ? 'danger' : ($order->priority === 'urgent' ? 'warning' : 'info');
        $notification = new ClinicAlertNotification(
            title: 'New Doctor Order: '.$order->title,
            message: "{$patient->name} ({$patient->patient_code}) — {$order->instructions}",
            category: 'doctor_order',
            actionUrl: route('clinic.orders.index'),
            severity: $severity,
        );

        foreach ($recipients as $recipient) {
            $recipient->notify($notification);
        }

        return $order->load(['patient', 'doctor', 'orderedBy', 'assignedTo']);
    }

    public function updateStatus(DoctorOrder $order, string $status, ?string $executionNotes, User $actor): DoctorOrder
    {
        $updates = [
            'status' => $status,
            'execution_notes' => $executionNotes !== null && $executionNotes !== '' ? $executionNotes : $order->execution_notes,
        ];

        if ($status === 'in_progress' && $order->started_at === null) {
            $updates['started_at'] = now();
            if ($order->assigned_to === null) {
                $updates['assigned_to'] = $actor->id;
            }
        }

        if ($status === 'completed') {
            $updates['started_at'] = $order->started_at ?? now();
            $updates['completed_at'] = now();
            $updates['completed_by'] = $actor->id;
        }

        $order->update($updates);

        $this->auditLogger->log(
            event: 'doctor_order_'.$status,
            auditable: $order,
            description: "Doctor order {$order->order_number} marked {$status} by {$actor->name}",
        );

        if ($status === 'completed' && $order->orderedBy && $order->orderedBy->id !== $actor->id) {
            $order->orderedBy->notify(new ClinicAlertNotification(
                title: 'Doctor Order Completed: '.$order->title,
                message: "{$actor->name} completed order {$order->order_number} for {$order->patient?->name}.",
                category: 'doctor_order',
                actionUrl: route('clinic.orders.index'),
                severity: 'success',
            ));
        }

        return $order->fresh(['patient', 'doctor', 'orderedBy', 'assignedTo', 'completedBy']);
    }
}
