<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Doctor;
use App\Models\Facility;
use App\Models\Service;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        $doctorCount = Doctor::query()->active()->count();
        $departmentCount = Department::query()->active()->count();
        $serviceCount = Service::query()->active()->count();
        $facilityCount = Facility::query()->active()->count();

        return view('pages.about', compact(
            'doctorCount',
            'departmentCount',
            'serviceCount',
            'facilityCount'
        ));
    }

    public function privacy(): View
    {
        return view('pages.privacy');
    }

    public function terms(): View
    {
        return view('pages.terms');
    }
}
