<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Patient;
use App\Models\PharmacyBatch;
use App\Models\PharmacyMedicine;
use App\Models\PrescriptionDispensation;
use App\Models\User;
use App\Models\VisitPrescription;
use App\Notifications\ClinicAlertNotification;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PharmacyInventoryService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function addBatch(PharmacyMedicine $medicine, array $data, User $actor): PharmacyBatch
    {
        $qty = (int) $data['quantity_received'];

        $batch = PharmacyBatch::query()->create([
            'pharmacy_medicine_id' => $medicine->id,
            'supplier_id' => $data['supplier_id'] ?? $medicine->supplier_id,
            'batch_number' => trim((string) $data['batch_number']),
            'supplier_name' => $data['supplier_name'] ?? null,
            'expiry_date' => $data['expiry_date'],
            'quantity_received' => $qty,
            'quantity_available' => $qty,
            'cost_price' => (float) ($data['cost_price'] ?? 0),
            'unit_price' => (float) ($data['unit_price'] ?? $medicine->unit_price),
            'received_by' => $actor->id,
            'received_at' => now(),
        ]);

        $this->auditLogger->log(
            event: 'pharmacy_batch_received',
            auditable: $batch,
            description: "Received {$qty} units of {$medicine->name} (Batch {$batch->batch_number})",
        );

        return $batch;
    }

    /**
     * Dispense medicine using FEFO (First-Expired, First-Out) across non-expired batches.
     *
     * @return list<PrescriptionDispensation>
     */
    public function dispense(
        PharmacyMedicine $medicine,
        int $quantity,
        User $actor,
        ?VisitPrescription $visitPrescription = null,
        ?Patient $patient = null,
        ?string $notes = null,
    ): array {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Dispense quantity must be greater than zero.');
        }

        $dispensations = DB::transaction(function () use ($medicine, $quantity, $actor, $visitPrescription, $patient, $notes): array {
            $batches = PharmacyBatch::query()
                ->where('pharmacy_medicine_id', $medicine->id)
                ->where('quantity_available', '>', 0)
                ->whereDate('expiry_date', '>=', now()->toDateString())
                ->orderBy('expiry_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $available = (int) $batches->sum('quantity_available');
            if ($available < $quantity) {
                throw new InvalidArgumentException("Insufficient non-expired stock for {$medicine->name}. Available: {$available}, Requested: {$quantity}.");
            }

            $remaining = $quantity;
            $records = [];

            foreach ($batches as $batch) {
                if ($remaining <= 0) {
                    break;
                }

                $deduct = min($remaining, (int) $batch->quantity_available);
                $batch->decrement('quantity_available', $deduct);

                $unitPrice = (float) ($batch->unit_price > 0 ? $batch->unit_price : $medicine->unit_price);
                $records[] = PrescriptionDispensation::query()->create([
                    'visit_prescription_id' => $visitPrescription?->id,
                    'patient_visit_id' => $visitPrescription?->patient_visit_id,
                    'patient_id' => $patient?->id ?? $visitPrescription?->visit?->patient_id,
                    'pharmacy_medicine_id' => $medicine->id,
                    'pharmacy_batch_id' => $batch->id,
                    'dispensed_by' => $actor->id,
                    'quantity' => $deduct,
                    'unit_price' => $unitPrice,
                    'total_amount' => round($unitPrice * $deduct, 2),
                    'notes' => $notes,
                    'dispensed_at' => now(),
                ]);

                $remaining -= $deduct;
            }

            if ($visitPrescription) {
                $newDispensedQty = (int) $visitPrescription->dispensed_quantity + $quantity;
                $visitPrescription->update([
                    'dispensed_quantity' => $newDispensedQty,
                    'dispensed_at' => now(),
                    'dispensed_by' => $actor->id,
                    'is_given' => $newDispensedQty >= (int) $visitPrescription->quantity,
                ]);
            }

            return $records;
        });

        $this->auditLogger->log(
            event: 'prescription_dispensed',
            auditable: $visitPrescription ?? $medicine,
            description: "Dispensed {$quantity} units of {$medicine->name} by {$actor->name}",
        );

        $remainingStock = $medicine->fresh()->availableStock();
        if ($remainingStock <= $medicine->reorder_level) {
            $recipients = User::query()
                ->whereIn('role', [UserRole::Pharmacist->value, UserRole::Admin->value])
                ->where('is_active', true)
                ->get();

            $alert = new ClinicAlertNotification(
                title: 'Low Pharmacy Stock: '.$medicine->name,
                message: "Remaining non-expired stock is {$remainingStock} (reorder level: {$medicine->reorder_level}).",
                category: 'pharmacy',
                actionUrl: route('pharmacy.inventory'),
                severity: 'warning',
            );

            foreach ($recipients as $recipient) {
                $recipient->notify($alert);
            }
        }

        return $dispensations;
    }
}
