<?php

namespace App\Http\Controllers\Clinical;

use App\Http\Controllers\Controller;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Services\AuditLogger;
use App\Services\PatientRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientRecordController extends Controller
{
    public function __construct(
        private readonly PatientRecordService $patientRecordService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $query = Patient::query()->withCount(['visits', 'vitalRecords', 'medicalRecords']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search): void {
                $q->where('patient_code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($bloodGroup = trim((string) $request->input('blood_group'))) {
            $query->where('blood_group', $bloodGroup);
        }

        $patients = $query->latest()->paginate(15)->withQueryString();

        return view('clinic.patients.index', compact('patients'));
    }

    public function create(): View
    {
        return view('clinic.patients.form', [
            'patient' => new Patient(['is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePatient($request);

        $patient = Patient::query()->create(array_merge($validated, [
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]));

        return redirect()
            ->route('clinic.patients.show', $patient)
            ->with('success', "Patient {$patient->name} ({$patient->patient_code}) registered successfully.");
    }

    public function show(Request $request, Patient $patient): View
    {
        Gate::authorize('view', $patient);

        $patient->load([
            'user',
            'vitalRecords.recorder',
            'medicalRecords.doctor',
            'medicalRecords.creator',
            'doctorOrders.orderedBy',
            'doctorOrders.completedBy',
            'labOrders.items',
            'clinicInvoices',
            'visits.doctor',
            'visits.prescriptions',
            'appointments.doctor',
        ]);

        $this->auditLogger->log(
            event: 'phi_viewed',
            auditable: $patient,
            description: "Viewed patient chart for {$patient->patient_code}",
        );

        $visibleMedicalRecords = $patient->medicalRecords->filter(
            fn (MedicalRecord $record): bool => $request->user()->can('view', $record)
        );

        return view('clinic.patients.show', [
            'patient' => $patient,
            'medicalRecords' => $visibleMedicalRecords,
            'recordTypes' => MedicalRecord::RECORD_TYPES,
        ]);
    }

    public function edit(Patient $patient): View
    {
        Gate::authorize('update', $patient);

        return view('clinic.patients.form', compact('patient'));
    }

    public function update(Request $request, Patient $patient): RedirectResponse
    {
        Gate::authorize('update', $patient);

        $validated = $this->validatePatient($request);

        $patient->update(array_merge($validated, [
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $patient->is_active,
        ]));

        return redirect()
            ->route('clinic.patients.show', $patient)
            ->with('success', 'Patient profile updated successfully.');
    }

    public function destroy(Patient $patient): RedirectResponse
    {
        Gate::authorize('update', $patient);

        $hasClinicalOrBillingRecords = $patient->vitalRecords()->exists()
            || $patient->medicalRecords()->exists()
            || $patient->doctorOrders()->exists()
            || $patient->labOrders()->exists()
            || $patient->clinicInvoices()->exists();

        if ($hasClinicalOrBillingRecords) {
            return back()->with('error', "Cannot delete patient {$patient->name} because clinical records, orders, or invoices exist. Deactivate the patient profile instead.");
        }

        $name = $patient->name;
        $patient->delete();

        return redirect()
            ->route('clinic.patients.index')
            ->with('success', "Patient record for {$name} deleted.");
    }

    public function storeVitals(Request $request, Patient $patient): RedirectResponse
    {
        $validated = $request->validate([
            'patient_visit_id' => ['nullable', 'integer', 'exists:patient_visits,id'],
            'blood_pressure_systolic' => ['nullable', 'integer', 'min:50', 'max:300'],
            'blood_pressure_diastolic' => ['nullable', 'integer', 'min:30', 'max:200'],
            'blood_pressure' => ['nullable', 'string', 'max:30'],
            'temperature' => ['nullable', 'numeric', 'min:90', 'max:112'],
            'pulse_rate' => ['nullable', 'integer', 'min:30', 'max:240'],
            'respiratory_rate' => ['nullable', 'integer', 'min:6', 'max:80'],
            'spo2' => ['nullable', 'integer', 'min:50', 'max:100'],
            'weight_kg' => ['nullable', 'numeric', 'min:1', 'max:350'],
            'height_cm' => ['nullable', 'numeric', 'min:30', 'max:260'],
            'blood_glucose' => ['nullable', 'numeric', 'min:20', 'max:800'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $vitalInputs = array_filter(
            array_diff_key($validated, ['patient_visit_id' => true]),
            static fn ($value): bool => $value !== null && $value !== ''
        );

        if ($vitalInputs === []) {
            return back()->with('error', 'Enter at least one vital sign measurement before saving.');
        }

        $visit = ! empty($validated['patient_visit_id'])
            ? $patient->visits()->find($validated['patient_visit_id'])
            : null;

        $this->patientRecordService->recordVitals($patient, $validated, $visit, $request->user());

        return back()->with('success', 'Vital signs recorded successfully.');
    }

    public function storeMedicalRecord(Request $request, Patient $patient): RedirectResponse
    {
        $validated = $request->validate([
            'record_type' => ['required', 'string', Rule::in(array_keys(MedicalRecord::RECORD_TYPES))],
            'title' => ['required', 'string', 'max:180'],
            'summary' => ['required', 'string', 'max:5000'],
            'diagnosis_code' => ['nullable', 'string', 'max:40'],
            'treatment_plan' => ['nullable', 'string', 'max:3000'],
            'is_confidential' => ['nullable', 'boolean'],
            'recorded_at' => ['nullable', 'date'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $this->patientRecordService->addMedicalRecord(
            $patient,
            $validated,
            $request->file('attachment'),
            $request->user()
        );

        return back()->with('success', 'Medical history entry added securely.');
    }

    public function downloadAttachment(Request $request, MedicalRecord $medicalRecord): StreamedResponse
    {
        Gate::authorize('view', $medicalRecord);

        abort_unless(
            $medicalRecord->attachment_path && Storage::disk('local')->exists($medicalRecord->attachment_path),
            404
        );

        $this->auditLogger->log(
            event: 'phi_viewed',
            auditable: $medicalRecord,
            description: "Downloaded private medical attachment for record #{$medicalRecord->id}",
        );

        return Storage::disk('local')->download(
            $medicalRecord->attachment_path,
            $medicalRecord->attachment_original_name ?: basename($medicalRecord->attachment_path)
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePatient(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'age' => ['nullable', 'integer', 'min:0', 'max:130'],
            'gender' => ['nullable', 'in:Male,Female,Other'],
            'blood_group' => ['nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:30'],
            'allergies' => ['nullable', 'string', 'max:1000'],
            'chronic_conditions' => ['nullable', 'string', 'max:1000'],
            'insurance_provider' => ['nullable', 'string', 'max:120'],
            'insurance_number' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
