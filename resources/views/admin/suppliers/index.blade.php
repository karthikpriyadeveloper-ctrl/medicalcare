@extends('layouts.admin')

@section('title', 'Suppliers - Medicare Admin')
@section('page-title', 'Suppliers & Medicine Distributors')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="mc-card p-4">
            <h5 class="fw-bold mb-3">Registered Suppliers</h5>
            @forelse($suppliers as $supplier)
                <div class="border rounded-3 p-3 mb-3">
                    <form method="POST" action="{{ route('admin.suppliers.update', $supplier) }}">
                        @csrf
                        @method('PUT')
                        <div class="row g-2 mb-2">
                            <div class="col-md-4"><input type="text" name="name" value="{{ $supplier->name }}" class="form-control form-control-sm" required></div>
                            <div class="col-md-4"><input type="text" name="contact_person" value="{{ $supplier->contact_person }}" class="form-control form-control-sm" placeholder="Contact Person"></div>
                            <div class="col-md-4"><input type="text" name="phone" value="{{ $supplier->phone }}" class="form-control form-control-sm" placeholder="Phone"></div>
                            <div class="col-md-4"><input type="email" name="email" value="{{ $supplier->email }}" class="form-control form-control-sm" placeholder="Email"></div>
                            <div class="col-md-4"><input type="text" name="gst_number" value="{{ $supplier->gst_number }}" class="form-control form-control-sm" placeholder="GST / Tax ID"></div>
                            <div class="col-md-4"><input type="text" name="address" value="{{ $supplier->address }}" class="form-control form-control-sm" placeholder="Address"></div>
                            <div class="col-12"><input type="text" name="notes" value="{{ $supplier->notes }}" class="form-control form-control-sm" placeholder="Notes (Optional)"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <label class="mb-0">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" @checked($supplier->is_active)>
                                Active ({{ $supplier->medicines_count }} medicines · {{ $supplier->batches_count }} batches)
                            </label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                <button type="submit" form="delete-supplier-{{ $supplier->id }}" class="btn btn-sm btn-outline-danger">Delete</button>
                            </div>
                        </div>
                    </form>
                    <form id="delete-supplier-{{ $supplier->id }}" method="POST" action="{{ route('admin.suppliers.destroy', $supplier) }}" onsubmit="return confirm('Delete this supplier?');" class="d-none">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
            @empty
                <p class="text-muted small mb-0">No suppliers added yet.</p>
            @endforelse
            <div class="mt-3">{{ $suppliers->links() }}</div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="mc-card p-4">
            <h5 class="fw-bold mb-3">Add New Supplier</h5>
            <form method="POST" action="{{ route('admin.suppliers.store') }}" class="d-flex flex-column gap-2">
                @csrf
                <input type="text" name="name" class="form-control form-control-sm" placeholder="Supplier / Distributor Name *" required>
                <input type="text" name="contact_person" class="form-control form-control-sm" placeholder="Contact Person">
                <input type="text" name="phone" class="form-control form-control-sm" placeholder="Phone Number">
                <input type="email" name="email" class="form-control form-control-sm" placeholder="Email Address">
                <input type="text" name="gst_number" class="form-control form-control-sm" placeholder="GST / Registration No.">
                <textarea name="address" rows="2" class="form-control form-control-sm" placeholder="Full Address"></textarea>
                <button type="submit" class="btn btn-primary btn-sm mt-1">Add Supplier</button>
            </form>
        </div>
    </div>
</div>
@endsection
