<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $query = Service::query()->active();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%");
            });
        }

        if ($department = trim((string) $request->input('department'))) {
            $query->where('department', $department);
        }

        $services = $query->orderByDesc('is_featured')->orderBy('title')->paginate(9)->withQueryString();
        $departments = Service::query()->active()->whereNotNull('department')->distinct()->orderBy('department')->pluck('department');

        return view('services.index', compact('services', 'departments'));
    }

    public function show(Service $service): View
    {
        abort_unless($service->is_active, 404);

        $specialists = Doctor::query()
            ->active()
            ->when($service->department, fn ($q) => $q->where('specialization', $service->department))
            ->limit(3)
            ->get();

        $otherServices = Service::query()
            ->active()
            ->where('id', '!=', $service->id)
            ->limit(4)
            ->get();

        return view('services.show', compact('service', 'specialists', 'otherServices'));
    }
}
