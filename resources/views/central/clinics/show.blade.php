@extends('layouts.admin')

@section('title', "Clinic Instance {$clinicInstance->code}")
@section('page-title', "Clinic Instance — {$clinicInstance->name} ({$clinicInstance->code})")

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="mc-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h5 class="fw-bold mb-1">{{ $clinicInstance->name }}</h5>
                    <div class="small text-muted">{{ $clinicInstance->domain }} · Admin: {{ $clinicInstance->admin_email }}</div>
                </div>
                <span class="badge {{ $clinicInstance->statusBadgeClass() }}">{{ \App\Models\ClinicInstance::STATUSES[$clinicInstance->status] ?? $clinicInstance->status }}</span>
            </div>

            <dl class="row small mb-0">
                <dt class="col-4 text-muted">Isolated Database</dt><dd class="col-8"><code>{{ $clinicInstance->db_database }}</code> ({{ $clinicInstance->db_driver }} @ {{ $clinicInstance->db_host }}:{{ $clinicInstance->db_port }})</dd>
                <dt class="col-4 text-muted">Database User</dt><dd class="col-8"><code>{{ $clinicInstance->db_username }}</code> (credentials encrypted at rest)</dd>
                <dt class="col-4 text-muted">Isolated Storage</dt><dd class="col-8"><code>{{ $clinicInstance->storage_path }}</code></dd>
                <dt class="col-4 text-muted">Env Config Path</dt><dd class="col-8"><code>{{ $clinicInstance->env_path }}</code></dd>
                <dt class="col-4 text-muted">Nginx Site Config</dt><dd class="col-8"><code>{{ $clinicInstance->nginx_config_path }}</code></dd>
                <dt class="col-4 text-muted">Provisioned At</dt><dd class="col-8">{{ $clinicInstance->provisioned_at?->format('d M Y H:i') }}</dd>
            </dl>
        </div>

        @if($nginxPreview)
            <div class="mc-card p-4">
                <h6 class="fw-bold mb-2">Generated Nginx Virtual Host Configuration</h6>
                <pre class="bg-dark text-light p-3 rounded-3 small mb-0"><code>{{ $nginxPreview }}</code></pre>
            </div>
        @endif
    </div>

    <div class="col-lg-5">
        <div class="mc-card p-4 mb-4">
            <h6 class="fw-bold mb-3">Lifecycle &amp; Operations</h6>
            <div class="d-flex gap-2 flex-wrap mb-3">
                <form method="POST" action="{{ route('central.clinics.backup', $clinicInstance) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-cloud-arrow-up me-1"></i> Trigger Backup Now</button>
                </form>

                @if($clinicInstance->status === 'active')
                    <form method="POST" action="{{ route('central.clinics.status', $clinicInstance) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="suspended">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Suspend Instance</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('central.clinics.status', $clinicInstance) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="active">
                        <button type="submit" class="btn btn-sm btn-success">Activate Instance</button>
                    </form>
                @endif
            </div>
            <a href="{{ route('central.clinics.index') }}" class="btn btn-sm btn-outline-secondary">Back to All Clinics</a>
        </div>

        <div class="mc-card p-4">
            <h6 class="fw-bold mb-3">Backup Snapshots</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Created</th>
                            <th>Size</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($clinicInstance->backups as $backup)
                            <tr class="small">
                                <td>
                                    <div class="fw-semibold">{{ $backup->created_at?->format('d M Y H:i') }}</div>
                                    <div class="text-muted text-truncate" style="max-width: 190px;">{{ $backup->file_path }}</div>
                                </td>
                                <td>{{ $backup->formattedSize() }}</td>
                                <td><span class="badge bg-success-subtle text-success-emphasis">{{ ucfirst($backup->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">No backups recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
