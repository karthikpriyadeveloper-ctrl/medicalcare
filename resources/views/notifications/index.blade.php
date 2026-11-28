@php
    $layout = auth()->user()->isAdmin() || auth()->user()->isSuperAdmin()
        ? 'layouts.admin'
        : (auth()->user()->isStaff() ? 'layouts.panel' : 'layouts.dashboard');
@endphp

@extends($layout)

@section('title', 'Notifications - Medicare Clinic')
@section('page-title', 'Notifications Center')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h5 class="mb-0 fw-bold">Notifications</h5>
        <p class="text-muted small mb-0">You have <strong>{{ $unreadCount }}</strong> unread notification(s).</p>
    </div>
    @if($unreadCount > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-check2-all me-1"></i> Mark All as Read
            </button>
        </form>
    @endif
</div>

<div class="mc-card overflow-hidden">
    <div class="list-group list-group-flush">
        @forelse($notifications as $notification)
            @php
                $severity = $notification->data['severity'] ?? 'info';
                $badgeMap = [
                    'info' => 'bg-info-subtle text-info-emphasis',
                    'success' => 'bg-success-subtle text-success-emphasis',
                    'warning' => 'bg-warning-subtle text-warning-emphasis',
                    'danger' => 'bg-danger-subtle text-danger-emphasis',
                ];
                $isUnread = $notification->read_at === null;
            @endphp
            <div class="list-group-item p-3 p-md-4 {{ $isUnread ? 'bg-primary-subtle bg-opacity-10' : '' }}">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            @if($isUnread)
                                <span class="badge bg-primary rounded-pill">New</span>
                            @endif
                            <span class="badge {{ $badgeMap[$severity] ?? 'bg-light text-dark' }}">{{ strtoupper($notification->data['category'] ?? 'alert') }}</span>
                            <span class="fw-bold">{{ $notification->data['title'] ?? 'Notification' }}</span>
                        </div>
                        <p class="mb-1 small text-secondary">{{ $notification->data['message'] ?? '' }}</p>
                        <small class="text-muted">{{ $notification->created_at?->diffForHumans() }}</small>
                    </div>
                    <div class="d-flex gap-2">
                        @if(! empty($notification->data['action_url']))
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <input type="hidden" name="redirect" value="1">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Open</button>
                            </form>
                        @endif
                        @if($isUnread)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary">Mark Read</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="p-5 text-center text-muted">
                <i class="bi bi-bell-slash fs-2 d-block mb-2"></i>
                No notifications yet.
            </div>
        @endforelse
    </div>
    @if($notifications->hasPages())
        <div class="p-3 border-top">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection
