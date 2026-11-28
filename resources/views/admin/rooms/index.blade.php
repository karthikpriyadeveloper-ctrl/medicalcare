@extends('layouts.admin')

@section('title', 'Rooms & Beds - Medicare Admin')
@section('page-title', 'Clinic Rooms & Bed Allocation')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Total Rooms" :value="$stats['total_rooms']" icon="bi-door-open" color="primary" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Total Beds" :value="$stats['total_beds']" icon="bi-hospital" color="info" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Available Beds" :value="$stats['available_beds']" icon="bi-check-circle" color="success" /></div>
    <div class="col-sm-6 col-xl-3"><x-stat-card title="Occupied Beds" :value="$stats['occupied_beds']" icon="bi-person-fill-lock" color="warning" /></div>
</div>

<div class="mc-card p-4 mb-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-plus-circle text-primary me-2"></i>Add New Room</h5>
    <form method="POST" action="{{ route('admin.rooms.store') }}" class="row g-2">
        @csrf
        <div class="col-md-2"><input type="text" name="room_number" class="form-control form-control-sm" placeholder="Room # (R-101) *" required></div>
        <div class="col-md-2"><input type="text" name="name" class="form-control form-control-sm" placeholder="Room Name *" required></div>
        <div class="col-md-2">
            <select name="room_type" class="form-select form-select-sm" required>
                @foreach(\App\Models\ClinicRoom::ROOM_TYPES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="department_id" class="form-select form-select-sm">
                <option value="">Department (Opt)</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-1"><input type="text" name="floor" class="form-control form-control-sm" placeholder="Floor"></div>
        <div class="col-md-1"><input type="number" name="bed_capacity" value="1" min="0" class="form-control form-control-sm" title="Bed Capacity" required></div>
        <div class="col-md-1"><input type="number" step="0.01" name="daily_charge" value="0" min="0" class="form-control form-control-sm" title="Daily Charge ₹" required></div>
        <input type="hidden" name="status" value="available">
        <input type="hidden" name="auto_create_beds" value="1">
        <div class="col-md-1"><button type="submit" class="btn btn-primary btn-sm w-100">Add</button></div>
    </form>
</div>

<div class="mc-card p-4">
    <h5 class="fw-bold mb-3">Rooms &amp; Beds Directory</h5>
    @forelse($rooms as $room)
        <div class="border rounded-3 p-3 mb-3">
            <form method="POST" action="{{ route('admin.rooms.update', $room) }}" class="row g-2 align-items-center mb-3">
                @csrf
                @method('PUT')
                <div class="col-md-1"><input type="text" name="room_number" value="{{ $room->room_number }}" class="form-control form-control-sm fw-bold" required></div>
                <div class="col-md-2"><input type="text" name="name" value="{{ $room->name }}" class="form-control form-control-sm" required></div>
                <div class="col-md-2">
                    <select name="room_type" class="form-select form-select-sm">
                        @foreach(\App\Models\ClinicRoom::ROOM_TYPES as $key => $label)
                            <option value="{{ $key }}" @selected($room->room_type === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="department_id" class="form-select form-select-sm">
                        <option value="">No Dept</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected($room->department_id === $dept->id)>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1"><input type="number" name="bed_capacity" value="{{ $room->bed_capacity }}" min="0" class="form-control form-control-sm" required></div>
                <div class="col-md-1"><input type="number" step="0.01" name="daily_charge" value="{{ $room->daily_charge }}" min="0" class="form-control form-control-sm" required></div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        @foreach(\App\Models\ClinicRoom::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($room->status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="hidden" name="is_active" value="1">
                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                    <button type="submit" form="delete-room-{{ $room->id }}" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </div>
            </form>
            <form id="delete-room-{{ $room->id }}" method="POST" action="{{ route('admin.rooms.destroy', $room) }}" onsubmit="return confirm('Delete this room and its beds?');" class="d-none">
                @csrf
                @method('DELETE')
            </form>

            <div class="bg-light rounded p-2">
                <div class="small fw-semibold mb-2">Beds in {{ $room->room_number }} ({{ $room->beds->count() }})</div>
                @foreach($room->beds as $bed)
                    <form method="POST" action="{{ route('admin.beds.update', $bed) }}" class="row g-2 align-items-center mb-1 small">
                        @csrf
                        @method('PUT')
                        <div class="col-md-2 fw-bold">{{ $bed->bed_number }}</div>
                        <div class="col-md-3">
                            <select name="status" class="form-select form-select-sm">
                                @foreach(\App\Models\ClinicBed::STATUSES as $key => $label)
                                    <option value="{{ $key }}" @selected($bed->status === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <select name="patient_id" class="form-select form-select-sm">
                                <option value="">No Patient Assigned</option>
                                @foreach($patients as $pat)
                                    <option value="{{ $pat->id }}" @selected($bed->patient_id === $pat->id)>{{ $pat->name }} ({{ $pat->patient_code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-1">
                            <button type="submit" class="btn btn-sm btn-outline-success py-0">Update Bed</button>
                            <button type="submit" form="delete-bed-{{ $bed->id }}" class="btn btn-sm btn-outline-danger py-0"><i class="bi bi-x"></i></button>
                        </div>
                    </form>
                    <form id="delete-bed-{{ $bed->id }}" method="POST" action="{{ route('admin.beds.destroy', $bed) }}" class="d-none">
                        @csrf
                        @method('DELETE')
                    </form>
                @endforeach

                <form method="POST" action="{{ route('admin.rooms.beds.store', $room) }}" class="d-flex gap-2 mt-2">
                    @csrf
                    <input type="text" name="bed_number" class="form-control form-control-sm" style="max-width: 140px;" placeholder="New Bed #" required>
                    <input type="hidden" name="status" value="available">
                    <button type="submit" class="btn btn-sm btn-outline-primary py-0">+ Add Bed</button>
                </form>
            </div>
        </div>
    @empty
        <p class="text-muted small mb-0">No rooms configured yet.</p>
    @endforelse
    <div class="mt-3">{{ $rooms->links() }}</div>
</div>
@endsection
