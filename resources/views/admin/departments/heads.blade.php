@extends('layouts.admin')

@section('title', 'Department Head Assignment - Medicare Admin')
@section('page-title', 'Department Head Assignment')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Assign Department Head Doctors</h5>
        <p class="text-muted small mb-0">Head Doctor assignment is optional. Create Departments and Doctors first, then link them here.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.departments.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-diagram-3 me-1"></i>Manage Departments</a>
        <a href="{{ route('admin.doctors.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-person-plus me-1"></i>Add Doctor</a>
    </div>
</div>

@if($departments->isEmpty())
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div><i class="bi bi-exclamation-triangle me-2"></i>No departments exist yet. Create at least one Department before assigning Head Doctors.</div>
        <a href="{{ route('admin.departments.index') }}" class="btn btn-sm btn-warning">Create Department</a>
    </div>
@elseif($doctors->isEmpty())
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div><i class="bi bi-exclamation-triangle me-2"></i>No doctors exist yet. Add Doctors first, then return here to assign a Head Doctor to each Department.</div>
        <a href="{{ route('admin.doctors.create') }}" class="btn btn-sm btn-warning">Add Doctor</a>
    </div>
@endif

@if($departments->isNotEmpty())
    <div class="mc-card p-4">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Department</th>
                        <th>Doctors in Dept</th>
                        <th>Current Head Doctor</th>
                        <th style="min-width: 320px;">Assign / Change Head Doctor</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($departments as $dept)
                        <tr>
                            <td><span class="badge bg-light text-dark border">{{ $dept->code }}</span></td>
                            <td>
                                <div class="fw-semibold">{{ $dept->name }}</div>
                                @if($dept->specialization)
                                    <small class="text-muted">{{ $dept->specialization }}</small>
                                @endif
                            </td>
                            <td>{{ $dept->doctors_count }}</td>
                            <td>
                                @if($dept->headDoctor)
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">
                                        {{ $dept->headDoctor->name }}
                                    </span>
                                @else
                                    <span class="text-muted small">Not assigned</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.departments.assign-head', $dept) }}" class="d-flex gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="head_doctor_id" class="form-select form-select-sm" @disabled($doctors->isEmpty())>
                                        <option value="">-- Unassigned (Optional) --</option>
                                        @foreach($doctors as $doc)
                                            <option value="{{ $doc->id }}" @selected($dept->head_doctor_id === $doc->id)>
                                                {{ $doc->name }} ({{ $doc->specialization }})@if($doc->department_id === $dept->id) ★@endif
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-primary" @disabled($doctors->isEmpty())>Save</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
