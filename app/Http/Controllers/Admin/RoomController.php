<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicBed;
use App\Models\ClinicRoom;
use App\Models\Department;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(): View
    {
        $rooms = ClinicRoom::query()->with(['department', 'beds.patient'])->orderBy('room_number')->paginate(12);

        $assignedDeptIds = $rooms->pluck('department_id')->filter()->unique()->all();
        $departments = Department::query()
            ->where(function ($query) use ($assignedDeptIds): void {
                $query->where('is_active', true);
                if ($assignedDeptIds !== []) {
                    $query->orWhereIn('id', $assignedDeptIds);
                }
            })
            ->orderBy('name')
            ->get();

        $assignedPatientIds = $rooms->flatMap(fn (ClinicRoom $room) => $room->beds->pluck('patient_id'))->filter()->unique()->all();
        $patients = Patient::query()
            ->select(['id', 'name', 'patient_code'])
            ->where(function ($query) use ($assignedPatientIds): void {
                $query->where('is_active', true);
                if ($assignedPatientIds !== []) {
                    $query->orWhereIn('id', $assignedPatientIds);
                }
            })
            ->orderBy('name')
            ->limit(500)
            ->get();

        $bedAgg = ClinicBed::query()
            ->selectRaw("
                COUNT(*) AS total_beds,
                COALESCE(SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END), 0) AS available_beds,
                COALESCE(SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END), 0) AS occupied_beds
            ")
            ->first();

        $stats = [
            'total_rooms' => $rooms->total(),
            'total_beds' => (int) ($bedAgg->total_beds ?? 0),
            'available_beds' => (int) ($bedAgg->available_beds ?? 0),
            'occupied_beds' => (int) ($bedAgg->occupied_beds ?? 0),
        ];

        return view('admin.rooms.index', compact('rooms', 'departments', 'patients', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'room_number' => strtoupper(trim((string) $request->input('room_number'))),
        ]);

        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:24', 'unique:clinic_rooms,room_number'],
            'name' => ['required', 'string', 'max:120'],
            'room_type' => ['required', 'string', Rule::in(array_keys(ClinicRoom::ROOM_TYPES))],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'floor' => ['nullable', 'string', 'max:40'],
            'bed_capacity' => ['required', 'integer', 'min:0', 'max:100'],
            'daily_charge' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string', Rule::in(array_keys(ClinicRoom::STATUSES))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $room = DB::transaction(function () use ($request, $validated): ClinicRoom {
            $room = ClinicRoom::query()->create(array_merge($validated, [
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            ]));

            // Automatically create initial beds matching bed_capacity when requested
            if ($request->boolean('auto_create_beds', true) && $room->bed_capacity > 0) {
                for ($i = 1; $i <= $room->bed_capacity; $i++) {
                    ClinicBed::query()->create([
                        'clinic_room_id' => $room->id,
                        'bed_number' => substr($room->room_number.'-B'.$i, 0, 30),
                        'status' => 'available',
                    ]);
                }
            }

            return $room;
        });

        return back()->with('success', "Room {$room->room_number} ({$room->name}) added.");
    }

    public function update(Request $request, ClinicRoom $room): RedirectResponse
    {
        $request->merge([
            'room_number' => strtoupper(trim((string) $request->input('room_number'))),
        ]);

        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:24', Rule::unique('clinic_rooms', 'room_number')->ignore($room->id)],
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
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $room->is_active,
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
        $request->merge([
            'bed_number' => strtoupper(trim((string) $request->input('bed_number'))),
        ]);

        $validated = $request->validate([
            'bed_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('clinic_beds', 'bed_number')->where('clinic_room_id', $room->id),
            ],
            'status' => ['required', 'string', Rule::in(array_keys(ClinicBed::STATUSES))],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        ClinicBed::query()->create([
            'clinic_room_id' => $room->id,
            'bed_number' => $validated['bed_number'],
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

        $patientId = $validated['patient_id'] ?? null;
        $status = $validated['status'];

        if ($patientId !== null && $status === 'available') {
            $status = 'occupied';
        }

        $isOccupied = $status === 'occupied';
        $bed->update([
            'status' => $status,
            'patient_id' => $isOccupied ? $patientId : null,
            'admitted_at' => $isOccupied ? ($bed->admitted_at ?? now()) : null,
            'notes' => $validated['notes'] ?? $bed->notes,
        ]);

        return back()->with('success', "Bed {$bed->bed_number} updated.");
    }

    public function destroyBed(ClinicBed $bed): RedirectResponse
    {
        if ($bed->status === 'occupied' && $bed->patient_id !== null) {
            return back()->with('error', "Cannot remove Bed {$bed->bed_number} while a patient is assigned. Discharge or mark it available first.");
        }

        $number = $bed->bed_number;
        $bed->delete();

        return back()->with('success', "Bed {$number} removed.");
    }
}
