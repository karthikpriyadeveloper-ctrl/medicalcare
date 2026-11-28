<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\ClinicExpense;
use App\Models\ClinicInvoice;
use App\Models\DoctorOrder;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\PharmacyBatch;
use App\Models\PharmacyMedicine;
use App\Models\PrescriptionDispensation;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $from = $request->string('from')->toString() ?: now()->startOfMonth()->toDateString();
        $to = $request->string('to')->toString() ?: now()->toDateString();

        $invoiceQuery = ClinicInvoice::query()->whereDate('issue_date', '>=', $from)->whereDate('issue_date', '<=', $to);
        $visitQuery = PatientVisit::query()->whereDate('visit_date', '>=', $from)->whereDate('visit_date', '<=', $to);
        $labQuery = LabOrder::query()->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to);
        $dispenseQuery = PrescriptionDispensation::query()->whereDate('dispensed_at', '>=', $from)->whereDate('dispensed_at', '<=', $to);

        $expenseTotal = (float) ClinicExpense::query()->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)->sum('amount');
        $collectedTotal = (float) (clone $invoiceQuery)->sum('paid_amount');
        $refundedTotal = (float) (clone $invoiceQuery)->sum('refunded_amount');
        $visitRevenue = (float) (clone $visitQuery)->where('payment_status', 'paid')->sum('total_bill');

        $financial = [
            'invoice_count' => (clone $invoiceQuery)->where('status', '!=', 'void')->count(),
            'gross_billed' => (float) (clone $invoiceQuery)->where('status', '!=', 'void')->sum('total_amount'),
            'collected' => $collectedTotal,
            'refunded' => $refundedTotal,
            'outstanding' => (float) (clone $invoiceQuery)->whereIn('status', ['unpaid', 'partial'])->sum('balance_due'),
            'visit_bill_revenue' => $visitRevenue,
            'expenses' => $expenseTotal,
            'net_profit' => round(($collectedTotal - $refundedTotal + $visitRevenue) - $expenseTotal, 2),
        ];

        $clinical = [
            'total_visits' => (clone $visitQuery)->count(),
            'completed_visits' => (clone $visitQuery)->where('queue_status', 'completed')->count(),
            'new_patients' => Patient::query()->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->count(),
            'doctor_orders_completed' => DoctorOrder::query()->where('status', 'completed')->whereDate('completed_at', '>=', $from)->whereDate('completed_at', '<=', $to)->count(),
        ];

        $pharmacy = [
            'dispensations_count' => (clone $dispenseQuery)->count(),
            'dispensed_value' => (float) (clone $dispenseQuery)->sum('total_amount'),
            'low_stock_items' => PharmacyMedicine::query()->with('batches')->get()->filter(fn (PharmacyMedicine $m): bool => $m->isLowStock())->count(),
            'expiring_batches_30d' => PharmacyBatch::query()
                ->where('quantity_available', '>', 0)
                ->whereDate('expiry_date', '>=', now()->toDateString())
                ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())
                ->count(),
        ];

        $laboratory = [
            'total_lab_orders' => (clone $labQuery)->count(),
            'completed_lab_orders' => (clone $labQuery)->where('status', 'completed')->count(),
            'lab_revenue' => (float) (clone $labQuery)->sum('total_amount'),
        ];

        return view('reports.index', compact('from', 'to', 'financial', 'clinical', 'pharmacy', 'laboratory'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $dataset = $request->string('dataset')->toString() ?: 'invoices';
        $from = $request->string('from')->toString() ?: now()->startOfMonth()->toDateString();
        $to = $request->string('to')->toString() ?: now()->toDateString();

        $this->auditLogger->log(
            event: 'report_exported',
            description: "Exported {$dataset} CSV report ({$from} to {$to})",
        );

        $filename = "medicare-{$dataset}-report-{$from}-to-{$to}.csv";

        return response()->streamDownload(function () use ($dataset, $from, $to): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            if ($dataset === 'visits') {
                fputcsv($out, ['Visit #', 'Date', 'Patient', 'Doctor', 'Status', 'Total Bill', 'Payment Status']);
                PatientVisit::query()->with('doctor')->whereDate('visit_date', '>=', $from)->whereDate('visit_date', '<=', $to)->orderBy('visit_date')->chunk(200, function ($rows) use ($out): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [$row->visit_number, $row->visit_date?->toDateString(), $row->patient_name, $row->doctor?->name, $row->queue_status->value, $row->total_bill, $row->payment_status]);
                    }
                });
            } elseif ($dataset === 'pharmacy') {
                fputcsv($out, ['SKU', 'Medicine', 'Category', 'Available Stock', 'Reorder Level', 'Unit Price']);
                PharmacyMedicine::query()->with('batches')->orderBy('name')->chunk(200, function ($rows) use ($out): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [$row->sku, $row->name, $row->category, $row->availableStock(), $row->reorder_level, $row->unit_price]);
                    }
                });
            } elseif ($dataset === 'expenses') {
                fputcsv($out, ['Expense #', 'Date', 'Category', 'Title', 'Vendor', 'Method', 'Amount']);
                ClinicExpense::query()->whereDate('expense_date', '>=', $from)->whereDate('expense_date', '<=', $to)->orderBy('expense_date')->chunk(200, function ($rows) use ($out): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [$row->expense_number, $row->expense_date?->toDateString(), $row->category, $row->title, $row->vendor_name, $row->payment_method, $row->amount]);
                    }
                });
            } elseif ($dataset === 'lab') {
                fputcsv($out, ['Order #', 'Patient', 'Status', 'Priority', 'Total Amount', 'Completed At']);
                LabOrder::query()->with('patient')->whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->chunk(200, function ($rows) use ($out): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [$row->order_number, $row->patient?->name, $row->status, $row->priority, $row->total_amount, $row->completed_at?->toDateTimeString()]);
                    }
                });
            } else {
                fputcsv($out, ['Invoice #', 'Issue Date', 'Patient', 'Status', 'Subtotal', 'Discount', 'Tax', 'Total', 'Paid', 'Refunded', 'Balance Due']);
                ClinicInvoice::query()->with('patient')->whereDate('issue_date', '>=', $from)->whereDate('issue_date', '<=', $to)->orderBy('issue_date')->chunk(200, function ($rows) use ($out): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [$row->invoice_number, $row->issue_date?->toDateString(), $row->patient?->name, $row->status, $row->subtotal, $row->discount_amount, $row->tax_amount, $row->total_amount, $row->paid_amount, $row->refunded_amount, $row->balance_due]);
                    }
                });
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
