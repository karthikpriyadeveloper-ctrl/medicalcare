<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Mail\AppointmentStatusMail;
use App\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Appointment::query()->with('doctor:id,name,specialization');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('appointment_number', 'like', "%{$search}%")
                    ->orWhere('patient_name', 'like', "%{$search}%")
                    ->orWhere('patient_email', 'like', "%{$search}%")
                    ->orWhere('patient_phone', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($date = $request->input('date')) {
            $query->whereDate('appointment_date', $date);
        }

        $appointments = $query->latest()->paginate(15)->withQueryString();

        return view('admin.appointments.index', compact('appointments'));
    }

    public function updateStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(AppointmentStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $appointment->update([
            'status' => AppointmentStatus::from($validated['status']),
            'notes' => array_key_exists('notes', $validated) ? $validated['notes'] : $appointment->notes,
        ]);

        if (filled($appointment->patient_email)) {
            try {
                Mail::to($appointment->patient_email)->send(new AppointmentStatusMail($appointment->fresh('doctor'), false));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', "Appointment request {$appointment->appointment_number} updated.");
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        $appointment->delete();

        return back()->with('success', 'Appointment request deleted.');
    }
}
