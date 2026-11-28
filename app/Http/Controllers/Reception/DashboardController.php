<?php

namespace App\Http\Controllers\Reception;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\Service;
use App\Services\ClinicVisitService;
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

        $todayAppointments = Appointment::query()
            ->with(['doctor', 'service', 'visit'])
            ->whereDate('appointment_date', $selectedDate)
            ->orderBy('appointment_time')
            ->get();

        $todayVisits = PatientVisit::query()
            ->with(['doctor', 'nurse', 'patient'])
            ->whereDate('visit_date', $selectedDate)
            ->orderBy('token_number')
            ->get();

        $recentPatients = Patient::query()->latest()->limit(8)->get();
        $doctors = Doctor::query()->active()->orderBy('name')->get();
        $services = Service::query()->active()->orderBy('title')->get();

        $stats = [
            'today_appointments' => $todayAppointments->count(),
            'pending_checkins' => $todayAppointments->filter(fn (Appointment $a): bool => ! $a->visit && in_array($a->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true))->count(),
            'today_tokens' => $todayVisits->count(),
            'total_patients' => Patient::query()->count(),
        ];

        return view('reception.dashboard', compact(
            'selectedDate',
            'todayAppointments',
            'todayVisits',
            'recentPatients',
            'doctors',
            'services',
            'stats'
        ));
    }

    public function registerWalkIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'patient_name' => ['required', 'string', 'max:120'],
            'patient_phone' => ['required', 'string', 'max:30'],
            'patient_age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'patient_gender' => ['nullable', 'in:Male,Female,Other'],
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'chief_complaint' => ['nullable', 'string', 'max:1000'],
        ]);

        $visit = $this->visitService->createWalkInVisit($validated);

        return redirect()
            ->route('reception.dashboard')
            ->with('success', "Walk-in Token #{$visit->token_number} issued for {$visit->patient_name}.");
    }

    public function checkIn(Appointment $appointment): RedirectResponse
    {
        $visit = $this->visitService->checkInAppointment($appointment);

        return redirect()
            ->route('reception.dashboard')
            ->with('success', "Appointment {$appointment->appointment_number} checked in as Token #{$visit->token_number}.");
    }
}
