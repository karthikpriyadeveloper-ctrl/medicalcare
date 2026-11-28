<?php

namespace App\Http\Controllers\Doctor;

use App\Enums\VisitQueueStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Nurse;
use App\Models\PatientVisit;
use App\Models\PharmacyMedicine;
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

        $waitingPatients = PatientVisit::query()
            ->with(['doctor', 'nurse', 'service'])
            ->whereIn('queue_status', [VisitQueueStatus::SentToDoctor->value, VisitQueueStatus::InConsultation->value])
            ->orderByRaw("CASE queue_status WHEN 'in_consultation' THEN 1 ELSE 2 END")
            ->orderBy('visit_date')
            ->orderBy('token_number')
            ->get();

        $sentToNurse = PatientVisit::query()
            ->with(['doctor', 'nurse', 'service', 'prescriptions'])
            ->whereDate('visit_date', $selectedDate)
            ->whereIn('queue_status', [VisitQueueStatus::NurseAction->value, VisitQueueStatus::Completed->value])
            ->latest('updated_at')
            ->get();

        $stats = [
            'waiting_now' => $waitingPatients->count(),
            'with_nurse' => $sentToNurse->where('queue_status', VisitQueueStatus::NurseAction)->count(),
            'completed_today' => $sentToNurse->where('queue_status', VisitQueueStatus::Completed)->count(),
        ];

        return view('doctor.dashboard', compact('selectedDate', 'waitingPatients', 'sentToNurse', 'stats'));
    }

    public function consult(PatientVisit $visit): View
    {
        if ($visit->queue_status === VisitQueueStatus::SentToDoctor || $visit->queue_status === VisitQueueStatus::Waiting) {
            $visit->update(['queue_status' => VisitQueueStatus::InConsultation]);
        }

        $visit->load(['doctor', 'nurse', 'service', 'prescriptions', 'user']);
        $previousVisits = $this->visitService->getPreviousVisits($visit);
        $services = Service::query()->active()->orderBy('title')->get();
        $clinicMedicines = PharmacyMedicine::query()->where('is_active', true)->orderBy('name')->get();

        return view('doctor.consult', compact('visit', 'previousVisits', 'services', 'clinicMedicines'));
    }

    public function sendToNurse(Request $request, PatientVisit $visit): RedirectResponse
    {
        $validated = $request->validate([
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'chief_complaint' => ['nullable', 'string', 'max:2000'],
            'diagnosis' => ['required', 'string', 'max:2000'],
            'doctor_notes' => ['nullable', 'string', 'max:2000'],
            'nurse_instructions' => ['nullable', 'string', 'max:2000'],
            'follow_up_date' => ['nullable', 'date'],
            'consultation_fee' => ['required', 'numeric', 'min:0'],
            'injection_fee' => ['nullable', 'numeric', 'min:0'],
            'medicine_fee' => ['nullable', 'numeric', 'min:0'],
            'treatment_fee' => ['nullable', 'numeric', 'min:0'],
            'prescriptions' => ['nullable', 'array'],
            'prescriptions.*.medicine_name' => ['nullable', 'string', 'max:180'],
            'prescriptions.*.medicine_type' => ['nullable', 'string', 'max:30'],
            'prescriptions.*.dosage' => ['nullable', 'string', 'max:40'],
            'prescriptions.*.timing' => ['nullable', 'string', 'max:40'],
            'prescriptions.*.duration' => ['nullable', 'string', 'max:40'],
            'prescriptions.*.quantity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'prescriptions.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'prescriptions.*.instructions' => ['nullable', 'string', 'max:255'],
        ]);

        $doctorProfile = $request->user()?->doctorProfile;
        if ($doctorProfile && ! $visit->doctor_id) {
            $validated['doctor_id'] = $doctorProfile->id;
        }
        $validated['queue_status'] = VisitQueueStatus::NurseAction->value;

        $updated = $this->visitService->doctorConsultAndSendToNurse(
            $visit,
            $validated,
            $validated['prescriptions'] ?? []
        );

        return redirect()
            ->route('doctor.dashboard')
            ->with('success', "Sent Token #{$updated->token_number} ({$updated->patient_name}) to Nurse with injection & tablet instructions!");
    }

    public function pollQueue(): JsonResponse
    {
        $waiting = PatientVisit::query()
            ->whereIn('queue_status', [VisitQueueStatus::SentToDoctor->value, VisitQueueStatus::InConsultation->value])
            ->orderBy('token_number')
            ->get(['id', 'token_number', 'patient_name', 'weight_kg', 'blood_pressure', 'queue_status']);

        return response()->json([
            'count' => $waiting->count(),
            'patients' => $waiting,
        ]);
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

        return view('doctor.history', compact('visits'));
    }

    public function appointments(): View
    {
        $appointments = Appointment::query()
            ->with(['doctor', 'service', 'visit'])
            ->whereDate('appointment_date', '>=', now()->toDateString())
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->paginate(15);

        return view('doctor.appointments', compact('appointments'));
    }

    public function staff(): View
    {
        $doctors = Doctor::query()->active()->orderBy('name')->get();
        $nurses = Nurse::query()->active()->orderBy('name')->get();

        return view('clinic.staff', [
            'doctors' => $doctors,
            'nurses' => $nurses,
            'panelLayout' => 'layouts.panel',
            'panelRole' => 'doctor',
        ]);
    }

    public function print(PatientVisit $visit): View
    {
        $visit->load(['doctor', 'nurse', 'service', 'prescriptions']);

        return view('visits.print', compact('visit'));
    }
}
