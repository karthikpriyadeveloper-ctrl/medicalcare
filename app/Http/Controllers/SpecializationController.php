<?php

namespace App\Http\Controllers;

use App\Models\Specialization;
use Illuminate\View\View;

class SpecializationController extends Controller
{
    public function index(): View
    {
        $specializations = Specialization::query()
            ->active()
            ->with('department:id,name,slug')
            ->ordered()
            ->get();

        return view('specializations.index', compact('specializations'));
    }
}
