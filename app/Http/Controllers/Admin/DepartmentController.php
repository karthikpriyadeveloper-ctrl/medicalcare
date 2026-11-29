<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Specialization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::query()
            ->with('headDoctor')
            ->withCount(['doctors', 'rooms', 'nurses'])
            ->orderBy('name')
            ->paginate(15);

        $assignedDoctorIds = $departments->pluck('head_doctor_id')->filter()->unique()->all();

        $doctors = Doctor::query()
            ->where(function ($query) use ($assignedDoctorIds): void {
                $query->where('is_active', true);
                if ($assignedDoctorIds !== []) {
                    $query->orWhereIn('id', $assignedDoctorIds);
                }
            })
            ->orderBy('name')
            ->get();

        $specializations = Schema::hasTable('specializations')
            ? Specialization::query()->active()->orderBy('name')->get()
            : collect();

        return view('admin.departments.index', compact('departments', 'doctors', 'specializations'));
    }

    public function heads(): View
    {
        $departments = Department::query()
            ->with('headDoctor')
            ->withCount(['doctors', 'rooms'])
            ->orderBy('name')
            ->get();

        $assignedDoctorIds = $departments->pluck('head_doctor_id')->filter()->unique()->all();

        $doctors = Doctor::query()
            ->with('department')
            ->where(function ($query) use ($assignedDoctorIds): void {
                $query->where('is_active', true);
                if ($assignedDoctorIds !== []) {
                    $query->orWhereIn('id', $assignedDoctorIds);
                }
            })
            ->orderBy('name')
            ->get();

        return view('admin.departments.heads', compact('departments', 'doctors'));
    }

    public function assignHead(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'head_doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
        ]);

        $department->update([
            'head_doctor_id' => $validated['head_doctor_id'] ?? null,
        ]);

        $message = $department->head_doctor_id
            ? "Head Doctor assigned for {$department->name}."
            : "Head Doctor unassigned for {$department->name}.";

        return back()->with('success', $message);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:120', 'unique:departments,name'],
            'specialization' => ['nullable', 'string', 'max:120'],
            'head_doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        Department::query()->create(array_merge($validated, [
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]));

        return back()->with('success', 'Department added successfully. You can now add Doctors and assign a Head Doctor later.');
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('departments', 'code')->ignore($department->id)],
            'name' => ['required', 'string', 'max:120', Rule::unique('departments', 'name')->ignore($department->id)],
            'specialization' => ['nullable', 'string', 'max:120'],
            'head_doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $department->update(array_merge($validated, [
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : false,
        ]));

        return back()->with('success', "Department {$department->name} updated.");
    }

    public function destroy(Department $department): RedirectResponse
    {
        $name = $department->name;
        $department->delete();

        return back()->with('success', "Department {$name} removed.");
    }
}
