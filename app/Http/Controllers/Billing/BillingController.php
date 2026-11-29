<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\ClinicInvoice;
use App\Models\ClinicSetting;
use App\Models\Patient;
use App\Services\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class BillingController extends Controller
{
    public function __construct(
        private readonly BillingService $billingService,
    ) {}

    public function dashboard(Request $request): View
    {
        $query = ClinicInvoice::query()->with(['patient:id,name,patient_code']);

        if ($status = trim((string) $request->input('status'))) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($pq) use ($search): void {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('patient_code', 'like', "%{$search}%");
                    });
            });
        }

        $invoices = $query->latest('issue_date')->latest('id')->paginate(15)->withQueryString();

        $agg = ClinicInvoice::query()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN status != 'void' THEN total_amount ELSE 0 END), 0) AS total_invoiced,
                COALESCE(SUM(CASE WHEN status != 'void' THEN paid_amount ELSE 0 END), 0) AS total_paid,
                COALESCE(SUM(CASE WHEN status != 'void' THEN refunded_amount ELSE 0 END), 0) AS total_refunded,
                COALESCE(SUM(CASE WHEN status IN ('unpaid', 'partial') THEN balance_due ELSE 0 END), 0) AS total_balance
            ")
            ->first();

        $totalPaid = (float) ($agg->total_paid ?? 0);
        $totalRefunded = (float) ($agg->total_refunded ?? 0);

        $stats = [
            'total_invoiced' => (float) ($agg->total_invoiced ?? 0),
            'net_collected' => max(0.0, $totalPaid - $totalRefunded),
            'outstanding_due' => (float) ($agg->total_balance ?? 0),
            'total_refunded' => $totalRefunded,
        ];

        $patients = Patient::query()
            ->select(['id', 'name', 'patient_code'])
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(500)
            ->get();
        $defaultTaxRate = (float) ClinicSetting::getValue('tax_rate', 5);

        return view('billing.dashboard', compact('invoices', 'stats', 'patients', 'defaultTaxRate'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ClinicInvoice::class);

        $validated = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'patient_visit_id' => ['nullable', 'integer', 'exists:patient_visits,id'],
            'lab_order_id' => ['nullable', 'integer', 'exists:lab_orders,id'],
            'issue_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['nullable', 'string', 'max:30'],
            'items.*.description' => ['required', 'string', 'max:200'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $patient = Patient::query()->findOrFail($validated['patient_id']);
        $invoice = $this->billingService->createInvoice($patient, $validated['items'], $validated, $request->user());

        return redirect()
            ->route('billing.invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_number} generated for {$patient->name}.");
    }

    public function show(ClinicInvoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['patient', 'visit', 'labOrder', 'creator', 'items', 'payments.recorder']);

        return view('billing.show', compact('invoice'));
    }

    public function storePayment(Request $request, ClinicInvoice $invoice): RedirectResponse
    {
        Gate::authorize('recordPayment', ClinicInvoice::class);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', Rule::in(array_keys(ClinicInvoice::PAYMENT_METHODS))],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->billingService->recordPayment(
                invoice: $invoice,
                amount: (float) $validated['amount'],
                method: $validated['payment_method'],
                reference: $validated['reference_number'] ?? null,
                notes: $validated['notes'] ?? null,
                actor: $request->user(),
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payment recorded successfully.');
    }

    public function storeRefund(Request $request, ClinicInvoice $invoice): RedirectResponse
    {
        Gate::authorize('refund', ClinicInvoice::class);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', Rule::in(array_keys(ClinicInvoice::PAYMENT_METHODS))],
            'reference_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->billingService->recordRefund(
                invoice: $invoice,
                amount: (float) $validated['amount'],
                method: $validated['payment_method'],
                reference: $validated['reference_number'] ?? null,
                notes: $validated['notes'] ?? null,
                actor: $request->user(),
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Refund processed and logged in audit trail.');
    }

    public function void(Request $request, ClinicInvoice $invoice): RedirectResponse
    {
        Gate::authorize('manage', ClinicInvoice::class);

        try {
            $this->billingService->voidInvoice($invoice, $request->string('reason')->toString() ?: null, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Invoice {$invoice->invoice_number} voided.");
    }
}
