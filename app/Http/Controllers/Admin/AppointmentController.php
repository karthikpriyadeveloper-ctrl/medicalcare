<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Mail\AppointmentStatusMail;
use App\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $query = Appointment::query()->with(['doctor', 'user']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('appointment_number', 'like', "%{$search}%")
                    ->orWhere('patient_name', 'like', "%{$search}%")
                    ->orWhere('patient_email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($date = $request->input('date')) {
            $query->whereDate('appointment_date', $date);
        }

        $appointments = $query->latest('appointment_date')->latest('appointment_time')->paginate(12)->withQueryString();

        return view('admin.appointments.index', compact('appointments'));
    }

    public function updateStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(AppointmentStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $newStatus = AppointmentStatus::from($validated['status']);

        $hasConflict = DB::transaction(function () use ($appointment, $newStatus, $validated): bool {
            if ($appointment->status === AppointmentStatus::Cancelled && $newStatus !== AppointmentStatus::Cancelled) {
                $conflict = Appointment::query()
                    ->where('doctor_id', $appointment->doctor_id)
                    ->whereDate('appointment_date', $appointment->appointment_date->toDateString())
                    ->where('appointment_time', $appointment->appointment_time)
                    ->where('id', '!=', $appointment->id)
                    ->where('status', '!=', AppointmentStatus::Cancelled->value)
                    ->lockForUpdate()
                    ->exists();

                if ($conflict) {
                    return true;
                }
            }

            $appointment->update([
                'status' => $newStatus,
                'notes' => array_key_exists('notes', $validated) ? $validated['notes'] : $appointment->notes,
            ]);

            return false;
        });

        if ($hasConflict) {
            return back()->with('error', 'Cannot reactivate this cancelled appointment because another patient has already booked that time slot.');
        }

        try {
            Mail::to($appointment->patient_email)->send(new AppointmentStatusMail($appointment->fresh('doctor'), false));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', "Appointment {$appointment->appointment_number} updated.");
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        $appointment->delete();

        return back()->with('success', 'Appointment deleted.');
    }
}
