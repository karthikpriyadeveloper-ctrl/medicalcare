<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function index(Request $request): View
    {
        $query = Facility::query()->active();

        if ($category = trim((string) $request->input('category'))) {
            $query->where('category', $category);
        }

        $facilities = $query->ordered()->get();
        $categories = Facility::query()
            ->active()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('facilities.index', compact('facilities', 'categories'));
    }
}
