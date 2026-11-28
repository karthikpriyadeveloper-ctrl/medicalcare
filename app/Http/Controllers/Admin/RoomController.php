<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicBed;
use App\Models\ClinicRoom;
use App\Models\Department;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(): View
    {
        $rooms = ClinicRoom::query()->with(['department', 'beds.patient'])->orderBy('room_number')->paginate(12);
        $departments = Department::query()->where('is_active', true)->orderBy('name')->get();
        $patients = Patient::query()->where('is_active', true)->orderBy('name')->limit(100)->get();

        $stats = [
            'total_rooms' => ClinicRoom::query()->count(),
            'total_beds' => ClinicBed::query()->count(),
            'available_beds' => ClinicBed::query()->where('status', 'available')->count(),
            'occupied_beds' => ClinicBed::query()->where('status', 'occupied')->count(),
        ];

        return view('admin.rooms.index', compact('rooms', 'departments', 'patients', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:30', 'unique:clinic_rooms,room_number'],
            'name' => ['required', 'string', 'max:120'],
            'room_type' => ['required', 'string', Rule::in(array_keys(ClinicRoom::ROOM_TYPES))],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'floor' => ['nullable', 'string', 'max:40'],
            'bed_capacity' => ['required', 'integer', 'min:0', 'max:100'],
            'daily_charge' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string', Rule::in(array_keys(ClinicRoom::STATUSES))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $room = ClinicRoom::query()->create(array_merge($validated, [
            'room_number' => strtoupper(trim($validated['room_number'])),
            'is_active' => true,
        ]));

        // Automatically create initial beds matching bed_capacity when requested
        if ($request->boolean('auto_create_beds', true) && $room->bed_capacity > 0) {
            for ($i = 1; $i <= $room->bed_capacity; $i++) {
                ClinicBed::query()->create([
                    'clinic_room_id' => $room->id,
                    'bed_number' => $room->room_number.'-B'.$i,
                    'status' => 'available',
                ]);
            }
        }

        return back()->with('success', "Room {$room->room_number} ({$room->name}) added.");
    }

    public function update(Request $request, ClinicRoom $room): RedirectResponse
    {
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:30', Rule::unique('clinic_rooms', 'room_number')->ignore($room->id)],
            'name' => ['required', 'string', 'max:120'],
            'room_type' => ['required', 'string', Rule::in(array_keys(ClinicRoom::ROOM_TYPES))],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'floor' => ['nullable', 'string', 'max:40'],
            'bed_capacity' => ['required', 'integer', 'min:0', 'max:100'],
            'daily_charge' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string', Rule::in(array_keys(ClinicRoom::STATUSES))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $room->update(array_merge($validated, [
            'room_number' => strtoupper(trim($validated['room_number'])),
            'is_active' => $request->boolean('is_active', true),
        ]));

        return back()->with('success', "Room {$room->room_number} updated.");
    }

    public function destroy(ClinicRoom $room): RedirectResponse
    {
        $number = $room->room_number;
        $room->delete();

        return back()->with('success', "Room {$number} and its beds deleted.");
    }

    public function storeBed(Request $request, ClinicRoom $room): RedirectResponse
    {
        $validated = $request->validate([
            'bed_number' => ['required', 'string', 'max:30'],
            'status' => ['required', 'string', Rule::in(array_keys(ClinicBed::STATUSES))],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        ClinicBed::query()->create([
            'clinic_room_id' => $room->id,
            'bed_number' => strtoupper(trim($validated['bed_number'])),
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', "Bed {$validated['bed_number']} added to Room {$room->room_number}.");
    }

    public function updateBed(Request $request, ClinicBed $bed): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(ClinicBed::STATUSES))],
            'patient_id' => ['nullable', 'integer', 'exists:patients,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $isOccupied = $validated['status'] === 'occupied';
        $bed->update([
            'status' => $validated['status'],
            'patient_id' => $isOccupied ? ($validated['patient_id'] ?? $bed->patient_id) : null,
            'admitted_at' => $isOccupied ? ($bed->admitted_at ?? now()) : null,
            'notes' => $validated['notes'] ?? $bed->notes,
        ]);

        return back()->with('success', "Bed {$bed->bed_number} updated.");
    }

    public function destroyBed(ClinicBed $bed): RedirectResponse
    {
        $number = $bed->bed_number;
        $bed->delete();

        return back()->with('success', "Bed {$number} removed.");
    }
}
