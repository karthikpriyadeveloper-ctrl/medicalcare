<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesPublicUploads;
use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    use HandlesPublicUploads;

    public function index(): View
    {
        $departments = Department::query()
            ->withCount(['doctors', 'specializations'])
            ->ordered()
            ->paginate(15);

        return view('admin.departments.index', compact('departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $name = trim((string) $request->input('name'));
        $code = strtoupper(trim((string) $request->input('code')));
        if ($code === '' && $name !== '') {
            $code = strtoupper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', $name) ?: 'DEPT', 0, 6));
            $suffix = 1;
            $baseCode = $code;
            while (Department::query()->where('code', $code)->exists()) {
                $code = $baseCode.$suffix++;
            }
        }

        $request->merge(['code' => $code, 'name' => $name]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:120', 'unique:departments,name'],
            'specialization' => ['nullable', 'string', 'max:120'],
            'icon' => ['nullable', 'string', 'max:80'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'description' => ['nullable', 'string', 'max:1500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $imagePath = $this->replacePublicImage($request->file('image'), null, 'departments', 1000);

        Department::query()->create([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug($validated['name']),
            'specialization' => $validated['specialization'] ?? null,
            'icon' => trim((string) ($validated['icon'] ?? 'bi-hospital')) ?: 'bi-hospital',
            'image' => $imagePath,
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return back()->with('success', 'Department added successfully.');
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
            'icon' => ['nullable', 'string', 'max:80'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_image' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:1500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $imagePath = $department->image;
        if ($request->hasFile('image')) {
            $imagePath = $this->replacePublicImage($request->file('image'), $department->image, 'departments', 1000);
        } elseif ($request->boolean('remove_image')) {
            $this->deletePublicImage($department->image);
            $imagePath = null;
        }

        $department->update([
            'code' => $validated['code'],
            'name' => $validated['name'],
            'slug' => $department->name !== $validated['name'] ? $this->uniqueSlug($validated['name'], $department->id) : ($department->slug ?: $this->uniqueSlug($validated['name'], $department->id)),
            'specialization' => $validated['specialization'] ?? null,
            'icon' => trim((string) ($validated['icon'] ?? 'bi-hospital')) ?: 'bi-hospital',
            'image' => $imagePath,
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', "Department {$department->name} updated.");
    }

    public function toggleStatus(Department $department): RedirectResponse
    {
        $department->update(['is_active' => ! $department->is_active]);

        return back()->with('success', "Department {$department->name} is now ".($department->is_active ? 'active' : 'hidden').'.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        $name = $department->name;
        $this->deletePublicImage($department->image);
        $department->delete();

        return back()->with('success', "Department {$name} removed.");
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'department';
        $slug = $base;
        $counter = 1;

        while (Department::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
