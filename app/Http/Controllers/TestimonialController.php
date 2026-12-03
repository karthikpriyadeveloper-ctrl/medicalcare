<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use Illuminate\View\View;

class TestimonialController extends Controller
{
    public function index(): View
    {
        $testimonials = Testimonial::query()
            ->active()
            ->ordered()
            ->paginate(12);

        $averageRating = round((float) (Testimonial::query()->active()->avg('rating') ?? 5.0), 1);
        $totalCount = Testimonial::query()->active()->count();

        return view('testimonials.index', compact('testimonials', 'averageRating', 'totalCount'));
    }
}
