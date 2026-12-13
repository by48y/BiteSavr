@php
    $userNotifications = auth()->user()->notifications()->latest()->limit(5)->get();
    $unreadNotificationCount = auth()->user()->unreadNotifications()->count();
@endphp

<details class="bs-notification-bell">
    <summary aria-label="Notifikasi, {{ $unreadNotificationCount }} belum dibaca">
        <span aria-hidden="true">🔔</span>
        @if ($unreadNotificationCount > 0)
            <span class="bs-notification-bell__count">{{ $unreadNotificationCount }}</span>
        @endif
    </summary>
    <div class="bs-notification-bell__panel" role="region" aria-label="Notifikasi terbaru">
        <h2>Notifikasi</h2>
        @forelse ($userNotifications as $notification)
            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                @csrf
                <button type="submit" class="bs-notification-bell__item">
                    <strong>{{ $notification->data['title'] ?? 'Pemberitahuan' }}</strong>
                    <span>{{ $notification->data['message'] ?? '' }}</span>
                    <small>{{ $notification->created_at->diffForHumans() }}</small>
                </button>
            </form>
        @empty
            <p>Belum ada notifikasi.</p>
        @endforelse
    </div>
</details>
