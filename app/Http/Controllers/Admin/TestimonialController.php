<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesPublicUploads;
use App\Http\Controllers\Controller;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    use HandlesPublicUploads;

    public function index(): View
    {
        $testimonials = Testimonial::query()->ordered()->paginate(12);

        return view('admin.testimonials.index', compact('testimonials'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'patient_name' => ['required', 'string', 'max:120'],
            'patient_title' => ['nullable', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'message' => ['required', 'string', 'max:1500'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $avatarPath = $this->replacePublicImage($request->file('avatar'), null, 'testimonials', 400);

        Testimonial::query()->create([
            'patient_name' => trim($validated['patient_name']),
            'patient_title' => trim((string) ($validated['patient_title'] ?? '')) ?: null,
            'rating' => (int) $validated['rating'],
            'message' => trim($validated['message']),
            'avatar' => $avatarPath,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->has('is_featured') ? $request->boolean('is_featured') : true,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return back()->with('success', 'Testimonial added.');
    }

    public function update(Request $request, Testimonial $testimonial): RedirectResponse
    {
        $validated = $request->validate([
            'patient_name' => ['required', 'string', 'max:120'],
            'patient_title' => ['nullable', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'message' => ['required', 'string', 'max:1500'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $avatarPath = $testimonial->avatar;
        if ($request->hasFile('avatar')) {
            $avatarPath = $this->replacePublicImage($request->file('avatar'), $testimonial->avatar, 'testimonials', 400);
        } elseif ($request->boolean('remove_avatar')) {
            $this->deletePublicImage($testimonial->avatar);
            $avatarPath = null;
        }

        $testimonial->update([
            'patient_name' => trim($validated['patient_name']),
            'patient_title' => trim((string) ($validated['patient_title'] ?? '')) ?: null,
            'rating' => (int) $validated['rating'],
            'message' => trim($validated['message']),
            'avatar' => $avatarPath,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Testimonial updated.');
    }

    public function toggleStatus(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->update(['is_active' => ! $testimonial->is_active]);

        return back()->with('success', 'Testimonial status updated.');
    }

    public function destroy(Testimonial $testimonial): RedirectResponse
    {
        $this->deletePublicImage($testimonial->avatar);
        $testimonial->delete();

        return back()->with('success', 'Testimonial removed.');
    }
}
