<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Specialization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SpecializationController extends Controller
{
    public function index(): View
    {
        $specializations = Specialization::query()
            ->with('department')
            ->orderBy('name')
            ->paginate(15);

        $assignedDeptIds = $specializations->pluck('department_id')->filter()->unique()->all();

        $departments = Department::query()
            ->where(function ($query) use ($assignedDeptIds): void {
                $query->where('is_active', true);
                if ($assignedDeptIds !== []) {
                    $query->orWhereIn('id', $assignedDeptIds);
                }
            })
            ->orderBy('name')
            ->get();

        return view('admin.specializations.index', compact('specializations', 'departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:specializations,name'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        Specialization::query()->create(array_merge($validated, [
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]));

        return back()->with('success', 'Specialization added successfully.');
    }

    public function update(Request $request, Specialization $specialization): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('specializations', 'name')->ignore($specialization->id)],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $specialization->update(array_merge($validated, [
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : false,
        ]));

        return back()->with('success', "Specialization {$specialization->name} updated.");
    }

    public function destroy(Specialization $specialization): RedirectResponse
    {
        $name = $specialization->name;
        $specialization->delete();

        return back()->with('success', "Specialization {$name} removed.");
    }
}
