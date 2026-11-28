@extends('layouts.dashboard')

@section('title', 'Address Management - Medicare Clinic')

@section('dashboard-content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="mc-card p-4">
            <h4 class="mb-3">Saved Delivery Addresses</h4>
            @if($addresses->isEmpty())
                <p class="text-muted small mb-0">No addresses saved yet. Add a delivery address using the form.</p>
            @else
                <div class="d-grid gap-3">
                    @foreach($addresses as $address)
                        <div class="border rounded-3 p-3 {{ $address->is_default ? 'border-primary bg-primary bg-opacity-10' : '' }}">
                            <div class="d-flex justify-content-between align-items-start mb-1">
                                <div>
                                    <span class="badge bg-primary me-1">{{ $address->label }}</span>
                                    @if($address->is_default)
                                        <span class="badge bg-success">Default</span>
                                    @endif
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#editAddress{{ $address->id }}">Edit</button>
                                    @if(! $address->is_default)
                                        <form action="{{ route('patient.addresses.default', $address) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline-primary btn-sm">Set Default</button>
                                        </form>
                                    @endif
                                    <form action="{{ route('patient.addresses.destroy', $address) }}" method="POST" onsubmit="return confirm('Remove this address?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </div>
                            <div class="fw-bold">{{ $address->full_name }} ({{ $address->phone }})</div>
                            <div class="small text-secondary">{{ $address->formatted_address }}</div>

                            <div class="collapse mt-3 pt-3 border-top" id="editAddress{{ $address->id }}">
                                <form action="{{ route('patient.addresses.update', $address) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="row g-2">
                                        <div class="col-md-4">
                                            <input type="text" name="label" value="{{ $address->label }}" class="form-control form-control-sm" placeholder="Label" required>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" name="full_name" value="{{ $address->full_name }}" class="form-control form-control-sm" placeholder="Full Name" required>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="text" name="phone" value="{{ $address->phone }}" class="form-control form-control-sm" placeholder="Phone" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" name="address_line_1" value="{{ $address->address_line_1 }}" class="form-control form-control-sm" placeholder="Address Line 1" required>
                                        </div>
                                        <div class="col-md-6">
                                            <input type="text" name="address_line_2" value="{{ $address->address_line_2 }}" class="form-control form-control-sm" placeholder="Address Line 2">
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" name="city" value="{{ $address->city }}" class="form-control form-control-sm" placeholder="City" required>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" name="state" value="{{ $address->state }}" class="form-control form-control-sm" placeholder="State" required>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" name="postal_code" value="{{ $address->postal_code }}" class="form-control form-control-sm" placeholder="Postal Code" required>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" name="country" value="{{ $address->country }}" class="form-control form-control-sm" placeholder="Country" required>
                                        </div>
                                        <div class="col-12 d-flex justify-content-between align-items-center mt-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_default" value="1" id="editDefault{{ $address->id }}" @checked($address->is_default)>
                                                <label class="form-check-label small" for="editDefault{{ $address->id }}">Default address</label>
                                            </div>
                                            <button type="submit" class="btn btn-sm mc-btn-primary">Save Changes</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="mc-card p-4">
            <h4 class="mb-3">Add New Address</h4>
            <form action="{{ route('patient.addresses.store') }}" method="POST">
                @csrf
                <div class="row g-2">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Label</label>
                        <input type="text" name="label" value="{{ old('label', 'Home') }}" class="form-control" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="full_name" value="{{ old('full_name', auth()->user()->name) }}" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', auth()->user()->phone) }}" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Address Line 1</label>
                        <input type="text" name="address_line_1" value="{{ old('address_line_1') }}" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Address Line 2</label>
                        <input type="text" name="address_line_2" value="{{ old('address_line_2') }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">City</label>
                        <input type="text" name="city" value="{{ old('city') }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">State</label>
                        <input type="text" name="state" value="{{ old('state') }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Postal Code</label>
                        <input type="text" name="postal_code" value="{{ old('postal_code') }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Country</label>
                        <input type="text" name="country" value="{{ old('country', 'India') }}" class="form-control" required>
                    </div>
                    <div class="col-12 mt-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_default" value="1" id="addrDefault">
                            <label class="form-check-label small" for="addrDefault">Set as default address</label>
                        </div>
                    </div>
                    <div class="col-12 mt-3">
                        <button type="submit" class="btn mc-btn-primary w-100">Save Address</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
