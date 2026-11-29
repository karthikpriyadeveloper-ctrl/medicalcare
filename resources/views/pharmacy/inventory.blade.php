@php
    $layout = auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.panel';
@endphp
@extends($layout)

@section('title', 'Medicine & Pharmacy Inventory - Medicare Clinic')
@section('page-title', 'Medicine Management (Add / Edit / Delete / Batches)')

@section('content')
@can('pharmacy.manage')
<div class="mc-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-plus-circle text-primary me-2"></i>Add New Medicine / Tablet / Injection</h5>
        @if($suppliers->isEmpty())
            <span class="small text-muted">No suppliers yet (optional). <a href="{{ route('admin.suppliers.index') }}">Add Suppliers</a></span>
        @endif
    </div>
    <form method="POST" action="{{ route('pharmacy.medicines.store') }}" class="row g-2">
        @csrf
        <div class="col-md-2"><input type="text" name="sku" value="{{ old('sku') }}" class="form-control form-control-sm" placeholder="SKU (MED-001) *" required></div>
        <div class="col-md-3"><input type="text" name="name" value="{{ old('name') }}" class="form-control form-control-sm" placeholder="Medicine Name *" required></div>
        <div class="col-md-2"><input type="text" name="brand" value="{{ old('brand') }}" class="form-control form-control-sm" placeholder="Brand"></div>
        <div class="col-md-3"><input type="text" name="generic_name" value="{{ old('generic_name') }}" class="form-control form-control-sm" placeholder="Generic Name"></div>
        <div class="col-md-2">
            <select name="category" class="form-select form-select-sm" required>
                @foreach(['Tablet', 'Capsule', 'Syrup', 'Injection', 'Nebulization', 'Dressing', 'Drops', 'Ointment', 'Powder'] as $cat)
                    <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><input type="text" name="strength" value="{{ old('strength') }}" class="form-control form-control-sm" placeholder="Strength (500mg)"></div>
        <div class="col-md-2"><input type="text" name="default_dosage" value="{{ old('default_dosage') }}" class="form-control form-control-sm" placeholder="Dosage (1-0-1)"></div>
        <div class="col-md-2"><input type="text" name="default_timing" value="{{ old('default_timing') }}" class="form-control form-control-sm" placeholder="Timing (After Food)"></div>
        <div class="col-md-2"><input type="text" name="default_duration" value="{{ old('default_duration') }}" class="form-control form-control-sm" placeholder="Duration (5 Days)"></div>
        <div class="col-md-2"><input type="text" name="manufacturer" value="{{ old('manufacturer') }}" class="form-control form-control-sm" placeholder="Manufacturer"></div>
        <div class="col-md-2">
            <select name="supplier_id" class="form-select form-select-sm">
                <option value="">Supplier (Optional)</option>
                @foreach($suppliers as $sup)
                    <option value="{{ $sup->id }}" @selected((string) old('supplier_id') === (string) $sup->id)>{{ $sup->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><input type="number" step="0.01" min="0" name="purchase_price" value="{{ old('purchase_price') }}" class="form-control form-control-sm" placeholder="Purchase ₹"></div>
        <div class="col-md-2"><input type="number" step="0.01" min="0" name="unit_price" value="{{ old('unit_price') }}" class="form-control form-control-sm" placeholder="Selling ₹ *" required></div>
        <div class="col-md-1"><input type="number" min="0" name="reorder_level" value="{{ old('reorder_level', 20) }}" class="form-control form-control-sm" placeholder="Min *" required></div>
        <div class="col-md-2"><input type="text" name="initial_batch_number" value="{{ old('initial_batch_number') }}" class="form-control form-control-sm" placeholder="Batch # (opt)"></div>
        <div class="col-md-1"><input type="number" min="1" name="initial_quantity" value="{{ old('initial_quantity') }}" class="form-control form-control-sm" placeholder="Qty"></div>
        <div class="col-md-2"><input type="date" min="{{ now()->toDateString() }}" name="initial_expiry_date" value="{{ old('initial_expiry_date') }}" class="form-control form-control-sm"></div>
        <div class="col-md-1 d-flex align-items-center">
            <div class="form-check"><input type="hidden" name="requires_prescription" value="0"><input type="checkbox" name="requires_prescription" value="1" class="form-check-input" id="rxReq" @checked(old('requires_prescription'))><label class="form-check-label small" for="rxReq">Rx</label></div>
        </div>
        <div class="col-md-1"><button type="submit" class="btn btn-primary btn-sm w-100">Add</button></div>
    </form>
</div>
@endcan

<div class="mc-card p-4">
    <form method="GET" action="{{ route('pharmacy.inventory') }}" class="row g-2 mb-3">
        <div class="col-md-5"><input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search medicine, brand, generic, SKU..."></div>
        <div class="col-md-3">
            <select name="category" class="form-select form-select-sm">
                <option value="">All Forms</option>
                @foreach(['Tablet', 'Capsule', 'Syrup', 'Injection', 'Nebulization', 'Dressing', 'Drops', 'Ointment', 'Powder'] as $cat)
                    <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary btn-sm">Filter</button>
            <a href="{{ route('pharmacy.dashboard') }}" class="btn btn-outline-secondary btn-sm">Dispensing Desk</a>
        </div>
    </form>

    @forelse($medicines as $med)
        @php($stock = $med->availableStock())
        <div class="border rounded-3 p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <span class="badge bg-light text-dark border me-1">{{ $med->category }}</span>
                    <strong>{{ $med->name }}</strong>
                    @if($med->strength) <span class="text-muted small">{{ $med->strength }}</span> @endif
                    <span class="badge {{ $med->isLowStock() ? 'bg-danger-subtle text-danger-emphasis' : 'bg-success-subtle text-success-emphasis' }} ms-1">{{ $stock }} in stock</span>
                </div>
                <div class="small text-muted">
                    SKU: {{ $med->sku }} · Buy: ₹{{ number_format((float) $med->purchase_price, 2) }} · Sell: <strong>₹{{ number_format((float) $med->unit_price, 2) }}</strong>
                    @if($med->supplier) · Supplier: {{ $med->supplier->name }} @endif
                </div>
            </div>

            @can('pharmacy.manage')
                <form method="POST" action="{{ route('pharmacy.medicines.update', $med) }}" class="row g-2 mb-2">
                    @csrf
                    @method('PUT')
                    <div class="col-md-2"><input type="text" name="sku" value="{{ $med->sku }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><input type="text" name="name" value="{{ $med->name }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><input type="text" name="brand" value="{{ $med->brand }}" class="form-control form-control-sm" placeholder="Brand"></div>
                    <div class="col-md-2"><input type="text" name="generic_name" value="{{ $med->generic_name }}" class="form-control form-control-sm" placeholder="Generic"></div>
                    <div class="col-md-2">
                        <select name="category" class="form-select form-select-sm" required>
                            @foreach(['Tablet', 'Capsule', 'Syrup', 'Injection', 'Nebulization', 'Dressing', 'Drops', 'Ointment', 'Powder'] as $cat)
                                <option value="{{ $cat }}" @selected($med->category === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2"><input type="text" name="strength" value="{{ $med->strength }}" class="form-control form-control-sm" placeholder="Strength"></div>
                    <div class="col-md-2"><input type="text" name="default_dosage" value="{{ $med->default_dosage }}" class="form-control form-control-sm" placeholder="Dosage"></div>
                    <div class="col-md-2"><input type="text" name="default_timing" value="{{ $med->default_timing }}" class="form-control form-control-sm" placeholder="Timing"></div>
                    <div class="col-md-2"><input type="text" name="default_duration" value="{{ $med->default_duration }}" class="form-control form-control-sm" placeholder="Duration"></div>
                    <div class="col-md-2"><input type="text" name="manufacturer" value="{{ $med->manufacturer }}" class="form-control form-control-sm" placeholder="Manufacturer"></div>
                    <div class="col-md-2">
                        <select name="supplier_id" class="form-select form-select-sm">
                            <option value="">No Supplier</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" @selected($med->supplier_id === $sup->id)>
                                    {{ $sup->name }}@unless($sup->is_active) (Inactive)@endunless
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2"><input type="number" step="0.01" min="0" name="purchase_price" value="{{ $med->purchase_price }}" class="form-control form-control-sm" title="Purchase Price"></div>
                    <div class="col-md-2"><input type="number" step="0.01" min="0" name="unit_price" value="{{ $med->unit_price }}" class="form-control form-control-sm" title="Selling Price" required></div>
                    <div class="col-md-2"><input type="number" min="0" name="reorder_level" value="{{ $med->reorder_level }}" class="form-control form-control-sm" title="Reorder Level" required></div>
                    <div class="col-md-4 d-flex align-items-center gap-3 small">
                        <label class="mb-0">
                            <input type="hidden" name="requires_prescription" value="0">
                            <input type="checkbox" name="requires_prescription" value="1" @checked($med->requires_prescription)> Rx Only
                        </label>
                        <label class="mb-0">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked($med->is_active)> Active
                        </label>
                    </div>
                    <div class="col-md-2 d-flex justify-content-end">
                        <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                    </div>
                </form>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top small">
                    <div class="d-flex flex-wrap gap-1 align-items-center">
                        @foreach($med->batches as $batch)
                            <span class="badge {{ $batch->isExpired() ? 'bg-dark text-white' : ($batch->isExpiringSoon() ? 'bg-danger-subtle text-danger-emphasis' : 'bg-light text-dark border') }}">
                                {{ $batch->batch_number }}: {{ $batch->quantity_available }} (Exp {{ $batch->expiry_date?->format('d M Y') }})
                            </span>
                        @endforeach
                    </div>
                    <div class="d-flex gap-1 align-items-center flex-wrap">
                        <form method="POST" action="{{ route('pharmacy.batches.store', $med) }}" class="d-flex gap-1">
                            @csrf
                            <input type="text" name="batch_number" class="form-control form-control-sm" style="width: 90px;" placeholder="Batch #" required>
                            <input type="number" name="quantity_received" class="form-control form-control-sm" style="width: 65px;" placeholder="Qty" min="1" required>
                            <input type="date" min="{{ now()->toDateString() }}" name="expiry_date" class="form-control form-control-sm" style="width: 130px;" required>
                            <button type="submit" class="btn btn-sm btn-success">+ Stock</button>
                        </form>
                        <form method="POST" action="{{ route('pharmacy.medicines.destroy', $med) }}" onsubmit="return confirm('Delete this medicine and its batches?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </div>
            @endcan
        </div>
    @empty
        <div class="text-center text-muted py-4">No medicines added yet. Use the form above to add medicines dynamically.</div>
    @endforelse
    <div class="mt-3">{{ $medicines->links() }}</div>
</div>
@endsection
