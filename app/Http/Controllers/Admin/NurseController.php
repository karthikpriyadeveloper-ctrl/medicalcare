<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Nurse;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NurseController extends Controller
{
    public function index(): View
    {
        $nurses = Nurse::query()->with(['user', 'department'])->latest()->paginate(12);
        $departments = Department::query()->where('is_active', true)->orderBy('name')->get();

        return view('admin.nurses.index', compact('nurses', 'departments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'qualification' => ['required', 'string', 'max:120'],
            'shift' => ['required', 'string', 'max:100'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:60'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'qualification' => $validated['qualification'],
                'experience_years' => $validated['experience_years'],
                'salary' => $validated['salary'] ?? null,
                'shift' => $validated['shift'],
                'department_id' => $validated['department_id'] ?? null,
                'password' => Hash::make($validated['password']),
                'role' => UserRole::Nurse,
                'is_active' => $request->boolean('is_active', true),
                'email_verified_at' => now(),
            ]);

            Nurse::query()->create([
                'user_id' => $user->id,
                'department_id' => $validated['department_id'] ?? null,
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'],
                'qualification' => $validated['qualification'],
                'shift' => $validated['shift'],
                'experience_years' => $validated['experience_years'],
                'salary' => $validated['salary'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ]);
        });

        return back()->with('success', 'Nurse added with Nurse Panel login access.');
    }

    public function update(Request $request, Nurse $nurse): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($nurse->user_id)],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'qualification' => ['required', 'string', 'max:120'],
            'shift' => ['required', 'string', 'max:100'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:60'],
            'salary' => ['nullable', 'numeric', 'min:0'],
        ]);

        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($nurse, $validated, $isActive): void {
            $nurse->update(array_merge($validated, ['is_active' => $isActive]));

            if ($nurse->user) {
                $nurse->user->update([
                    'name' => $validated['name'],
                    'phone' => $validated['phone'],
                    'email' => $validated['email'],
                    'qualification' => $validated['qualification'],
                    'experience_years' => $validated['experience_years'],
                    'salary' => $validated['salary'] ?? null,
                    'shift' => $validated['shift'],
                    'department_id' => $validated['department_id'] ?? null,
                    'is_active' => $isActive,
                ]);
            }
        });

        return back()->with('success', 'Nurse details updated.');
    }

    public function destroy(Nurse $nurse): RedirectResponse
    {
        $nurse->delete();

        return back()->with('success', 'Nurse removed.');
    }
}
