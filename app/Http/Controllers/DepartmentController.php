<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Service;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::query()
            ->active()
            ->withCount(['doctors' => fn ($q) => $q->where('is_active', true)])
            ->with(['specializations' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('name')])
            ->ordered()
            ->get();

        return view('departments.index', compact('departments'));
    }

    public function show(Department $department): View
    {
        abort_unless($department->is_active, 404);

        $department->load([
            'doctors' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderByDesc('is_featured')->orderBy('name'),
            'specializations' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('name'),
        ]);

        $services = Service::query()
            ->active()
            ->where('department', $department->name)
            ->ordered()
            ->get();

        return view('departments.show', compact('department', 'services'));
    }
}
