<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesPublicUploads;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Service;
use App\Models\Specialization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ServiceController extends Controller
{
    use HandlesPublicUploads;

    public function index(Request $request): View
    {
        $query = Service::query();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%");
            });
        }

        $services = $query->ordered()->paginate(12)->withQueryString();

        return view('admin.services.index', compact('services'));
    }

    public function create(): View
    {
        return view('admin.services.form', array_merge([
            'service' => new Service(['is_active' => true, 'sort_order' => 0, 'icon' => 'bi-heart-pulse']),
        ], $this->departmentOptions()));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateService($request);
        $imagePath = $this->replacePublicImage($request->file('image'), null, 'services', 1000);

        Service::query()->create(array_merge($validated, [
            'slug' => $this->uniqueSlug($validated['title']),
            'image' => $imagePath,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]));

        return redirect()->route('admin.services.index')->with('success', 'Medical service added.');
    }

    public function edit(Service $service): View
    {
        return view('admin.services.form', array_merge(
            compact('service'),
            $this->departmentOptions()
        ));
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $validated = $this->validateService($request);
        $imagePath = $service->image;

        if ($request->hasFile('image')) {
            $imagePath = $this->replacePublicImage($request->file('image'), $service->image, 'services', 1000);
        } elseif ($request->boolean('remove_image')) {
            $this->deletePublicImage($service->image);
            $imagePath = null;
        }

        $service->update(array_merge($validated, [
            'slug' => $service->title !== $validated['title'] ? $this->uniqueSlug($validated['title'], $service->id) : $service->slug,
            'image' => $imagePath,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]));

        return redirect()->route('admin.services.index')->with('success', 'Medical service updated.');
    }

    public function toggleStatus(Service $service): RedirectResponse
    {
        $service->update(['is_active' => ! $service->is_active]);

        return back()->with('success', "Service {$service->title} status updated.");
    }

    public function destroy(Service $service): RedirectResponse
    {
        $this->deletePublicImage($service->image);
        $service->delete();

        return redirect()->route('admin.services.index')->with('success', 'Medical service deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateService(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'icon' => ['nullable', 'string', 'max:80'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_image' => ['nullable', 'boolean'],
            'department' => ['nullable', 'string', 'max:120'],
            'short_description' => ['required', 'string', 'max:500'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'duration' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
    }

    /**
     * @return array{departments: Collection<int, Department>, specializations: Collection<int, Specialization>}
     */
    private function departmentOptions(): array
    {
        $departments = Department::query()->active()->ordered()->get();
        $specializations = Specialization::query()->active()->ordered()->get();

        return compact('departments', 'specializations');
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'service';
        $slug = $base;
        $i = 1;

        while (Service::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
