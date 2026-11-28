<?php

namespace App\Services;

use App\Models\ClinicInvoice;
use App\Models\ClinicInvoiceItem;
use App\Models\ClinicInvoicePayment;
use App\Models\ClinicSetting;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BillingService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  list<array{item_type?: string, description: string, quantity: int|float, unit_price: int|float}>  $items
     * @param  array<string, mixed>  $meta
     */
    public function createInvoice(Patient $patient, array $items, array $meta, User $actor): ClinicInvoice
    {
        if ($items === []) {
            throw new InvalidArgumentException('An invoice must contain at least one line item.');
        }

        $invoice = DB::transaction(function () use ($patient, $items, $meta, $actor): ClinicInvoice {
            $subtotal = 0.0;
            $prepared = [];

            foreach ($items as $item) {
                $qty = max(1, (int) $item['quantity']);
                $unit = round(max(0.0, (float) $item['unit_price']), 2);
                $lineTotal = round($qty * $unit, 2);
                $subtotal += $lineTotal;

                $prepared[] = [
                    'item_type' => (string) ($item['item_type'] ?? 'consultation'),
                    'description' => trim((string) $item['description']),
                    'quantity' => $qty,
                    'unit_price' => $unit,
                    'line_total' => $lineTotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $discount = round(min($subtotal, max(0.0, (float) ($meta['discount_amount'] ?? 0))), 2);
            $taxRate = isset($meta['tax_rate'])
                ? round(max(0.0, (float) $meta['tax_rate']), 2)
                : round((float) ClinicSetting::getValue('tax_rate', 5), 2);

            $taxable = max(0.0, $subtotal - $discount);
            $taxAmount = round($taxable * ($taxRate / 100), 2);
            $totalAmount = round($taxable + $taxAmount, 2);

            $invoice = ClinicInvoice::query()->create([
                'patient_id' => $patient->id,
                'patient_visit_id' => $meta['patient_visit_id'] ?? null,
                'lab_order_id' => $meta['lab_order_id'] ?? null,
                'created_by' => $actor->id,
                'issue_date' => $meta['issue_date'] ?? now()->toDateString(),
                'due_date' => $meta['due_date'] ?? now()->addDays(7)->toDateString(),
                'status' => $totalAmount <= 0 ? 'paid' : 'unpaid',
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'refunded_amount' => 0,
                'balance_due' => $totalAmount,
                'notes' => $meta['notes'] ?? null,
                'paid_at' => $totalAmount <= 0 ? now() : null,
            ]);

            foreach ($prepared as $line) {
                ClinicInvoiceItem::query()->create(array_merge($line, [
                    'clinic_invoice_id' => $invoice->id,
                ]));
            }

            return $invoice;
        });

        $this->auditLogger->log(
            event: 'invoice_created',
            auditable: $invoice,
            description: "Issued invoice {$invoice->invoice_number} (INR {$invoice->total_amount}) for {$patient->name}",
        );

        return $invoice->load(['items', 'patient']);
    }

    public function recordPayment(
        ClinicInvoice $invoice,
        float $amount,
        string $method,
        ?string $reference,
        ?string $notes,
        User $actor,
    ): ClinicInvoicePayment {
        if ($invoice->status === 'void') {
            throw new InvalidArgumentException('Cannot record a payment against a voided invoice.');
        }

        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        if ($amount > (float) $invoice->balance_due + 0.001) {
            throw new InvalidArgumentException("Payment exceeds outstanding balance due ({$invoice->balance_due}).");
        }

        $payment = DB::transaction(function () use ($invoice, $amount, $method, $reference, $notes, $actor): ClinicInvoicePayment {
            $payment = ClinicInvoicePayment::query()->create([
                'clinic_invoice_id' => $invoice->id,
                'recorded_by' => $actor->id,
                'type' => 'payment',
                'payment_method' => $method,
                'reference_number' => $reference,
                'amount' => $amount,
                'notes' => $notes,
                'paid_at' => now(),
            ]);

            $this->recalculateInvoiceBalance($invoice);

            return $payment;
        });

        $this->auditLogger->log(
            event: 'invoice_payment_recorded',
            auditable: $payment,
            description: "Recorded {$method} payment of INR {$amount} on invoice {$invoice->invoice_number}",
        );

        return $payment;
    }

    public function recordRefund(
        ClinicInvoice $invoice,
        float $amount,
        string $method,
        ?string $reference,
        ?string $notes,
        User $actor,
    ): ClinicInvoicePayment {
        $amount = round($amount, 2);
        $netPaid = $invoice->netCollected();

        if ($amount <= 0 || $amount > $netPaid + 0.001) {
            throw new InvalidArgumentException("Refund amount must be between 0.01 and net collected amount ({$netPaid}).");
        }

        $refund = DB::transaction(function () use ($invoice, $amount, $method, $reference, $notes, $actor): ClinicInvoicePayment {
            $refund = ClinicInvoicePayment::query()->create([
                'clinic_invoice_id' => $invoice->id,
                'recorded_by' => $actor->id,
                'type' => 'refund',
                'payment_method' => $method,
                'reference_number' => $reference,
                'amount' => $amount,
                'notes' => $notes,
                'paid_at' => now(),
            ]);

            $this->recalculateInvoiceBalance($invoice);

            return $refund;
        });

        $this->auditLogger->log(
            event: 'invoice_refund_issued',
            auditable: $refund,
            description: "Issued {$method} refund of INR {$amount} on invoice {$invoice->invoice_number}",
        );

        return $refund;
    }

    public function voidInvoice(ClinicInvoice $invoice, ?string $reason, User $actor): ClinicInvoice
    {
        if ($invoice->netCollected() > 0) {
            throw new InvalidArgumentException('Refund all collected payments before voiding an invoice.');
        }

        $invoice->update([
            'status' => 'void',
            'balance_due' => 0,
            'notes' => trim(($invoice->notes ? $invoice->notes."\n" : '').'Voided: '.($reason ?: 'Voided by staff')),
        ]);

        $this->auditLogger->log(
            event: 'invoice_voided',
            auditable: $invoice,
            description: "Voided invoice {$invoice->invoice_number} by {$actor->name}",
        );

        return $invoice->fresh();
    }

    private function recalculateInvoiceBalance(ClinicInvoice $invoice): void
    {
        $paidTotal = round((float) $invoice->payments()->where('type', 'payment')->sum('amount'), 2);
        $refundedTotal = round((float) $invoice->payments()->where('type', 'refund')->sum('amount'), 2);
        $netCollected = round(max(0.0, $paidTotal - $refundedTotal), 2);
        $total = (float) $invoice->total_amount;
        $balanceDue = round(max(0.0, $total - $netCollected), 2);

        $status = 'unpaid';
        if ($refundedTotal > 0 && $netCollected <= 0.001) {
            $status = 'refunded';
        } elseif ($balanceDue <= 0.001 && $total > 0) {
            $status = 'paid';
        } elseif ($netCollected > 0) {
            $status = 'partial';
        }

        $invoice->update([
            'paid_amount' => $paidTotal,
            'refunded_amount' => $refundedTotal,
            'balance_due' => $balanceDue,
            'status' => $status,
            'paid_at' => $status === 'paid' ? ($invoice->paid_at ?? now()) : null,
        ]);
    }
}
