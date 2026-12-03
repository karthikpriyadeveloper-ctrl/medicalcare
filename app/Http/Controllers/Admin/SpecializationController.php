<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesPublicUploads;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Specialization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SpecializationController extends Controller
{
    use HandlesPublicUploads;

    public function index(): View
    {
        $specializations = Specialization::query()
            ->with('department:id,name')
            ->ordered()
            ->paginate(15);

        $departments = Department::query()->active()->ordered()->get(['id', 'name']);

        return view('admin.specializations.index', compact('specializations', 'departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:specializations,name'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'icon' => ['nullable', 'string', 'max:80'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $imagePath = $this->replacePublicImage($request->file('image'), null, 'specializations', 900);

        Specialization::query()->create([
            'name' => $validated['name'],
            'department_id' => $validated['department_id'] ?? null,
            'icon' => trim((string) ($validated['icon'] ?? 'bi-heart-pulse')) ?: 'bi-heart-pulse',
            'image' => $imagePath,
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return back()->with('success', 'Specialization added successfully.');
    }

    public function update(Request $request, Specialization $specialization): RedirectResponse
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('specializations', 'name')->ignore($specialization->id)],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'icon' => ['nullable', 'string', 'max:80'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_image' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $imagePath = $specialization->image;
        if ($request->hasFile('image')) {
            $imagePath = $this->replacePublicImage($request->file('image'), $specialization->image, 'specializations', 900);
        } elseif ($request->boolean('remove_image')) {
            $this->deletePublicImage($specialization->image);
            $imagePath = null;
        }

        $specialization->update([
            'name' => $validated['name'],
            'department_id' => $validated['department_id'] ?? null,
            'icon' => trim((string) ($validated['icon'] ?? 'bi-heart-pulse')) ?: 'bi-heart-pulse',
            'image' => $imagePath,
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Specialization {$specialization->name} updated.");
    }

    public function toggleStatus(Specialization $specialization): RedirectResponse
    {
        $specialization->update(['is_active' => ! $specialization->is_active]);

        return back()->with('success', "Specialization {$specialization->name} status updated.");
    }

    public function destroy(Specialization $specialization): RedirectResponse
    {
        $name = $specialization->name;
        $this->deletePublicImage($specialization->image);
        $specialization->delete();

        return back()->with('success', "Specialization {$name} removed.");
    }
}
