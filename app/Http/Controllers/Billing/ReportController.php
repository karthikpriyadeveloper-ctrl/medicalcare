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
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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
        $toExclusiveDate = Carbon::parse($to)->addDay()->toDateString();
        $fromDateTime = $from.' 00:00:00';
        $toDateTime = $to.' 23:59:59';
        $today = now()->toDateString();
        $next31DaysExclusive = now()->addDays(31)->toDateString();

        $invoiceAgg = ClinicInvoice::query()
            ->where('issue_date', '>=', $from)
            ->where('issue_date', '<', $toExclusiveDate)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN status != 'void' THEN 1 ELSE 0 END), 0) AS invoice_count,
                COALESCE(SUM(CASE WHEN status != 'void' THEN total_amount ELSE 0 END), 0) AS gross_billed,
                COALESCE(SUM(CASE WHEN status != 'void' THEN paid_amount ELSE 0 END), 0) AS collected,
                COALESCE(SUM(CASE WHEN status != 'void' THEN refunded_amount ELSE 0 END), 0) AS refunded,
                COALESCE(SUM(CASE WHEN status IN ('unpaid', 'partial') THEN balance_due ELSE 0 END), 0) AS outstanding
            ")
            ->first();

        $visitAgg = PatientVisit::query()
            ->where('visit_date', '>=', $from)
            ->where('visit_date', '<', $toExclusiveDate)
            ->selectRaw("
                COUNT(*) AS total_visits,
                COALESCE(SUM(CASE WHEN queue_status = 'completed' THEN 1 ELSE 0 END), 0) AS completed_visits,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_bill ELSE 0 END), 0) AS visit_revenue
            ")
            ->first();

        $expenseTotal = (float) ClinicExpense::query()
            ->where('expense_date', '>=', $from)
            ->where('expense_date', '<', $toExclusiveDate)
            ->sum('amount');

        $collectedTotal = (float) ($invoiceAgg->collected ?? 0);
        $refundedTotal = (float) ($invoiceAgg->refunded ?? 0);
        $visitRevenue = (float) ($visitAgg->visit_revenue ?? 0);

        $financial = [
            'invoice_count' => (int) ($invoiceAgg->invoice_count ?? 0),
            'gross_billed' => (float) ($invoiceAgg->gross_billed ?? 0),
            'collected' => $collectedTotal,
            'refunded' => $refundedTotal,
            'outstanding' => (float) ($invoiceAgg->outstanding ?? 0),
            'visit_bill_revenue' => $visitRevenue,
            'expenses' => $expenseTotal,
            'net_profit' => round(($collectedTotal - $refundedTotal + $visitRevenue) - $expenseTotal, 2),
        ];

        $clinical = [
            'total_visits' => (int) ($visitAgg->total_visits ?? 0),
            'completed_visits' => (int) ($visitAgg->completed_visits ?? 0),
            'new_patients' => Patient::query()->whereBetween('created_at', [$fromDateTime, $toDateTime])->count(),
            'doctor_orders_completed' => DoctorOrder::query()
                ->where('status', 'completed')
                ->whereBetween('completed_at', [$fromDateTime, $toDateTime])
                ->count(),
        ];

        $dispenseAgg = PrescriptionDispensation::query()
            ->whereBetween('dispensed_at', [$fromDateTime, $toDateTime])
            ->selectRaw('COUNT(*) AS dispensations_count, COALESCE(SUM(total_amount), 0) AS dispensed_value')
            ->first();

        $lowStockRow = DB::selectOne(
            'SELECT COUNT(*) AS low_stock_count FROM (
                SELECT pm.id, pm.reorder_level,
                       COALESCE(SUM(CASE WHEN pb.quantity_available > 0 AND pb.expiry_date >= ? THEN pb.quantity_available ELSE 0 END), 0) AS available_stock
                FROM pharmacy_medicines pm
                LEFT JOIN pharmacy_batches pb ON pb.pharmacy_medicine_id = pm.id
                GROUP BY pm.id, pm.reorder_level
                HAVING available_stock <= pm.reorder_level
            ) AS low_stock_summary',
            [$today]
        );

        $pharmacy = [
            'dispensations_count' => (int) ($dispenseAgg->dispensations_count ?? 0),
            'dispensed_value' => (float) ($dispenseAgg->dispensed_value ?? 0),
            'low_stock_items' => (int) ($lowStockRow->low_stock_count ?? 0),
            'expiring_batches_30d' => PharmacyBatch::query()
                ->where('quantity_available', '>', 0)
                ->where('expiry_date', '>=', $today)
                ->where('expiry_date', '<', $next31DaysExclusive)
                ->count(),
        ];

        $labAgg = LabOrder::query()
            ->whereBetween('created_at', [$fromDateTime, $toDateTime])
            ->selectRaw("
                COUNT(*) AS total_lab_orders,
                COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) AS completed_lab_orders,
                COALESCE(SUM(total_amount), 0) AS lab_revenue
            ")
            ->first();

        $laboratory = [
            'total_lab_orders' => (int) ($labAgg->total_lab_orders ?? 0),
            'completed_lab_orders' => (int) ($labAgg->completed_lab_orders ?? 0),
            'lab_revenue' => (float) ($labAgg->lab_revenue ?? 0),
        ];

        return view('reports.index', compact('from', 'to', 'financial', 'clinical', 'pharmacy', 'laboratory'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $dataset = $request->string('dataset')->toString() ?: 'invoices';
        $from = $request->string('from')->toString() ?: now()->startOfMonth()->toDateString();
        $to = $request->string('to')->toString() ?: now()->toDateString();
        $toExclusiveDate = Carbon::parse($to)->addDay()->toDateString();
        $fromDateTime = $from.' 00:00:00';
        $toDateTime = $to.' 23:59:59';

        $this->auditLogger->log(
            event: 'report_exported',
            description: "Exported {$dataset} CSV report ({$from} to {$to})",
        );

        $filename = "medicare-{$dataset}-report-{$from}-to-{$to}.csv";

        return response()->streamDownload(function () use ($dataset, $from, $toExclusiveDate, $fromDateTime, $toDateTime): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            if ($dataset === 'visits') {
                fputcsv($out, ['Visit #', 'Date', 'Patient', 'Doctor', 'Status', 'Total Bill', 'Payment Status']);
                PatientVisit::query()->with('doctor:id,name')->where('visit_date', '>=', $from)->where('visit_date', '<', $toExclusiveDate)->orderBy('visit_date')->chunk(200, function ($rows) use ($out): void {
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
                ClinicExpense::query()->where('expense_date', '>=', $from)->where('expense_date', '<', $toExclusiveDate)->orderBy('expense_date')->chunk(200, function ($rows) use ($out): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [$row->expense_number, $row->expense_date?->toDateString(), $row->category, $row->title, $row->vendor_name, $row->payment_method, $row->amount]);
                    }
                });
            } elseif ($dataset === 'lab') {
                fputcsv($out, ['Order #', 'Patient', 'Status', 'Priority', 'Total Amount', 'Completed At']);
                LabOrder::query()->with('patient:id,name')->whereBetween('created_at', [$fromDateTime, $toDateTime])->chunk(200, function ($rows) use ($out): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [$row->order_number, $row->patient?->name, $row->status, $row->priority, $row->total_amount, $row->completed_at?->toDateTimeString()]);
                    }
                });
            } else {
                fputcsv($out, ['Invoice #', 'Issue Date', 'Patient', 'Status', 'Subtotal', 'Discount', 'Tax', 'Total', 'Paid', 'Refunded', 'Balance Due']);
                ClinicInvoice::query()->with('patient:id,name')->where('issue_date', '>=', $from)->where('issue_date', '<', $toExclusiveDate)->orderBy('issue_date')->chunk(200, function ($rows) use ($out): void {
                    foreach ($rows as $row) {
                        fputcsv($out, [$row->invoice_number, $row->issue_date?->toDateString(), $row->patient?->name, $row->status, $row->subtotal, $row->discount_amount, $row->tax_amount, $row->total_amount, $row->paid_amount, $row->refunded_amount, $row->balance_due]);
                    }
                });
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
