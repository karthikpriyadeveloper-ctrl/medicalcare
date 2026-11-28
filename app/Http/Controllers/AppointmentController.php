<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAppointmentRequest;
use App\Mail\AppointmentStatusMail;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Service;
use App\Services\AppointmentService;
use Illuminate\Http\JsonResponse;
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
        $doctors = Doctor::query()->active()->orderBy('name')->get();
        $services = Service::query()->active()->orderByDesc('is_featured')->orderBy('title')->get();
        $specializations = $doctors->pluck('specialization')->unique()->sort()->values();

        $selectedDoctorId = $request->integer('doctor_id') ?: null;
        $selectedServiceId = $request->integer('service_id') ?: null;
        $selectedSpecialization = $request->string('specialization')->toString();

        if ($selectedServiceId) {
            $selectedService = $services->firstWhere('id', $selectedServiceId);
            if ($selectedService && $selectedService->department && $selectedSpecialization === '') {
                $selectedSpecialization = $selectedService->department;
            }
        }

        if ($selectedDoctorId) {
            $selectedDoctor = $doctors->firstWhere('id', $selectedDoctorId);
            if ($selectedDoctor) {
                $selectedSpecialization = $selectedDoctor->specialization;
            }
        }

        return view('appointments.create', compact(
            'doctors',
            'services',
            'specializations',
            'selectedDoctorId',
            'selectedServiceId',
            'selectedSpecialization'
        ));
    }

    public function slots(Request $request): JsonResponse
    {
        $request->validate([
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'date' => ['required', 'date'],
        ]);

        $doctor = Doctor::query()->active()->findOrFail($request->integer('doctor_id'));
        $slots = $this->appointmentService->getSlotsForDate($doctor, $request->string('date')->toString());

        return response()->json([
            'doctor' => $doctor->name,
            'specialization' => $doctor->specialization,
            'fee' => $doctor->consultation_fee,
            'slots' => $slots,
        ]);
    }

    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        $doctor = Doctor::query()->active()->findOrFail($request->integer('doctor_id'));

        try {
            $appointment = $this->appointmentService->bookAppointment(
                $doctor,
                $request->validated(),
                $request->user()?->id
            );
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['appointment_time' => $e->getMessage()]);
        }

        $request->session()->put('last_appointment_number', $appointment->appointment_number);

        try {
            Mail::to($appointment->patient_email)->send(new AppointmentStatusMail($appointment->load('doctor'), true));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()
            ->route('appointments.confirmation', $appointment->appointment_number)
            ->with('success', 'Your appointment has been booked successfully!');
    }

    public function confirmation(Request $request, string $appointmentNumber): View
    {
        $appointment = Appointment::query()
            ->with('doctor')
            ->where('appointment_number', $appointmentNumber)
            ->firstOrFail();

        $isAuthorized = ($request->user()?->isAdmin())
            || ($request->user() && $appointment->user_id === $request->user()->id)
            || ($request->session()->get('last_appointment_number') === $appointment->appointment_number);

        abort_unless($isAuthorized, 403);

        return view('appointments.confirmation', compact('appointment'));
    }
}
