@php
    $layout = auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.panel';
@endphp
@extends($layout)

@section('title', "Lab Order {$labOrder->order_number} - Medicare Clinic")
@section('page-title', "Lab Order — {$labOrder->order_number}")

@section('content')
<div class="mc-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $labOrder->patient?->name }} <span class="badge bg-light text-dark border">{{ $labOrder->patient?->patient_code }}</span></h5>
            <div class="small text-muted">
                Ordered by {{ $labOrder->orderedBy?->name ?? 'Doctor' }} · {{ $labOrder->created_at?->format('d M Y H:i') }}
                · Status: <span class="badge {{ $labOrder->statusBadgeClass() }}">{{ \App\Models\LabOrder::STATUSES[$labOrder->status] ?? $labOrder->status }}</span>
            </div>
            @if($labOrder->clinical_notes)
                <div class="small text-secondary mt-2"><strong>Clinical Notes:</strong> {{ $labOrder->clinical_notes }}</div>
            @endif
        </div>
        <div class="d-flex gap-2">
            @if($labOrder->status === 'ordered')
                @can('lab.manage')
                    <form method="POST" action="{{ route('lab.orders.collect', $labOrder) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn btn-sm btn-info text-white"><i class="bi bi-eyedropper me-1"></i> Mark Sample Collected</button>
                    </form>
                @endcan
            @endif
            @if($labOrder->report_path)
                <a href="{{ route('lab.orders.report', $labOrder) }}" data-no-loader class="btn btn-sm btn-success"><i class="bi bi-lock-fill me-1"></i> Download Private Report</a>
            @endif
            <a href="{{ route('lab.dashboard') }}" class="btn btn-sm btn-outline-secondary">Back to Lab Queue</a>
        </div>
    </div>
</div>

<div class="mc-card p-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-clipboard-data text-primary me-2"></i>Diagnostic Test Results</h5>

    @can('lab.manage')
        <form method="POST" action="{{ route('lab.orders.results', $labOrder) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="table-responsive mb-3">
                <table class="table table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Test</th>
                            <th>Normal Range</th>
                            <th>Result Value</th>
                            <th>Flag</th>
                            <th>Technician Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($labOrder->items as $item)
                            <tr class="small">
                                <td class="fw-semibold">{{ $item->test_name }}</td>
                                <td class="text-muted">{{ $item->normal_range ?? '—' }} {{ $item->unit }}</td>
                                <td>
                                    <input type="text" name="items[{{ $item->id }}][result_value]" value="{{ old("items.{$item->id}.result_value", $item->result_value) }}" class="form-control form-control-sm" placeholder="Enter value">
                                </td>
                                <td>
                                    <div class="form-check">
                                        <input type="checkbox" name="items[{{ $item->id }}][is_abnormal]" value="1" class="form-check-input" @checked($item->is_abnormal)>
                                        <label class="form-check-label text-danger">Abnormal</label>
                                    </div>
                                </td>
                                <td>
                                    <input type="text" name="items[{{ $item->id }}][technician_notes]" value="{{ old("items.{$item->id}.technician_notes", $item->technician_notes) }}" class="form-control form-control-sm" placeholder="Comments...">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-semibold mb-1">Upload Private Lab Report (PDF/Image)</label>
                    <input type="file" name="report_file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div class="col-md-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="mark_completed" value="1" id="markCompleted" @checked($labOrder->status === 'completed')>
                        <label class="form-check-label small fw-semibold" for="markCompleted">Verify &amp; Publish Final Report (Notifies Doctor &amp; Patient)</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Save Results</button>
                </div>
            </div>
        </form>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Test</th>
                        <th>Result</th>
                        <th>Normal Range</th>
                        <th>Status</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($labOrder->items as $item)
                        <tr class="small">
                            <td class="fw-semibold">{{ $item->test_name }}</td>
                            <td class="fw-bold {{ $item->is_abnormal ? 'text-danger' : 'text-success' }}">{{ $item->result_value ?? 'Pending' }} {{ $item->unit }}</td>
                            <td class="text-muted">{{ $item->normal_range ?? '—' }}</td>
                            <td>
                                @if($item->result_value)
                                    <span class="badge {{ $item->is_abnormal ? 'bg-danger' : 'bg-success' }}">{{ $item->is_abnormal ? 'Abnormal' : 'Normal' }}</span>
                                @else
                                    <span class="badge bg-light text-secondary border">Pending</span>
                                @endif
                            </td>
                            <td>{{ $item->technician_notes ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endcan
</div>
@endsection
