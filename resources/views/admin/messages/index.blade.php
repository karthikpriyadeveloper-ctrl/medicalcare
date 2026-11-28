@extends('layouts.admin')

@section('title', 'Contact Messages - Medicare Admin')
@section('page-title', 'Manage Contact Messages')

@section('content')
<div class="mc-card p-4">
    <form action="{{ route('admin.messages.index') }}" method="GET" class="d-flex gap-2 mb-4" style="max-width: 320px;">
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All Messages</option>
            <option value="unread" @selected(request('status') === 'unread')>Unread</option>
            <option value="read" @selected(request('status') === 'read')>Read</option>
            <option value="replied" @selected(request('status') === 'replied')>Replied</option>
        </select>
    </form>

    @forelse($messages as $msg)
        <div class="border rounded-3 p-3 mb-3 {{ $msg->status === 'unread' ? 'border-primary bg-primary bg-opacity-10' : '' }}">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <div>
                    <div class="fw-bold">{{ $msg->subject }}</div>
                    <div class="small text-muted">From: {{ $msg->name }} ({{ $msg->email }} {{ $msg->phone ? '• ' . $msg->phone : '' }}) &bull; {{ $msg->created_at->format('d M Y, h:i A') }}</div>
                </div>
                <span class="badge bg-secondary text-uppercase">{{ $msg->status }}</span>
            </div>
            <p class="small text-dark mb-3">{{ $msg->message }}</p>

            <div class="d-flex flex-wrap gap-2 align-items-end">
                <form action="{{ route('admin.messages.update', $msg) }}" method="POST" class="row g-2 flex-grow-1">
                    @csrf
                    @method('PATCH')
                    <div class="col-md-3">
                        <select name="status" class="form-select form-select-sm">
                            <option value="unread" @selected($msg->status === 'unread')>Unread</option>
                            <option value="read" @selected($msg->status === 'read')>Read</option>
                            <option value="replied" @selected($msg->status === 'replied')>Replied</option>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <input type="text" name="admin_reply" value="{{ $msg->admin_reply }}" class="form-control form-control-sm" placeholder="Internal reply / resolution note...">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100">Update</button>
                    </div>
                </form>
                <form action="{{ route('admin.messages.destroy', $msg) }}" method="POST" onsubmit="return confirm('Delete message?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        </div>
    @empty
        <p class="text-muted text-center py-4 mb-0">No contact messages found.</p>
    @endforelse
    <div class="mt-3">{{ $messages->links() }}</div>
</div>
@endsection
