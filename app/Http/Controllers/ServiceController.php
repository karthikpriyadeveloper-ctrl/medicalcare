<?php

namespace App\Http\Controllers;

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
                    ->orWhere('department', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        if ($department = trim((string) $request->input('department'))) {
            $query->where('department', $department);
        }

        $services = $query->ordered()->paginate(9)->withQueryString();
        $departments = Service::query()->active()->whereNotNull('department')->where('department', '!=', '')->distinct()->orderBy('department')->pluck('department');

        return view('services.index', compact('services', 'departments'));
    }

    public function show(Service $service): View
    {
        abort_unless($service->is_active, 404);

        $relatedServices = Service::query()
            ->active()
            ->where('id', '!=', $service->id)
            ->ordered()
            ->limit(3)
            ->get();

        return view('services.show', compact('service', 'relatedServices'));
    }
}
