<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesPublicUploads;
use App\Http\Controllers\Controller;
use App\Models\GalleryItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    use HandlesPublicUploads;

    public function index(Request $request): View
    {
        $query = GalleryItem::query();

        if ($category = trim((string) $request->input('category'))) {
            $query->where('category', $category);
        }

        $items = $query->ordered()->paginate(16)->withQueryString();
        $categories = GalleryItem::query()->whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category');

        return view('admin.gallery.index', compact('items', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:100'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'caption' => ['nullable', 'string', 'max:500'],
            'alt_text' => ['nullable', 'string', 'max:180'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $imagePath = $this->replacePublicImage($request->file('image'), null, 'gallery', 1600);

        GalleryItem::query()->create([
            'title' => trim($validated['title']),
            'category' => trim((string) ($validated['category'] ?? '')) ?: 'Clinic Interior',
            'image' => (string) $imagePath,
            'caption' => trim((string) ($validated['caption'] ?? '')) ?: null,
            'alt_text' => trim((string) ($validated['alt_text'] ?? $validated['title'])),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return back()->with('success', 'Gallery image uploaded successfully.');
    }

    public function update(Request $request, GalleryItem $galleryItem): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'max:100'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'caption' => ['nullable', 'string', 'max:500'],
            'alt_text' => ['nullable', 'string', 'max:180'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $imagePath = $this->replacePublicImage($request->file('image'), $galleryItem->image, 'gallery', 1600) ?? $galleryItem->image;

        $galleryItem->update([
            'title' => trim($validated['title']),
            'category' => trim((string) ($validated['category'] ?? '')) ?: 'Clinic Interior',
            'image' => $imagePath,
            'caption' => trim((string) ($validated['caption'] ?? '')) ?: null,
            'alt_text' => trim((string) ($validated['alt_text'] ?? $validated['title'])),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Gallery item updated.');
    }

    public function toggleStatus(GalleryItem $galleryItem): RedirectResponse
    {
        $galleryItem->update(['is_active' => ! $galleryItem->is_active]);

        return back()->with('success', 'Gallery item visibility updated.');
    }

    public function destroy(GalleryItem $galleryItem): RedirectResponse
    {
        $this->deletePublicImage($galleryItem->image);
        $galleryItem->delete();

        return back()->with('success', 'Gallery item deleted.');
    }
}
