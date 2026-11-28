<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::query()->with('user');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%")
                    ->orWhere('auditable_type', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        if ($event = trim((string) $request->input('event'))) {
            $query->where('event', $event);
        }

        if ($role = trim((string) $request->input('role'))) {
            $query->where('user_role', $role);
        }

        if ($dateFrom = trim((string) $request->input('date_from'))) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo = trim((string) $request->input('date_to'))) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $logs = $query->latest('created_at')->latest('id')->paginate(20)->withQueryString();
        $events = AuditLog::query()->select('event')->distinct()->orderBy('event')->pluck('event');
        $roles = UserRole::cases();

        return view('admin.audit-logs.index', compact('logs', 'events', 'roles'));
    }
}
