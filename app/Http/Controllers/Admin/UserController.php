<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()
            ->with('roles')
            ->where('role', '!=', UserRole::SuperAdmin->value);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($roleFilter = trim((string) $request->input('role'))) {
            $query->where('role', $roleFilter);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $users = $query->latest()->paginate(15)->withQueryString();
        $staffRoles = UserRole::clinicStaffRoles();

        return view('admin.users.index', compact('users', 'staffRoles'));
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User(['is_active' => true, 'role' => UserRole::Receptionist]),
            'assignableRoles' => UserRole::clinicStaffRoles(),
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $allowedRoleValues = array_map(fn (UserRole $r): string => $r->value, UserRole::clinicStaffRoles());

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'role' => ['required', 'string', Rule::in($allowedRoleValues)],
            'gender' => ['nullable', 'in:Male,Female,Other'],
            'qualification' => ['nullable', 'string', 'max:160'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:80'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'shift' => ['nullable', 'string', 'max:100'],
            'joining_date' => ['nullable', 'date'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $roleEnum = UserRole::from($validated['role']);

            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'gender' => $validated['gender'] ?? null,
                'qualification' => $validated['qualification'] ?? null,
                'experience_years' => $validated['experience_years'] ?? null,
                'salary' => $validated['salary'] ?? null,
                'shift' => $validated['shift'] ?? null,
                'joining_date' => $validated['joining_date'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'role' => $roleEnum,
                'password' => Hash::make($validated['password']),
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
                'email_verified_at' => now(),
            ]);

            $user->syncPrimaryRole($roleEnum);
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Staff account created and role permissions assigned.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        $departments = Department::query()
            ->where(function ($query) use ($user): void {
                $query->where('is_active', true);
                if ($user->department_id !== null) {
                    $query->orWhere('id', $user->department_id);
                }
            })
            ->orderBy('name')
            ->get();

        return view('admin.users.form', [
            'user' => $user,
            'assignableRoles' => UserRole::clinicStaffRoles(),
            'departments' => $departments,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $allowedRoleValues = array_map(fn (UserRole $r): string => $r->value, UserRole::clinicStaffRoles());
        if ($user->isPatient()) {
            $allowedRoleValues[] = UserRole::Patient->value;
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'string', 'max:30'],
            'role' => ['required', 'string', Rule::in($allowedRoleValues)],
            'gender' => ['nullable', 'in:Male,Female,Other'],
            'qualification' => ['nullable', 'string', 'max:160'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:80'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'shift' => ['nullable', 'string', 'max:100'],
            'joining_date' => ['nullable', 'date'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if ($user->id === $request->user()?->id && ! $request->boolean('is_active')) {
            return back()->with('error', 'You cannot deactivate your own active administrator account.');
        }

        if ($user->id === $request->user()?->id && $validated['role'] !== $user->role->value) {
            return back()->with('error', 'You cannot change your own administrator role.');
        }

        DB::transaction(function () use ($request, $user, $validated): void {
            $roleEnum = UserRole::from($validated['role']);

            $payload = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'gender' => $validated['gender'] ?? null,
                'qualification' => $validated['qualification'] ?? null,
                'experience_years' => $validated['experience_years'] ?? null,
                'salary' => $validated['salary'] ?? null,
                'shift' => $validated['shift'] ?? null,
                'joining_date' => $validated['joining_date'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'role' => $roleEnum,
                'is_active' => $user->id === $request->user()?->id ? true : $request->boolean('is_active'),
            ];

            if (! empty($validated['password'])) {
                $payload['password'] = Hash::make($validated['password']);
            }

            $user->update($payload);
            $user->syncPrimaryRole($roleEnum);
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User account updated successfully.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        if ($user->id === $request->user()?->id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', "Account for {$user->name} is now ".($user->is_active ? 'active' : 'inactive').'.');
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', "User account for {$name} removed.");
    }
}
