<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $query = GalleryItem::query()->active();

        if ($category = trim((string) $request->input('category'))) {
            $query->where('category', $category);
        }

        $items = $query->ordered()->paginate(12)->withQueryString();
        $categories = GalleryItem::query()
            ->active()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('gallery.index', compact('items', 'categories'));
    }
}
