<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Admin\Concerns\HandlesPublicUploads;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DoctorController extends Controller
{
    use HandlesPublicUploads;

    /**
     * @var list<string>
     */
    private const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public function index(Request $request): View
    {
        $query = Doctor::query()->with(['department', 'user']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('specialization', 'like', "%{$search}%")
                    ->orWhere('qualification', 'like', "%{$search}%");
            });
        }

        $doctors = $query->latest()->paginate(10)->withQueryString();

        return view('admin.doctors.index', compact('doctors'));
    }

    public function schedules(): View
    {
        $doctors = Doctor::query()
            ->with(['department', 'schedules'])
            ->orderBy('name')
            ->get();

        return view('admin.doctors.schedules', [
            'doctors' => $doctors,
            'days' => self::DAYS,
        ]);
    }

    public function updateSchedule(Request $request, Doctor $doctor): RedirectResponse
    {
        $validated = $request->validate([
            'available_days' => ['required', 'array', 'min:1'],
            'available_days.*' => ['string', 'distinct', 'in:'.implode(',', self::DAYS)],
            'available_time' => ['required', 'string', 'max:100'],
            'schedule_start' => ['required', 'date_format:H:i'],
            'schedule_end' => ['required', 'date_format:H:i', 'after:schedule_start'],
            'slot_duration_minutes' => ['required', 'integer', 'min:10', 'max:120'],
        ]);

        DB::transaction(function () use ($doctor, $validated): void {
            $doctor->update([
                'available_days' => array_values($validated['available_days']),
                'available_time' => $validated['available_time'],
            ]);

            $this->syncSchedules(
                $doctor,
                array_values($validated['available_days']),
                $validated['schedule_start'],
                $validated['schedule_end'],
                (int) $validated['slot_duration_minutes']
            );
        });

        return back()->with('success', "Schedule updated for {$doctor->name}.");
    }

    public function create(): View
    {
        return view('admin.doctors.form', array_merge([
            'doctor' => new Doctor(['is_active' => true, 'available_time' => '09:00 AM - 05:00 PM']),
            'days' => self::DAYS,
            'scheduleStart' => '09:00',
            'scheduleEnd' => '17:00',
            'slotDuration' => 30,
        ], $this->formOptions()));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateDoctor($request);
        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;

        DB::transaction(function () use ($request, $validated, $isActive): void {
            $imagePath = $this->replacePublicImage($request->file('profile_image'), null, 'doctors');
            $slug = $this->generateUniqueSlug($validated['name']);
            $linkedUserId = $this->resolveDoctorUser($validated, null, $isActive);

            $doctor = Doctor::query()->create([
                'user_id' => $linkedUserId,
                'name' => $validated['name'],
                'slug' => $slug,
                'department_id' => $validated['department_id'] ?? null,
                'profile_image' => $imagePath,
                'qualification' => $validated['qualification'],
                'specialization' => $validated['specialization'],
                'experience_years' => $validated['experience_years'],
                'consultation_fee' => $validated['consultation_fee'],
                'salary' => $validated['salary'] ?? null,
                'available_days' => array_values($validated['available_days']),
                'available_time' => $validated['available_time'],
                'description' => $validated['description'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'is_featured' => $request->boolean('is_featured'),
                'is_active' => $isActive,
            ]);

            $this->syncSchedules(
                $doctor,
                array_values($validated['available_days']),
                $validated['schedule_start'],
                $validated['schedule_end'],
                (int) $validated['slot_duration_minutes']
            );
        });

        return redirect()->route('admin.doctors.index')->with('success', 'Doctor added successfully.');
    }

    public function edit(Doctor $doctor): View
    {
        $firstSchedule = $doctor->schedules()->first();

        return view('admin.doctors.form', array_merge([
            'doctor' => $doctor,
            'days' => self::DAYS,
            'scheduleStart' => $firstSchedule ? substr($firstSchedule->start_time, 0, 5) : '09:00',
            'scheduleEnd' => $firstSchedule ? substr($firstSchedule->end_time, 0, 5) : '17:00',
            'slotDuration' => $firstSchedule?->slot_duration_minutes ?? 30,
        ], $this->formOptions($doctor)));
    }

    public function update(Request $request, Doctor $doctor): RedirectResponse
    {
        $validated = $this->validateDoctor($request, $doctor);
        $isActive = $request->boolean('is_active');

        DB::transaction(function () use ($request, $doctor, $validated, $isActive): void {
            $imagePath = $this->replacePublicImage($request->file('profile_image'), $doctor->profile_image, 'doctors');
            $slug = $doctor->name !== $validated['name']
                ? $this->generateUniqueSlug($validated['name'], $doctor->id)
                : $doctor->slug;
            $linkedUserId = $this->resolveDoctorUser($validated, $doctor, $isActive);

            $doctor->update([
                'user_id' => $linkedUserId,
                'name' => $validated['name'],
                'slug' => $slug,
                'department_id' => $validated['department_id'] ?? null,
                'profile_image' => $imagePath,
                'qualification' => $validated['qualification'],
                'specialization' => $validated['specialization'],
                'experience_years' => $validated['experience_years'],
                'consultation_fee' => $validated['consultation_fee'],
                'salary' => $validated['salary'] ?? null,
                'available_days' => array_values($validated['available_days']),
                'available_time' => $validated['available_time'],
                'description' => $validated['description'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'is_featured' => $request->boolean('is_featured'),
                'is_active' => $isActive,
            ]);

            $this->syncSchedules(
                $doctor,
                array_values($validated['available_days']),
                $validated['schedule_start'],
                $validated['schedule_end'],
                (int) $validated['slot_duration_minutes']
            );
        });

        return redirect()->route('admin.doctors.index')->with('success', 'Doctor updated successfully.');
    }

    public function destroy(Doctor $doctor): RedirectResponse
    {
        if ($doctor->appointments()->exists()) {
            return redirect()
                ->route('admin.doctors.index')
                ->with('error', 'Cannot delete a doctor who has appointment history. Deactivate the doctor instead to preserve records.');
        }

        $this->deletePublicImage($doctor->profile_image);
        $doctor->delete();

        return redirect()->route('admin.doctors.index')->with('success', 'Doctor removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDoctor(Request $request, ?Doctor $doctor = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', UserRole::Doctor->value),
            ],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'qualification' => ['required', 'string', 'max:180'],
            'specialization' => ['required', 'string', 'max:120'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:80'],
            'consultation_fee' => ['required', 'numeric', 'min:0'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'available_days' => ['required', 'array', 'min:1'],
            'available_days.*' => ['string', 'distinct', 'in:'.implode(',', self::DAYS)],
            'available_time' => ['required', 'string', 'max:100'],
            'schedule_start' => ['required', 'date_format:H:i'],
            'schedule_end' => ['required', 'date_format:H:i', 'after:schedule_start'],
            'slot_duration_minutes' => ['required', 'integer', 'min:10', 'max:120'],
            'description' => ['nullable', 'string', 'max:3000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'login_password' => ['nullable', 'string', 'min:8'],
        ];

        if ($request->filled('login_password') && ! $request->filled('user_id') && $doctor?->user_id === null) {
            $rules['email'] = ['required', 'email', 'max:150', 'unique:users,email'];
        }

        return $request->validate($rules);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveDoctorUser(array $validated, ?Doctor $doctor, bool $isActive): ?int
    {
        if (! empty($validated['user_id'])) {
            return (int) $validated['user_id'];
        }

        if ($doctor?->user_id !== null) {
            return $doctor->user_id;
        }

        if (! empty($validated['login_password']) && ! empty($validated['email'])) {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'qualification' => $validated['qualification'],
                'experience_years' => $validated['experience_years'],
                'salary' => $validated['salary'] ?? null,
                'password' => Hash::make((string) $validated['login_password']),
                'role' => UserRole::Doctor,
                'is_active' => $isActive,
                'email_verified_at' => now(),
            ]);

            $user->syncPrimaryRole(UserRole::Doctor);

            return $user->id;
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(?Doctor $doctor = null): array
    {
        $departments = Department::query()
            ->where(function ($query) use ($doctor): void {
                $query->where('is_active', true);
                if ($doctor?->department_id !== null) {
                    $query->orWhere('id', $doctor->department_id);
                }
            })
            ->orderBy('name')
            ->get();

        $specializations = Schema::hasTable('specializations')
            ? Specialization::query()->active()->orderBy('name')->get()
            : collect();

        $linkedUserIds = Doctor::query()
            ->whereNotNull('user_id')
            ->when($doctor?->exists, fn ($q) => $q->where('id', '!=', $doctor->id))
            ->pluck('user_id')
            ->all();

        $doctorUsers = User::query()
            ->where('role', UserRole::Doctor->value)
            ->when($linkedUserIds !== [], fn ($q) => $q->whereNotIn('id', $linkedUserIds))
            ->orderBy('name')
            ->get();

        return compact('departments', 'specializations', 'doctorUsers');
    }

    /**
     * @param  list<string>  $days
     */
    private function syncSchedules(Doctor $doctor, array $days, string $start, string $end, int $duration): void
    {
        $doctor->schedules()->delete();

        foreach ($days as $day) {
            DoctorSchedule::query()->create([
                'doctor_id' => $doctor->id,
                'day_of_week' => $day,
                'start_time' => $start.':00',
                'end_time' => $end.':00',
                'slot_duration_minutes' => $duration,
                'is_active' => true,
            ]);
        }
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (Doctor::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
