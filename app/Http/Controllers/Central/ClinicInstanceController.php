<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\ClinicBackup;
use App\Models\ClinicInstance;
use App\Services\ClinicBackupService;
use App\Services\ClinicProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClinicInstanceController extends Controller
{
    public function __construct(
        private readonly ClinicProvisioningService $provisioningService,
        private readonly ClinicBackupService $backupService,
    ) {}

    public function index(): View
    {
        $instances = ClinicInstance::query()->withCount('backups')->latest('id')->paginate(15);
        $recentBackups = ClinicBackup::query()->with(['clinicInstance', 'triggeredBy'])->latest('id')->limit(10)->get();

        $stats = [
            'total_clinics' => ClinicInstance::query()->count(),
            'active_clinics' => ClinicInstance::query()->where('status', 'active')->count(),
            'suspended_clinics' => ClinicInstance::query()->where('status', 'suspended')->count(),
            'total_backups' => ClinicBackup::query()->count(),
        ];

        return view('central.clinics.index', compact('instances', 'recentBackups', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'min:2', 'max:40', 'regex:/^[a-zA-Z0-9_\-]+$/', 'unique:clinic_instances,code'],
            'name' => ['required', 'string', 'max:160'],
            'domain' => ['required', 'string', 'max:180', 'unique:clinic_instances,domain'],
            'admin_email' => ['required', 'email', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $instance = $this->provisioningService->provision($validated, $request->user());

        return redirect()
            ->route('central.clinics.show', $instance)
            ->with('success', "Clinic instance {$instance->code} ({$instance->domain}) provisioned successfully.");
    }

    public function show(ClinicInstance $clinicInstance): View
    {
        $clinicInstance->load(['creator', 'backups.triggeredBy']);

        $nginxPreview = ($clinicInstance->nginx_config_path && File::exists($clinicInstance->nginx_config_path))
            ? File::get($clinicInstance->nginx_config_path)
            : null;

        return view('central.clinics.show', compact('clinicInstance', 'nginxPreview'));
    }

    public function toggleStatus(Request $request, ClinicInstance $clinicInstance): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['active', 'suspended', 'archived'])],
        ]);

        $updated = $this->provisioningService->updateStatus($clinicInstance, $validated['status'], $request->user());

        return back()->with('success', "Clinic {$updated->code} status updated to {$updated->status}.");
    }

    public function triggerBackup(Request $request, ClinicInstance $clinicInstance): RedirectResponse
    {
        $backup = $this->backupService->createBackup(
            instance: $clinicInstance,
            actor: $request->user(),
            notes: $request->string('notes')->toString() ?: 'Manual Super Admin backup',
        );

        return back()->with('success', "Backup snapshot created ({$backup->formattedSize()}).");
    }
}
