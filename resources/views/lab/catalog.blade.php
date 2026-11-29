@php
    $layout = auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.panel';
@endphp
@extends($layout)

@section('title', 'Lab Test Catalog - Medicare Clinic')
@section('page-title', 'Diagnostic Laboratory Test Catalog (Add / Edit / Delete)')

@section('content')
@can('lab.manage')
<div class="mc-card p-4 mb-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-plus-circle text-primary me-2"></i>Add Lab Test to Catalog</h5>
    <form method="POST" action="{{ route('lab.catalog.store') }}" class="row g-2">
        @csrf
        <div class="col-md-2"><input type="text" name="code" class="form-control form-control-sm" placeholder="Code (CBC) *" required></div>
        <div class="col-md-3"><input type="text" name="name" class="form-control form-control-sm" placeholder="Test Name *" required></div>
        <div class="col-md-2"><input type="text" name="category" value="Biochemistry" class="form-control form-control-sm" placeholder="Category *" required></div>
        <div class="col-md-2"><input type="text" name="sample_type" value="Blood" class="form-control form-control-sm" placeholder="Sample *" required></div>
        <div class="col-md-3"><input type="text" name="normal_range" class="form-control form-control-sm" placeholder="Normal Range"></div>
        <div class="col-md-2"><input type="text" name="unit" class="form-control form-control-sm" placeholder="Unit (mg/dL)"></div>
        <div class="col-md-2"><input type="number" step="0.01" name="price" class="form-control form-control-sm" placeholder="₹ Price *" required></div>
        <div class="col-md-2"><input type="number" name="turnaround_hours" value="12" class="form-control form-control-sm" placeholder="TAT (hrs) *" required></div>
        <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Add Test</button></div>
    </form>
</div>
@endcan

<div class="mc-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Available Diagnostic Tests</h5>
        <a href="{{ route('lab.dashboard') }}" class="btn btn-sm btn-outline-secondary">Back to Lab Queue</a>
    </div>

    @forelse($tests as $test)
        <div class="border rounded-3 p-3 mb-2">
            @can('lab.manage')
                <form method="POST" action="{{ route('lab.catalog.update', $test) }}" class="row g-2 align-items-center">
                    @csrf
                    @method('PUT')
                    <div class="col-md-1"><input type="text" name="code" value="{{ $test->code }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><input type="text" name="name" value="{{ $test->name }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><input type="text" name="category" value="{{ $test->category }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-1"><input type="text" name="sample_type" value="{{ $test->sample_type }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-1"><input type="text" name="normal_range" value="{{ $test->normal_range }}" class="form-control form-control-sm" placeholder="Range"></div>
                    <div class="col-md-1"><input type="text" name="unit" value="{{ $test->unit }}" class="form-control form-control-sm" placeholder="Unit"></div>
                    <div class="col-md-1"><input type="number" step="0.01" min="0" name="price" value="{{ $test->price }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-1"><input type="number" min="1" name="turnaround_hours" value="{{ $test->turnaround_hours }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-1 small">
                        <label class="mb-0">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked($test->is_active)> Act
                        </label>
                    </div>
                    <div class="col-md-1 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                        <button type="submit" form="delete-lab-test-{{ $test->id }}" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </div>
                </form>
                <form id="delete-lab-test-{{ $test->id }}" method="POST" action="{{ route('lab.catalog.destroy', $test) }}" onsubmit="return confirm('Delete this lab test?');" class="d-none">
                    @csrf
                    @method('DELETE')
                </form>
            @else
                <div class="small"><strong>{{ $test->code }}</strong> — {{ $test->name }} ({{ $test->category }}, ₹{{ number_format((float) $test->price, 2) }})</div>
            @endcan
        </div>
    @empty
        <div class="text-center text-muted py-4">No lab tests configured yet.</div>
    @endforelse
    <div class="mt-3">{{ $tests->links() }}</div>
</div>
@endsection
