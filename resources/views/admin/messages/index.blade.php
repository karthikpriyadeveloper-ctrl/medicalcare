@extends('layouts.admin')

@section('title', 'Contact Form Messages - Admin Panel')
@section('page-title', 'Contact Form Inquiries')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <a href="{{ route('admin.contact-info.edit') }}" class="btn btn-sm btn-outline-secondary rounded-3">
        <i class="bi bi-arrow-left me-1"></i>Back to Contact Information
    </a>
    <form method="GET" class="d-flex gap-2">
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All Messages</option>
            <option value="unread" @selected(request('status') === 'unread')>Unread</option>
            <option value="read" @selected(request('status') === 'read')>Read</option>
            <option value="replied" @selected(request('status') === 'replied')>Replied</option>
        </select>
    </form>
</div>

<div class="d-grid gap-3">
    @forelse($messages as $msg)
        <div class="mc-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <div>
                    <h6 class="mb-1 fw-bold">{{ $msg->subject }}</h6>
                    <div class="small text-muted">
                        From <strong>{{ $msg->name }}</strong> · {{ $msg->email }}
                        @if($msg->phone) · {{ $msg->phone }} @endif
                        · {{ $msg->created_at->format('d M Y, h:i A') }}
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge rounded-pill {{ $msg->status === 'unread' ? 'bg-warning-subtle text-warning-emphasis' : ($msg->status === 'replied' ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis') }}">
                        {{ ucfirst($msg->status) }}
                    </span>
                    <form action="{{ route('admin.messages.destroy', $msg) }}" method="POST" onsubmit="return confirm('Delete this message?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">Delete</button>
                    </form>
                </div>
            </div>

            <p class="small mb-3 p-3 rounded-3 bg-light-subtle border">{{ $msg->message }}</p>

            <form action="{{ route('admin.messages.update', $msg) }}" method="POST" class="row g-2 align-items-end">
                @csrf
                @method('PATCH')
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="unread" @selected($msg->status === 'unread')>Unread</option>
                        <option value="read" @selected($msg->status === 'read')>Read</option>
                        <option value="replied" @selected($msg->status === 'replied')>Replied (Send Email)</option>
                    </select>
                </div>
                <div class="col-md-7">
                    <label class="form-label small fw-semibold mb-1">Admin Reply / Note</label>
                    <input type="text" name="admin_reply" value="{{ $msg->admin_reply }}" class="form-control form-control-sm" placeholder="Optional reply sent when status is Replied">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100 rounded-3">Update</button>
                </div>
            </form>
        </div>
    @empty
        <div class="mc-card p-5 text-center text-muted">No contact inquiries found.</div>
    @endforelse
</div>

<div class="mt-3">{{ $messages->links() }}</div>
@endsection
