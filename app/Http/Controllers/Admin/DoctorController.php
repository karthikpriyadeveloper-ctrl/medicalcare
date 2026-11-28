<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Admin\Concerns\HandlesPublicUploads;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        $query = Doctor::query();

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

    public function create(): View
    {
        return view('admin.doctors.form', [
            'doctor' => new Doctor(['is_active' => true, 'available_time' => '09:00 AM - 05:00 PM']),
            'days' => self::DAYS,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
            'scheduleStart' => '09:00',
            'scheduleEnd' => '17:00',
            'slotDuration' => 30,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateDoctor($request);

        DB::transaction(function () use ($request, $validated): void {
            $imagePath = $this->replacePublicImage($request->file('profile_image'), null, 'doctors');
            $slug = $this->generateUniqueSlug($validated['name']);

            $doctor = Doctor::query()->create([
                'name' => $validated['name'],
                'slug' => $slug,
                'department_id' => $validated['department_id'] ?? null,
                'profile_image' => $imagePath,
                'qualification' => $validated['qualification'],
                'specialization' => $validated['specialization'],
                'experience_years' => $validated['experience_years'],
                'consultation_fee' => $validated['consultation_fee'],
                'salary' => $validated['salary'] ?? null,
                'available_days' => $validated['available_days'],
                'available_time' => $validated['available_time'],
                'description' => $validated['description'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'is_featured' => $request->boolean('is_featured'),
                'is_active' => $request->boolean('is_active', true),
            ]);

            $this->syncSchedules(
                $doctor,
                $validated['available_days'],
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

        return view('admin.doctors.form', [
            'doctor' => $doctor,
            'days' => self::DAYS,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(),
            'scheduleStart' => $firstSchedule ? substr($firstSchedule->start_time, 0, 5) : '09:00',
            'scheduleEnd' => $firstSchedule ? substr($firstSchedule->end_time, 0, 5) : '17:00',
            'slotDuration' => $firstSchedule?->slot_duration_minutes ?? 30,
        ]);
    }

    public function update(Request $request, Doctor $doctor): RedirectResponse
    {
        $validated = $this->validateDoctor($request);

        DB::transaction(function () use ($request, $doctor, $validated): void {
            $imagePath = $this->replacePublicImage($request->file('profile_image'), $doctor->profile_image, 'doctors');
            $slug = $doctor->name !== $validated['name']
                ? $this->generateUniqueSlug($validated['name'], $doctor->id)
                : $doctor->slug;

            $doctor->update([
                'name' => $validated['name'],
                'slug' => $slug,
                'department_id' => $validated['department_id'] ?? null,
                'profile_image' => $imagePath,
                'qualification' => $validated['qualification'],
                'specialization' => $validated['specialization'],
                'experience_years' => $validated['experience_years'],
                'consultation_fee' => $validated['consultation_fee'],
                'salary' => $validated['salary'] ?? null,
                'available_days' => $validated['available_days'],
                'available_time' => $validated['available_time'],
                'description' => $validated['description'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'is_featured' => $request->boolean('is_featured'),
                'is_active' => $request->boolean('is_active'),
            ]);

            $this->syncSchedules(
                $doctor,
                $validated['available_days'],
                $validated['schedule_start'],
                $validated['schedule_end'],
                (int) $validated['slot_duration_minutes']
            );
        });

        return redirect()->route('admin.doctors.index')->with('success', 'Doctor updated successfully.');
    }

    public function destroy(Doctor $doctor): RedirectResponse
    {
        $hasActiveAppointments = $doctor->appointments()
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->exists();

        if ($hasActiveAppointments) {
            return redirect()
                ->route('admin.doctors.index')
                ->with('error', 'Cannot delete a doctor who has pending or confirmed appointments. Deactivate the doctor or resolve those appointments first.');
        }

        $this->deletePublicImage($doctor->profile_image);
        $doctor->delete();

        return redirect()->route('admin.doctors.index')->with('success', 'Doctor removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDoctor(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'qualification' => ['required', 'string', 'max:180'],
            'specialization' => ['required', 'string', 'max:120'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:80'],
            'consultation_fee' => ['required', 'numeric', 'min:0'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'available_days' => ['required', 'array', 'min:1'],
            'available_days.*' => ['string', 'in:' . implode(',', self::DAYS)],
            'available_time' => ['required', 'string', 'max:100'],
            'schedule_start' => ['required', 'date_format:H:i'],
            'schedule_end' => ['required', 'date_format:H:i', 'after:schedule_start'],
            'slot_duration_minutes' => ['required', 'integer', 'min:10', 'max:120'],
            'description' => ['nullable', 'string', 'max:3000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);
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
                'start_time' => $start . ':00',
                'end_time' => $end . ':00',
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
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }
}
