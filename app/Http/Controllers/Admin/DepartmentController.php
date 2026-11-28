<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Doctor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::query()->with('headDoctor')->withCount(['doctors', 'rooms'])->orderBy('name')->paginate(15);
        $doctors = Doctor::query()->active()->orderBy('name')->get();

        return view('admin.departments.index', compact('departments', 'doctors'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:120', 'unique:departments,name'],
            'specialization' => ['nullable', 'string', 'max:120'],
            'head_doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        Department::query()->create(array_merge($validated, [
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => $request->boolean('is_active', true),
        ]));

        return back()->with('success', 'Department added successfully.');
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('departments', 'code')->ignore($department->id)],
            'name' => ['required', 'string', 'max:120', Rule::unique('departments', 'name')->ignore($department->id)],
            'specialization' => ['nullable', 'string', 'max:120'],
            'head_doctor_id' => ['nullable', 'integer', 'exists:doctors,id'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $department->update(array_merge($validated, [
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => $request->boolean('is_active', true),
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
