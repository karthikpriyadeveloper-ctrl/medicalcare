<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Doctor;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoctorController extends Controller
{
    public function index(Request $request): View
    {
        $query = Doctor::query()
            ->active()
            ->with('department:id,name,slug');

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

        if ($departmentId = $request->integer('department_id')) {
            $query->where('department_id', $departmentId);
        }

        $doctors = $query->ordered()->paginate(9)->withQueryString();
        $specializations = Doctor::query()->active()->distinct()->orderBy('specialization')->pluck('specialization');
        $departments = Department::query()->active()->ordered()->get(['id', 'name']);

        return view('doctors.index', compact('doctors', 'specializations', 'departments'));
    }

    public function show(Doctor $doctor): View
    {
        abort_unless($doctor->is_active, 404);

        $doctor->load('department:id,name,slug');

        $relatedDoctors = Doctor::query()
            ->active()
            ->with('department:id,name,slug')
            ->where('id', '!=', $doctor->id)
            ->where(function ($query) use ($doctor): void {
                $query->where('specialization', $doctor->specialization);
                if ($doctor->department_id !== null) {
                    $query->orWhere('department_id', $doctor->department_id);
                }
            })
            ->ordered()
            ->limit(3)
            ->get();

        return view('doctors.show', compact('doctor', 'relatedDoctors'));
    }
}
