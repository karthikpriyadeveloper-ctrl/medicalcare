<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAppointmentRequest;
use App\Mail\AppointmentStatusMail;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Service;
use App\Services\AppointmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use InvalidArgumentException;

class AppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentService $appointmentService,
    ) {}

    public function create(Request $request): View
    {
        $doctors = Doctor::query()
            ->active()
            ->with('department:id,name')
            ->ordered()
            ->get();

        $services = Service::query()->active()->ordered()->get(['id', 'title', 'department']);
        $timeOptions = AppointmentService::defaultTimeOptions();
        $selectedDoctorId = $request->integer('doctor_id') ?: null;
        $selectedServiceId = $request->integer('service_id') ?: null;

        return view('appointments.create', compact(
            'doctors',
            'services',
            'timeOptions',
            'selectedDoctorId',
            'selectedServiceId'
        ));
    }

    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        $doctor = Doctor::query()->active()->findOrFail($request->integer('doctor_id'));

        try {
            $appointment = $this->appointmentService->createRequest($doctor, $request->validated());
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['doctor_id' => $e->getMessage()]);
        }

        $request->session()->put('last_appointment_number', $appointment->appointment_number);

        if (filled($appointment->patient_email)) {
            try {
                Mail::to($appointment->patient_email)->send(new AppointmentStatusMail($appointment->load('doctor'), true));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()
            ->route('appointments.confirmation', $appointment->appointment_number)
            ->with('success', 'Your appointment request has been submitted! Our clinic team will confirm shortly.');
    }

    public function confirmation(Request $request, string $appointmentNumber): View
    {
        $appointment = Appointment::query()
            ->with('doctor:id,name,qualification,specialization,available_time')
            ->where('appointment_number', $appointmentNumber)
            ->firstOrFail();

        $isAuthorized = ($request->user()?->canAccessAdminPanel() === true)
            || ($request->session()->get('last_appointment_number') === $appointment->appointment_number);

        abort_unless($isAuthorized, 403);

        return view('appointments.confirmation', compact('appointment'));
    }
}
