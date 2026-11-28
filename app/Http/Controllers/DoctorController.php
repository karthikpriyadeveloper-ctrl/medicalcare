<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Nurse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoctorController extends Controller
{
    public function index(Request $request): View
    {
        $query = Doctor::query()->active();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('qualification', 'like', "%{$search}%")
                    ->orWhere('specialization', 'like', "%{$search}%");
            });
        }

        if ($specialization = trim((string) $request->input('specialization'))) {
            $query->where('specialization', $specialization);
        }

        $doctors = $query->orderByDesc('is_featured')->orderBy('name')->paginate(9)->withQueryString();
        $specializations = Doctor::query()->active()->distinct()->orderBy('specialization')->pluck('specialization');
        $nurses = Nurse::query()->active()->orderBy('name')->get();

        return view('doctors.index', compact('doctors', 'specializations', 'nurses'));
    }

    public function show(Doctor $doctor): View
    {
        abort_unless($doctor->is_active, 404);

        $doctor->load(['schedules' => fn ($q) => $q->where('is_active', true)]);
        $relatedDoctors = Doctor::query()
            ->active()
            ->where('id', '!=', $doctor->id)
            ->where('specialization', $doctor->specialization)
            ->limit(3)
            ->get();

        return view('doctors.show', compact('doctor', 'relatedDoctors'));
    }
}
