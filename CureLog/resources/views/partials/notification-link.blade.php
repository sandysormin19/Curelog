@php($unreadCount = auth()->user()->unreadNotifications()->count())

<a href="{{ route('notifications.index') }}" class="btn btn-outline btn-small">
    Notifikasi
    @if ($unreadCount > 0)
        <span class="nav-badge">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
    @endif
</a>
