<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesPublicUploads;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Specialization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $query = Doctor::query()->with('department:id,name');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('specialization', 'like', "%{$search}%")
                    ->orWhere('qualification', 'like', "%{$search}%");
            });
        }

        if ($departmentId = $request->integer('department_id')) {
            $query->where('department_id', $departmentId);
        }

        $doctors = $query->ordered()->paginate(12)->withQueryString();
        $departments = Department::query()->ordered()->get(['id', 'name']);

        return view('admin.doctors.index', compact('doctors', 'departments'));
    }

    public function create(): View
    {
        return view('admin.doctors.form', array_merge([
            'doctor' => new Doctor([
                'is_active' => true,
                'sort_order' => 0,
                'available_time' => 'Mon - Sat, 09:00 AM - 05:00 PM',
                'available_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
            ]),
            'days' => self::DAYS,
        ], $this->formOptions()));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateDoctor($request);
        $imagePath = $this->replacePublicImage($request->file('profile_image'), null, 'doctors', 900);

        Doctor::query()->create([
            'name' => trim($validated['name']),
            'slug' => $this->generateUniqueSlug($validated['name']),
            'department_id' => $validated['department_id'] ?? null,
            'profile_image' => $imagePath,
            'qualification' => trim($validated['qualification']),
            'specialization' => trim($validated['specialization']),
            'experience_years' => (int) $validated['experience_years'],
            'consultation_fee' => $validated['consultation_fee'] ?? 0,
            'consultation_info' => trim((string) ($validated['consultation_info'] ?? '')) ?: null,
            'available_days' => array_values($validated['available_days'] ?? []),
            'available_time' => trim($validated['available_time']),
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'email' => trim((string) ($validated['email'] ?? '')) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return redirect()->route('admin.doctors.index')->with('success', 'Doctor added successfully.');
    }

    public function edit(Doctor $doctor): View
    {
        return view('admin.doctors.form', array_merge([
            'doctor' => $doctor,
            'days' => self::DAYS,
        ], $this->formOptions($doctor)));
    }

    public function update(Request $request, Doctor $doctor): RedirectResponse
    {
        $validated = $this->validateDoctor($request);
        $imagePath = $doctor->profile_image;

        if ($request->hasFile('profile_image')) {
            $imagePath = $this->replacePublicImage($request->file('profile_image'), $doctor->profile_image, 'doctors', 900);
        } elseif ($request->boolean('remove_profile_image')) {
            $this->deletePublicImage($doctor->profile_image);
            $imagePath = null;
        }

        $slug = $doctor->name !== trim($validated['name'])
            ? $this->generateUniqueSlug($validated['name'], $doctor->id)
            : $doctor->slug;

        $doctor->update([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'department_id' => $validated['department_id'] ?? null,
            'profile_image' => $imagePath,
            'qualification' => trim($validated['qualification']),
            'specialization' => trim($validated['specialization']),
            'experience_years' => (int) $validated['experience_years'],
            'consultation_fee' => $validated['consultation_fee'] ?? 0,
            'consultation_info' => trim((string) ($validated['consultation_info'] ?? '')) ?: null,
            'available_days' => array_values($validated['available_days'] ?? []),
            'available_time' => trim($validated['available_time']),
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'email' => trim((string) ($validated['email'] ?? '')) ?: null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.doctors.index')->with('success', 'Doctor updated successfully.');
    }

    public function toggleStatus(Doctor $doctor): RedirectResponse
    {
        $doctor->update(['is_active' => ! $doctor->is_active]);

        return back()->with('success', "{$doctor->name} is now ".($doctor->is_active ? 'active on the public website' : 'hidden from the public website').'.');
    }

    public function destroy(Doctor $doctor): RedirectResponse
    {
        if ($doctor->appointments()->exists()) {
            return redirect()
                ->route('admin.doctors.index')
                ->with('error', 'Cannot delete a doctor who has existing appointment requests. Hide/deactivate the doctor instead to preserve records.');
        }

        $this->deletePublicImage($doctor->profile_image);
        $doctor->delete();

        return redirect()->route('admin.doctors.index')->with('success', 'Doctor deleted successfully.');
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
            'remove_profile_image' => ['nullable', 'boolean'],
            'qualification' => ['required', 'string', 'max:180'],
            'specialization' => ['required', 'string', 'max:120'],
            'experience_years' => ['required', 'integer', 'min:0', 'max:80'],
            'consultation_fee' => ['nullable', 'numeric', 'min:0'],
            'consultation_info' => ['nullable', 'string', 'max:255'],
            'available_days' => ['nullable', 'array'],
            'available_days.*' => ['string', 'distinct', 'in:'.implode(',', self::DAYS)],
            'available_time' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:3000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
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
            ->ordered()
            ->get();

        $specializations = Specialization::query()->active()->ordered()->get();

        return compact('departments', 'specializations');
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'doctor';
        $slug = $base;
        $counter = 1;

        while (Doctor::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
