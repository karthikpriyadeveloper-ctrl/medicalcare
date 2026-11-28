<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::query()
            ->with('permissions')
            ->withCount('users')
            ->where('slug', '!=', UserRole::SuperAdmin->value)
            ->orderBy('id')
            ->get();

        $permissionsByModule = Permission::query()
            ->where('slug', '!=', 'clinics.manage')
            ->orderBy('module')
            ->orderBy('id')
            ->get()
            ->groupBy('module');

        return view('admin.roles.index', compact('roles', 'permissionsByModule'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if (in_array($role->slug, [UserRole::SuperAdmin->value, UserRole::Admin->value], true)) {
            return back()->with('error', 'System administrator role permissions cannot be restricted.');
        }

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,slug'],
        ]);

        $safeSlugs = array_values(array_diff($validated['permissions'] ?? [], ['clinics.manage']));
        $role->syncPermissionsBySlugs($safeSlugs);

        return back()->with('success', "Permissions updated for {$role->name}.");
    }
}
