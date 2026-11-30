<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Models\Doctor;
use App\Models\Nurse;
use App\Models\Product;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $services = Service::query()
            ->active()
            ->orderByDesc('is_featured')
            ->limit(6)
            ->get();

        $doctors = Doctor::query()
            ->active()
            ->orderByDesc('is_featured')
            ->limit(4)
            ->get();

        $nurses = Nurse::query()
            ->active()
            ->orderBy('name')
            ->limit(4)
            ->get();

        $products = Product::query()
            ->with('category')
            ->where('status', ProductStatus::Active)
            ->orderByDesc('is_featured')
            ->limit(4)
            ->get();

        $testimonials = Testimonial::query()
            ->active()
            ->orderByDesc('is_featured')
            ->limit(4)
            ->get();

        return view('pages.home', compact('services', 'doctors', 'nurses', 'products', 'testimonials'));
    }
}
