<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Doctor;
use App\Models\Facility;
use App\Models\GalleryItem;
use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $departments = Department::query()
            ->active()
            ->withCount(['doctors' => fn ($q) => $q->where('is_active', true)])
            ->ordered()
            ->limit(6)
            ->get();

        $services = Service::query()
            ->active()
            ->ordered()
            ->limit(6)
            ->get();

        $doctors = Doctor::query()
            ->active()
            ->with('department:id,name,slug')
            ->ordered()
            ->limit(4)
            ->get();

        $facilities = Facility::query()
            ->active()
            ->ordered()
            ->limit(4)
            ->get();

        $galleryItems = GalleryItem::query()
            ->active()
            ->ordered()
            ->limit(6)
            ->get();

        $testimonials = Testimonial::query()
            ->active()
            ->ordered()
            ->limit(4)
            ->get();

        return view('pages.home', compact(
            'departments',
            'services',
            'doctors',
            'facilities',
            'galleryItems',
            'testimonials'
        ));
    }
}
