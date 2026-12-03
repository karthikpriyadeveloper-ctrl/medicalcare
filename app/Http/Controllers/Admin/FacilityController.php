<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesPublicUploads;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FacilityController extends Controller
{
    use HandlesPublicUploads;

    public function index(Request $request): View
    {
        $query = Facility::query();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $facilities = $query->ordered()->paginate(12)->withQueryString();

        return view('admin.facilities.index', compact('facilities'));
    }

    public function create(): View
    {
        return view('admin.facilities.form', [
            'facility' => new Facility(['is_active' => true, 'sort_order' => 0, 'icon' => 'bi-hospital']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateFacility($request);
        $imagePath = $this->replacePublicImage($request->file('image'), null, 'facilities', 1200);

        Facility::query()->create([
            'title' => trim($validated['title']),
            'slug' => $this->uniqueSlug($validated['title']),
            'category' => trim((string) ($validated['category'] ?? '')) ?: null,
            'icon' => trim((string) ($validated['icon'] ?? 'bi-hospital')) ?: 'bi-hospital',
            'image' => $imagePath,
            'short_description' => trim($validated['short_description']),
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
            'availability_info' => trim((string) ($validated['availability_info'] ?? '')) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()->route('admin.facilities.index')->with('success', 'Facility added successfully.');
    }

    public function edit(Facility $facility): View
    {
        return view('admin.facilities.form', compact('facility'));
    }

    public function update(Request $request, Facility $facility): RedirectResponse
    {
        $validated = $this->validateFacility($request);
        $imagePath = $facility->image;

        if ($request->hasFile('image')) {
            $imagePath = $this->replacePublicImage($request->file('image'), $facility->image, 'facilities', 1200);
        } elseif ($request->boolean('remove_image')) {
            $this->deletePublicImage($facility->image);
            $imagePath = null;
        }

        $facility->update([
            'title' => trim($validated['title']),
            'slug' => $facility->title !== trim($validated['title']) ? $this->uniqueSlug($validated['title'], $facility->id) : $facility->slug,
            'category' => trim((string) ($validated['category'] ?? '')) ?: null,
            'icon' => trim((string) ($validated['icon'] ?? 'bi-hospital')) ?: 'bi-hospital',
            'image' => $imagePath,
            'short_description' => trim($validated['short_description']),
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
            'availability_info' => trim((string) ($validated['availability_info'] ?? '')) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.facilities.index')->with('success', 'Facility updated successfully.');
    }

    public function toggleStatus(Facility $facility): RedirectResponse
    {
        $facility->update(['is_active' => ! $facility->is_active]);

        return back()->with('success', "Facility {$facility->title} status updated.");
    }

    public function destroy(Facility $facility): RedirectResponse
    {
        $this->deletePublicImage($facility->image);
        $facility->delete();

        return redirect()->route('admin.facilities.index')->with('success', 'Facility deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateFacility(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:80'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['nullable', 'boolean'],
            'short_description' => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'availability_info' => ['nullable', 'string', 'max:160'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'facility';
        $slug = $base;
        $i = 1;

        while (Facility::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
