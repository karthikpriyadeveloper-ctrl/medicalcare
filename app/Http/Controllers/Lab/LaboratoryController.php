<?php

namespace App\Http\Controllers\Lab;

use App\Http\Controllers\Controller;
use App\Models\LabOrder;
use App\Models\LabOrderItem;
use App\Models\LabTest;
use App\Models\Patient;
use App\Services\AuditLogger;
use App\Services\LaboratoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaboratoryController extends Controller
{
    public function __construct(
        private readonly LaboratoryService $laboratoryService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function dashboard(Request $request): View
    {
        $query = LabOrder::query()->with(['patient:id,name,patient_code', 'items:id,lab_order_id,test_name']);

        if ($status = trim((string) $request->input('status'))) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($pq) use ($search): void {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('patient_code', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query
            ->orderByRaw("CASE status WHEN 'ordered' THEN 1 WHEN 'sample_collected' THEN 2 WHEN 'in_progress' THEN 3 WHEN 'completed' THEN 4 ELSE 5 END")
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $todayStart = now()->startOfDay()->toDateTimeString();
        $todayEnd = now()->endOfDay()->toDateTimeString();

        $agg = LabOrder::query()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN status = 'ordered' THEN 1 ELSE 0 END), 0) AS ordered_count,
                COALESCE(SUM(CASE WHEN status = 'sample_collected' THEN 1 ELSE 0 END), 0) AS collected_count,
                COALESCE(SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END), 0) AS in_progress_count,
                COALESCE(SUM(CASE WHEN status = 'completed' AND completed_at BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS completed_today_count
            ", [$todayStart, $todayEnd])
            ->first();

        $stats = [
            'ordered' => (int) ($agg->ordered_count ?? 0),
            'sample_collected' => (int) ($agg->collected_count ?? 0),
            'in_progress' => (int) ($agg->in_progress_count ?? 0),
            'completed_today' => (int) ($agg->completed_today_count ?? 0),
        ];

        $patients = Patient::query()
            ->select(['id', 'name', 'patient_code'])
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(500)
            ->get();
        $labTests = LabTest::query()
            ->select(['id', 'name', 'price'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('lab.dashboard', compact('orders', 'stats', 'patients', 'labTests'));
    }

    public function catalog(): View
    {
        $tests = LabTest::query()->orderBy('category')->orderBy('name')->paginate(20);

        return view('lab.catalog', compact('tests'));
    }

    public function storeTest(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:lab_tests,code'],
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:80'],
            'sample_type' => ['required', 'string', 'max:60'],
            'normal_range' => ['nullable', 'string', 'max:120'],
            'unit' => ['nullable', 'string', 'max:40'],
            'price' => ['required', 'numeric', 'min:0'],
            'turnaround_hours' => ['required', 'integer', 'min:1', 'max:336'],
        ]);

        LabTest::query()->create(array_merge($validated, [
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]));

        return redirect()->route('lab.catalog')->with('success', 'Lab test added to diagnostic catalog.');
    }

    public function updateTest(Request $request, LabTest $labTest): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('lab_tests', 'code')->ignore($labTest->id)],
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:80'],
            'sample_type' => ['required', 'string', 'max:60'],
            'normal_range' => ['nullable', 'string', 'max:120'],
            'unit' => ['nullable', 'string', 'max:40'],
            'price' => ['required', 'numeric', 'min:0'],
            'turnaround_hours' => ['required', 'integer', 'min:1', 'max:336'],
        ]);

        $labTest->update(array_merge($validated, [
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $labTest->is_active,
        ]));

        return redirect()->route('lab.catalog')->with('success', "Lab test {$labTest->name} updated.");
    }

    public function destroyTest(LabTest $labTest): RedirectResponse
    {
        if (LabOrderItem::query()->where('lab_test_id', $labTest->id)->exists()) {
            return redirect()
                ->route('lab.catalog')
                ->with('error', "Cannot delete {$labTest->name} because existing lab orders reference it. Deactivate it instead to preserve patient reports.");
        }

        $name = $labTest->name;
        $labTest->delete();

        return redirect()->route('lab.catalog')->with('success', "Lab test {$name} removed from catalog.");
    }

    public function storeOrder(Request $request): RedirectResponse
    {
        Gate::authorize('create', LabOrder::class);

        $validated = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'patient_visit_id' => ['nullable', 'integer', 'exists:patient_visits,id'],
            'priority' => ['required', 'string', Rule::in(array_keys(LabOrder::PRIORITIES))],
            'clinical_notes' => ['nullable', 'string', 'max:2000'],
            'lab_test_ids' => ['required', 'array', 'min:1'],
            'lab_test_ids.*' => ['integer', Rule::exists('lab_tests', 'id')->where('is_active', true)],
        ]);

        $patient = Patient::query()->findOrFail($validated['patient_id']);
        $order = $this->laboratoryService->createOrder(
            $patient,
            array_map('intval', $validated['lab_test_ids']),
            $validated,
            $request->user()
        );

        return redirect()
            ->route('lab.orders.show', $order)
            ->with('success', "Lab order {$order->order_number} created for {$patient->name}.");
    }

    public function showOrder(LabOrder $labOrder): View
    {
        Gate::authorize('view', $labOrder);

        $labOrder->load(['patient', 'doctor', 'orderedBy', 'processedBy', 'items.labTest']);

        return view('lab.show', compact('labOrder'));
    }

    public function collectSample(Request $request, LabOrder $labOrder): RedirectResponse
    {
        Gate::authorize('manage', LabOrder::class);

        $this->laboratoryService->collectSample($labOrder, $request->user());

        return back()->with('success', "Specimen marked collected for {$labOrder->order_number}.");
    }

    public function updateResults(Request $request, LabOrder $labOrder): RedirectResponse
    {
        Gate::authorize('manage', LabOrder::class);

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.result_value' => ['nullable', 'string', 'max:160'],
            'items.*.is_abnormal' => ['nullable', 'boolean'],
            'items.*.technician_notes' => ['nullable', 'string', 'max:1000'],
            'mark_completed' => ['nullable', 'boolean'],
            'report_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ]);

        $updated = $this->laboratoryService->saveResults(
            order: $labOrder->load('items'),
            itemResults: $validated['items'],
            reportFile: $request->file('report_file'),
            markCompleted: $request->boolean('mark_completed'),
            actor: $request->user(),
        );

        return redirect()
            ->route('lab.orders.show', $updated)
            ->with('success', $updated->status === 'completed'
                ? "Verified lab report published for {$updated->order_number}."
                : "Draft lab results saved for {$updated->order_number}.");
    }

    public function downloadReport(LabOrder $labOrder): StreamedResponse
    {
        Gate::authorize('view', $labOrder);

        abort_unless(
            $labOrder->report_path && Storage::disk('local')->exists($labOrder->report_path),
            404
        );

        $this->auditLogger->log(
            event: 'phi_viewed',
            auditable: $labOrder,
            description: "Downloaded private lab report {$labOrder->order_number}",
        );

        return Storage::disk('local')->download(
            $labOrder->report_path,
            $labOrder->report_original_name ?: basename($labOrder->report_path)
        );
    }
}
