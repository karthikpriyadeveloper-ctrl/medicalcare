@extends('layouts.admin')

@section('title', 'Super Admin — Clinic Instances')
@section('page-title', 'Central Multi-Instance Clinic Provisioning Control Plane')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Total Clinic Instances" :value="$stats['total_clinics']" icon="bi-buildings" color="primary" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Active Clinics" :value="$stats['active_clinics']" icon="bi-check-circle" color="success" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Suspended Clinics" :value="$stats['suspended_clinics']" icon="bi-pause-circle" color="danger" />
    </div>
    <div class="col-sm-6 col-xl-3">
        <x-stat-card title="Backup Snapshots" :value="$stats['total_backups']" icon="bi-cloud-arrow-up" color="info" />
    </div>
</div>

<div class="mc-card p-4 mb-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-plus-circle text-primary me-2"></i>Provision New Isolated Clinic Instance</h5>
    <form method="POST" action="{{ route('central.clinics.store') }}" class="row g-2">
        @csrf
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Clinic Code *</label>
            <input type="text" name="code" class="form-control form-control-sm" placeholder="clinic_alpha" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Clinic Display Name *</label>
            <input type="text" name="name" class="form-control form-control-sm" placeholder="Alpha Care Clinic" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Domain / Subdomain *</label>
            <input type="text" name="domain" class="form-control form-control-sm" placeholder="alpha.medicare.local" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Admin Email *</label>
            <input type="email" name="admin_email" class="form-control form-control-sm" placeholder="admin@alpha.com" required>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-rocket-takeoff me-1"></i> Provision</button>
        </div>
    </form>
</div>

<div class="mc-card p-4 mb-4">
    <h5 class="fw-bold mb-3">Managed Clinic Instances</h5>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Code</th>
                    <th>Clinic &amp; Domain</th>
                    <th>Database</th>
                    <th>Status</th>
                    <th>Backups</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($instances as $inst)
                    <tr class="small">
                        <td class="fw-bold">{{ $inst->code }}</td>
                        <td>
                            <div class="fw-semibold">{{ $inst->name }}</div>
                            <div class="text-muted">{{ $inst->domain }} · {{ $inst->admin_email }}</div>
                        </td>
                        <td><code>{{ $inst->db_database }}</code></td>
                        <td><span class="badge {{ $inst->statusBadgeClass() }}">{{ \App\Models\ClinicInstance::STATUSES[$inst->status] ?? $inst->status }}</span></td>
                        <td>{{ $inst->backups_count }} snapshots</td>
                        <td class="text-end">
                            <a href="{{ route('central.clinics.show', $inst) }}" class="btn btn-sm btn-outline-primary py-0 px-2">Manage</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No clinic instances provisioned yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $instances->links() }}</div>
</div>
@endsection
