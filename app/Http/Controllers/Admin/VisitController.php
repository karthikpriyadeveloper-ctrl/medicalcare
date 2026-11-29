<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\VisitQueueStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\PatientVisit;
use App\Models\PharmacyMedicine;
use App\Models\Service;
use App\Services\ClinicVisitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VisitController extends Controller
{
    public function __construct(
        private readonly ClinicVisitService $visitService,
    ) {}

    /**
     * Today's Walk-in Token Queue & Online Appointment Check-in Desk (Phone & Tablet Optimized).
     */
    public function queue(Request $request): View
    {
        $selectedDate = $request->string('date')->toString() ?: now()->toDateString();
        $nextDay = Carbon::parse($selectedDate)->addDay()->toDateString();

        $visits = PatientVisit::query()
            ->with(['doctor:id,name,specialization', 'nurse:id,name', 'service:id,title', 'prescriptions'])
            ->where('visit_date', '>=', $selectedDate)
            ->where('visit_date', '<', $nextDay)
            ->orderByRaw("CASE queue_status WHEN 'in_consultation' THEN 1 WHEN 'sent_to_doctor' THEN 2 WHEN 'waiting' THEN 3 WHEN 'nurse_action' THEN 4 WHEN 'completed' THEN 5 ELSE 6 END")
            ->orderBy('token_number')
            ->get();

        $pendingAppointments = Appointment::query()
            ->with(['doctor:id,name', 'service:id,title'])
            ->where('appointment_date', '>=', $selectedDate)
            ->where('appointment_date', '<', $nextDay)
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->whereDoesntHave('visit')
            ->orderBy('appointment_time')
            ->get();

        $doctors = Doctor::query()->active()->orderBy('name')->get();
        $services = Service::query()->active()->orderBy('title')->get();

        $queueStats = [
            'waiting' => $visits->whereIn('queue_status', [VisitQueueStatus::Waiting, VisitQueueStatus::SentToDoctor])->count(),
            'in_consultation' => $visits->where('queue_status', VisitQueueStatus::InConsultation)->count(),
            'completed' => $visits->where('queue_status', VisitQueueStatus::Completed)->count(),
            'collection' => (float) $visits->where('payment_status', 'paid')->sum('total_bill'),
        ];

        return view('admin.visits.queue', compact(
            'selectedDate',
            'visits',
            'pendingAppointments',
            'doctors',
            'services',
            'queueStats'
        ));
    }

    /**
     * Quick Walk-in Patient Token Registration.
     */
    public function storeWalkIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'patient_name' => ['required', 'string', 'max:120'],
            'patient_phone' => ['required', 'string', 'max:30'],
            'patient_age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'patient_gender' => ['nullable', 'in:Male,Female,Other'],
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'visit_type' => ['nullable', 'in:walk_in,follow_up'],
            'chief_complaint' => ['nullable', 'string', 'max:2000'],
            'visit_date' => ['nullable', 'date'],
        ]);

        $visit = $this->visitService->createWalkInVisit($validated);

        if ($request->boolean('open_immediately')) {
            return redirect()
                ->route('admin.visits.show', $visit)
                ->with('success', "Token #{$visit->token_number} issued for {$visit->patient_name}.");
        }

        return redirect()
            ->route('admin.queue.index', ['date' => $visit->visit_date->toDateString()])
            ->with('success', "Token #{$visit->token_number} issued for {$visit->patient_name}.");
    }

    /**
     * Check an online appointment into Today's Live Queue.
     */
    public function checkIn(Appointment $appointment): RedirectResponse
    {
        $visit = $this->visitService->checkInAppointment($appointment);

        return redirect()
            ->route('admin.visits.show', $visit)
            ->with('success', "Appointment {$appointment->appointment_number} checked in as Token #{$visit->token_number}.");
    }

    /**
     * Complete Clinic Patient History & Visit Registry.
     */
    public function index(Request $request): View
    {
        $query = PatientVisit::query()->with(['doctor:id,name', 'service:id,title'])->withCount('prescriptions');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('patient_name', 'like', "%{$search}%")
                    ->orWhere('patient_phone', 'like', "%{$search}%")
                    ->orWhere('visit_number', 'like', "%{$search}%")
                    ->orWhere('diagnosis', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('queue_status')) {
            $query->where('queue_status', $status);
        }

        if ($date = $request->input('date')) {
            $query->where('visit_date', '>=', $date)
                ->where('visit_date', '<', Carbon::parse((string) $date)->addDay()->toDateString());
        }

        $visits = $query->latest('visit_date')->latest('id')->paginate(12)->withQueryString();

        return view('admin.visits.index', compact('visits'));
    }

    /**
     * Doctor Consultation & Ordered Tablet Prescription Pad (Phone & Tablet Ready).
     */
    public function show(PatientVisit $visit): View
    {
        $visit->load(['doctor', 'nurse', 'service', 'prescriptions', 'user', 'appointment']);
        $previousVisits = $this->visitService->getPreviousVisits($visit);
        $doctors = Doctor::query()->active()->select(['id', 'name', 'specialization'])->orderBy('name')->get();
        $services = Service::query()->active()->select(['id', 'title', 'price'])->orderBy('title')->get();
        $clinicMedicines = PharmacyMedicine::query()
            ->select(['id', 'name', 'category', 'strength', 'default_dosage', 'default_timing', 'default_duration', 'unit_price'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.visits.show', compact('visit', 'previousVisits', 'doctors', 'services', 'clinicMedicines'));
    }

    /**
     * Save Vitals, Diagnosis, Ordered Tablets, and Clinic Visit Bill.
     */
    public function update(Request $request, PatientVisit $visit): RedirectResponse
    {
        $validated = $request->validate([
            'doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'queue_status' => ['required', Rule::enum(VisitQueueStatus::class)],
            'blood_pressure' => ['nullable', 'string', 'max:30'],
            'temperature' => ['nullable', 'string', 'max:20'],
            'pulse_rate' => ['nullable', 'string', 'max:20'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'spo2' => ['nullable', 'string', 'max:20'],
            'chief_complaint' => ['nullable', 'string', 'max:2000'],
            'diagnosis' => ['nullable', 'string', 'max:2000'],
            'doctor_notes' => ['nullable', 'string', 'max:3000'],
            'follow_up_date' => ['nullable', 'date'],
            'consultation_fee' => ['nullable', 'numeric', 'min:0'],
            'treatment_fee' => ['nullable', 'numeric', 'min:0'],
            'medicine_fee' => ['nullable', 'numeric', 'min:0'],
            'payment_mode' => ['required', 'in:cash,upi,card'],
            'payment_status' => ['required', 'in:paid,unpaid'],
            'prescriptions' => ['nullable', 'array'],
            'prescriptions.*.medicine_name' => ['nullable', 'string', 'max:180'],
            'prescriptions.*.medicine_type' => ['nullable', 'string', 'max:30'],
            'prescriptions.*.dosage' => ['nullable', 'string', 'max:40'],
            'prescriptions.*.timing' => ['nullable', 'string', 'max:40'],
            'prescriptions.*.duration' => ['nullable', 'string', 'max:40'],
            'prescriptions.*.quantity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'prescriptions.*.instructions' => ['nullable', 'string', 'max:255'],
        ]);

        $this->visitService->saveConsultation(
            $visit,
            $validated,
            $validated['prescriptions'] ?? []
        );

        return redirect()
            ->route('admin.visits.show', $visit)
            ->with('success', "Visit {$visit->visit_number}, ordered tablets, and clinic bill saved.");
    }

    /**
     * Printable Digital Prescription & Clinic Bill Slip.
     */
    public function print(PatientVisit $visit): View
    {
        $visit->load(['doctor', 'service', 'prescriptions', 'user']);

        return view('visits.print', compact('visit'));
    }
}
