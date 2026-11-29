<?php

namespace App\Http\Controllers\Clinical;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\DoctorOrder;
use App\Models\Patient;
use App\Models\User;
use App\Services\DoctorOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DoctorOrderController extends Controller
{
    public function __construct(
        private readonly DoctorOrderService $doctorOrderService,
    ) {}

    public function index(Request $request): View
    {
        $query = DoctorOrder::query()
            ->with(['patient:id,name,patient_code', 'orderedBy:id,name', 'completedBy:id,name']);

        if ($status = trim((string) $request->input('status'))) {
            $query->where('status', $status);
        }

        if ($priority = trim((string) $request->input('priority'))) {
            $query->where('priority', $priority);
        }

        if ($orderType = trim((string) $request->input('order_type'))) {
            $query->where('order_type', $orderType);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($pq) use ($search): void {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('patient_code', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $query
            ->orderByRaw("CASE status WHEN 'pending' THEN 1 WHEN 'in_progress' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END")
            ->orderByRaw("CASE priority WHEN 'stat' THEN 1 WHEN 'urgent' THEN 2 ELSE 3 END")
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $todayStart = now()->startOfDay()->toDateTimeString();
        $todayEnd = now()->endOfDay()->toDateTimeString();

        $agg = DoctorOrder::query()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_count,
                COALESCE(SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END), 0) AS in_progress_count,
                COALESCE(SUM(CASE WHEN status IN ('pending', 'in_progress') AND priority IN ('stat', 'urgent') THEN 1 ELSE 0 END), 0) AS stat_urgent_count,
                COALESCE(SUM(CASE WHEN status = 'completed' AND completed_at BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS completed_today_count
            ", [$todayStart, $todayEnd])
            ->first();

        $stats = [
            'pending' => (int) ($agg->pending_count ?? 0),
            'in_progress' => (int) ($agg->in_progress_count ?? 0),
            'stat_urgent' => (int) ($agg->stat_urgent_count ?? 0),
            'completed_today' => (int) ($agg->completed_today_count ?? 0),
        ];

        $patients = Patient::query()
            ->select(['id', 'name', 'patient_code'])
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(500)
            ->get();
        $assignableStaff = User::query()
            ->select(['id', 'name'])
            ->whereIn('role', [UserRole::Nurse->value, UserRole::LabTechnician->value, UserRole::Doctor->value])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('clinic.orders.index', [
            'orders' => $orders,
            'stats' => $stats,
            'patients' => $patients,
            'assignableStaff' => $assignableStaff,
            'orderTypes' => DoctorOrder::ORDER_TYPES,
            'priorities' => DoctorOrder::PRIORITIES,
            'statuses' => DoctorOrder::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', DoctorOrder::class);

        $validated = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'patient_visit_id' => ['nullable', 'integer', 'exists:patient_visits,id'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'order_type' => ['required', 'string', Rule::in(array_keys(DoctorOrder::ORDER_TYPES))],
            'priority' => ['required', 'string', Rule::in(array_keys(DoctorOrder::PRIORITIES))],
            'title' => ['required', 'string', 'max:180'],
            'instructions' => ['required', 'string', 'max:3000'],
            'due_at' => ['nullable', 'date'],
        ]);

        $patient = Patient::query()->findOrFail($validated['patient_id']);
        $order = $this->doctorOrderService->createOrder($patient, $validated, $request->user());

        return back()->with('success', "Doctor order {$order->order_number} issued for {$patient->name}.");
    }

    public function execute(Request $request, DoctorOrder $doctorOrder): RedirectResponse
    {
        Gate::authorize('execute', $doctorOrder);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['in_progress', 'completed'])],
            'execution_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $updated = $this->doctorOrderService->updateStatus(
            $doctorOrder,
            $validated['status'],
            $validated['execution_notes'] ?? null,
            $request->user()
        );

        return back()->with('success', "Order {$updated->order_number} updated to ".DoctorOrder::STATUSES[$updated->status].'.');
    }

    public function cancel(Request $request, DoctorOrder $doctorOrder): RedirectResponse
    {
        Gate::authorize('cancel', $doctorOrder);

        $validated = $request->validate([
            'execution_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->doctorOrderService->updateStatus(
            $doctorOrder,
            'cancelled',
            $validated['execution_notes'] ?? 'Cancelled by clinician.',
            $request->user()
        );

        return back()->with('success', "Order {$updated->order_number} cancelled.");
    }
}
