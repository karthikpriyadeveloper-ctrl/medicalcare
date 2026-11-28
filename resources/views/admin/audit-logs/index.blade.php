@extends('layouts.admin')

@section('title', 'Audit Logs - Medicare Clinic')
@section('page-title', 'Security & Clinical Audit Logs')

@section('content')
<div class="mc-card p-3 p-md-4 mb-4">
    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="User, action, model, IP...">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Event</label>
            <select name="event" class="form-select form-select-sm">
                <option value="">All Events</option>
                @foreach($events as $ev)
                    <option value="{{ $ev }}" @selected(request('event') === $ev)>{{ strtoupper($ev) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">Role</label>
            <select name="role" class="form-select form-select-sm">
                <option value="">All Roles</option>
                @foreach($roles as $r)
                    <option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold mb-1">From</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm flex-grow-1"><i class="bi bi-funnel me-1"></i>Filter</button>
            <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>
</div>

<div class="mc-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Timestamp</th>
                    <th>Actor</th>
                    <th>Event</th>
                    <th>Entity</th>
                    <th>Description</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="small text-muted text-nowrap">{{ $log->created_at?->format('d M Y, h:i:s A') }}</td>
                        <td class="small">
                            <div class="fw-semibold">{{ $log->user_name ?? 'System' }}</div>
                            @if($log->user_role)
                                <span class="badge bg-light text-dark border">{{ $log->user_role }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">{{ strtoupper($log->event) }}</span>
                        </td>
                        <td class="small">
                            {{ $log->shortModelName() }}
                            @if($log->auditable_id)
                                <span class="text-muted">#{{ $log->auditable_id }}</span>
                            @endif
                        </td>
                        <td class="small">{{ $log->description ?? '—' }}</td>
                        <td class="small text-muted">{{ $log->ip_address ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">No audit records match the selected criteria.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
        <div class="p-3 border-top">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection
