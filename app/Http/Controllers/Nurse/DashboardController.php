<?php

namespace App\Http\Controllers\Nurse;

use App\Enums\AppointmentStatus;
use App\Enums\VisitQueueStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Nurse;
use App\Models\PatientVisit;
use App\Models\Service;
use App\Services\ClinicVisitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ClinicVisitService $visitService,
    ) {}

    public function index(Request $request): View
    {
        $selectedDate = $request->string('date')->toString() ?: now()->toDateString();

        $doctorOrders = PatientVisit::query()
            ->with(['doctor', 'service', 'prescriptions'])
            ->where('queue_status', VisitQueueStatus::NurseAction->value)
            ->latest('nurse_notified_at')
            ->get();

        $todayVisits = PatientVisit::query()
            ->with(['doctor', 'nurse', 'service', 'prescriptions'])
            ->whereDate('visit_date', $selectedDate)
            ->orderByRaw("CASE queue_status WHEN 'nurse_action' THEN 1 WHEN 'sent_to_doctor' THEN 2 WHEN 'in_consultation' THEN 3 WHEN 'waiting' THEN 4 WHEN 'completed' THEN 5 ELSE 6 END")
            ->orderBy('token_number')
            ->get();

        $bookedAppointments = Appointment::query()
            ->with(['doctor', 'service'])
            ->whereDate('appointment_date', $selectedDate)
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->whereDoesntHave('visit')
            ->orderBy('appointment_time')
            ->get();

        $doctors = Doctor::query()->active()->orderBy('name')->get();
        $services = Service::query()->active()->orderBy('title')->get();

        $stats = [
            'doctor_orders' => $doctorOrders->count(),
            'waiting_doctor' => $todayVisits->whereIn('queue_status', [VisitQueueStatus::SentToDoctor, VisitQueueStatus::InConsultation])->count(),
            'completed' => $todayVisits->where('queue_status', VisitQueueStatus::Completed)->count(),
            'collection' => (float) $todayVisits->where('payment_status', 'paid')->sum('total_bill'),
        ];

        return view('nurse.dashboard', compact(
            'selectedDate',
            'doctorOrders',
            'todayVisits',
            'bookedAppointments',
            'doctors',
            'services',
            'stats'
        ));
    }

    public function storeWalkIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'patient_name' => ['required', 'string', 'max:120'],
            'patient_phone' => ['required', 'string', 'max:30'],
            'patient_age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'patient_gender' => ['nullable', 'in:Male,Female,Other'],
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'blood_pressure' => ['nullable', 'string', 'max:30'],
            'temperature' => ['nullable', 'string', 'max:20'],
            'pulse_rate' => ['nullable', 'string', 'max:20'],
            'spo2' => ['nullable', 'string', 'max:20'],
            'chief_complaint' => ['nullable', 'string', 'max:2000'],
            'visit_date' => ['nullable', 'date'],
        ]);

        $nurse = $request->user()?->nurseProfile ?? Nurse::query()->active()->first();
        $validated['queue_status'] = VisitQueueStatus::SentToDoctor->value;

        $visit = $this->visitService->createWalkInVisit($validated, $nurse);

        return redirect()
            ->route('nurse.dashboard', ['date' => $visit->visit_date->toDateString()])
            ->with('success', "Token #{$visit->token_number} ({$visit->patient_name}) — Weight & BP recorded and sent to Doctor!");
    }

    public function checkIn(Request $request, Appointment $appointment): RedirectResponse
    {
        $validated = $request->validate([
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'blood_pressure' => ['nullable', 'string', 'max:30'],
            'temperature' => ['nullable', 'string', 'max:20'],
            'pulse_rate' => ['nullable', 'string', 'max:20'],
            'spo2' => ['nullable', 'string', 'max:20'],
        ]);

        $nurse = $request->user()?->nurseProfile ?? Nurse::query()->active()->first();
        $visit = $this->visitService->checkInAppointment($appointment, $nurse, $validated);

        return redirect()
            ->route('nurse.dashboard', ['date' => $visit->visit_date->toDateString()])
            ->with('success', "Token #{$visit->token_number} ({$visit->patient_name}) checked in and sent to Doctor!");
    }

    public function showOrder(PatientVisit $visit): View
    {
        $visit->load(['doctor', 'nurse', 'service', 'prescriptions', 'user']);
        $previousVisits = $this->visitService->getPreviousVisits($visit);

        return view('nurse.order', compact('visit', 'previousVisits'));
    }

    public function completeAndBill(Request $request, PatientVisit $visit): RedirectResponse
    {
        $validated = $request->validate([
            'consultation_fee' => ['required', 'numeric', 'min:0'],
            'injection_fee' => ['required', 'numeric', 'min:0'],
            'medicine_fee' => ['required', 'numeric', 'min:0'],
            'treatment_fee' => ['nullable', 'numeric', 'min:0'],
            'payment_mode' => ['required', 'in:cash,upi,card'],
            'payment_status' => ['required', 'in:paid,unpaid'],
            'given_ids' => ['nullable', 'array'],
            'given_ids.*' => ['integer'],
        ]);

        $nurse = $request->user()?->nurseProfile ?? Nurse::query()->active()->first();
        $givenIds = array_map('intval', $validated['given_ids'] ?? []);

        $this->visitService->nurseCompleteAndBill($visit, $validated, $givenIds, $nurse);

        return redirect()
            ->route('nurse.orders.show', $visit)
            ->with('success', "Injection & tablets completed! Bill ₹" . number_format((float) $visit->fresh()->total_bill, 2) . ' generated — ready to WhatsApp or Print.');
    }

    public function sendWhatsapp(PatientVisit $visit): RedirectResponse
    {
        $visit->update(['bill_sent_whatsapp_at' => now()]);

        return redirect()->away($visit->whatsappShareUrl());
    }

    public function pollNotifications(): JsonResponse
    {
        $orders = PatientVisit::query()
            ->with(['doctor', 'prescriptions'])
            ->where('queue_status', VisitQueueStatus::NurseAction->value)
            ->latest('nurse_notified_at')
            ->get()
            ->map(function (PatientVisit $visit): array {
                $injCount = $visit->prescriptions->filter(fn ($p): bool => $p->isInjection())->count();
                $tabCount = $visit->prescriptions->count() - $injCount;

                return [
                    'id' => $visit->id,
                    'token_number' => $visit->token_number,
                    'patient_name' => $visit->patient_name,
                    'doctor_name' => $visit->doctor?->name ?? 'Doctor',
                    'injections' => $injCount,
                    'tablets' => $tabCount,
                    'url' => route('nurse.orders.show', $visit),
                ];
            })
            ->values();

        return response()->json([
            'count' => $orders->count(),
            'orders' => $orders,
        ]);
    }

    public function appointments(): View
    {
        $appointments = Appointment::query()
            ->with(['doctor', 'service', 'visit'])
            ->whereDate('appointment_date', '>=', now()->toDateString())
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->paginate(15);

        return view('nurse.appointments', compact('appointments'));
    }

    public function history(Request $request): View
    {
        $query = PatientVisit::query()->with(['doctor', 'nurse', 'service', 'prescriptions']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('patient_name', 'like', "%{$search}%")
                    ->orWhere('patient_phone', 'like', "%{$search}%")
                    ->orWhere('visit_number', 'like', "%{$search}%")
                    ->orWhere('diagnosis', 'like', "%{$search}%");
            });
        }

        $visits = $query->latest('visit_date')->latest('id')->paginate(12)->withQueryString();

        return view('nurse.history', compact('visits'));
    }

    public function staff(): View
    {
        $doctors = Doctor::query()->active()->orderBy('name')->get();
        $nurses = Nurse::query()->active()->orderBy('name')->get();

        return view('clinic.staff', [
            'doctors' => $doctors,
            'nurses' => $nurses,
            'panelLayout' => 'layouts.panel',
            'panelRole' => 'nurse',
        ]);
    }

    public function print(PatientVisit $visit): View
    {
        $visit->load(['doctor', 'nurse', 'service', 'prescriptions']);

        return view('visits.print', compact('visit'));
    }
}
