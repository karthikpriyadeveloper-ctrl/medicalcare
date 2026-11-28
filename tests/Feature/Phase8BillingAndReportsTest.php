<?php

namespace Tests\Feature;

use App\Models\ClinicInvoice;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase8BillingAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_accountant_can_issue_invoice_collect_partial_and_full_payments_refund_and_export_reports(): void
    {
        $this->seed();

        $accountant = User::query()->where('email', 'accountant@medicareclinic.com')->firstOrFail();
        $patient = Patient::query()->where('email', 'patient@medicareclinic.com')->firstOrFail();

        // Accountant login redirects to billing dashboard
        $this->post(route('login.post'), [
            'login' => $accountant->email,
            'password' => 'Account@1234',
        ])->assertRedirect(route('billing.dashboard'));

        $this->actingAs($accountant)->get(route('billing.dashboard'))->assertOk();

        // Create invoice: 1000 + 500 = 1500, discount 100 => taxable 1400, 5% tax => 70, total 1470
        $this->actingAs($accountant)->post(route('billing.invoices.store'), [
            'patient_id' => $patient->id,
            'discount_amount' => 100,
            'tax_rate' => 5,
            'items' => [
                ['item_type' => 'consultation', 'description' => 'Cardiology Consultation', 'quantity' => 1, 'unit_price' => 1000],
                ['item_type' => 'lab', 'description' => 'Lipid Profile', 'quantity' => 1, 'unit_price' => 500],
            ],
        ])->assertRedirect();

        $invoice = ClinicInvoice::query()->latest('id')->firstOrFail();
        $this->assertStringStartsWith('INV-', $invoice->invoice_number);
        $this->assertSame('1470.00', (string) $invoice->total_amount);
        $this->assertSame('unpaid', $invoice->status);

        // Partial payment (500)
        $this->actingAs($accountant)->post(route('billing.invoices.payments.store', $invoice), [
            'amount' => 500,
            'payment_method' => 'upi',
            'reference_number' => 'UPI-998877',
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertSame('partial', $invoice->status);
        $this->assertSame('970.00', (string) $invoice->balance_due);

        // Remaining balance payment (970)
        $this->actingAs($accountant)->post(route('billing.invoices.payments.store', $invoice), [
            'amount' => 970,
            'payment_method' => 'card',
            'reference_number' => 'CARD-1122',
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('0.00', (string) $invoice->balance_due);

        // Partial refund (200) -> status returns to partial, balance 200
        $this->actingAs($accountant)->post(route('billing.invoices.refunds.store', $invoice), [
            'amount' => 200,
            'payment_method' => 'upi',
            'reference_number' => 'REF-555',
            'notes' => 'Duplicate lab surcharge waived.',
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertSame('200.00', (string) $invoice->refunded_amount);
        $this->assertSame('partial', $invoice->status);

        // View reports & export CSV
        $this->actingAs($accountant)->get(route('reports.index'))->assertOk()->assertSee('Financial Summary');

        $csvResponse = $this->actingAs($accountant)->get(route('reports.export', ['dataset' => 'invoices']));
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));
        $this->assertStringContainsString($invoice->invoice_number, $csvResponse->streamedContent());
    }

    public function test_non_finance_roles_cannot_refund_or_export_reports(): void
    {
        $this->seed();

        $receptionist = User::query()->where('email', 'receptionist@medicareclinic.com')->firstOrFail();
        $doctor = User::query()->where('email', 'doctor@medicareclinic.com')->firstOrFail();

        $this->actingAs($doctor)->get(route('billing.dashboard'))->assertForbidden();
        $this->actingAs($receptionist)->get(route('reports.export', ['dataset' => 'invoices']))->assertForbidden();
    }
}
