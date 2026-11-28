<?php

namespace App\Http\Controllers\Patient;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = $request->user()->appointments()->with('doctor');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $appointments = $query->latest('appointment_date')->latest('appointment_time')->paginate(10)->withQueryString();

        return view('patient.appointments', compact('appointments'));
    }

    public function cancel(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('cancel', $appointment);

        $appointment->update(['status' => AppointmentStatus::Cancelled]);

        return back()->with('success', "Appointment {$appointment->appointment_number} has been cancelled.");
    }
}
