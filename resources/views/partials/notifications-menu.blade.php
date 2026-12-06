<button
    class="btn ss-notification-toggle dropdown-toggle"
    id="{{ $notificationsMenuId }}"
    type="button"
    data-bs-toggle="dropdown"
    aria-expanded="false"
    aria-label="Notifications : {{ $unreadNotificationsCount }} non lue{{ $unreadNotificationsCount === 1 ? '' : 's' }}"
>
    <span class="ss-notification-bell" aria-hidden="true">
        <svg class="bi bi-bell-fill" xmlns="http://www.w3.org/2000/svg" width="21" height="21" fill="currentColor" viewBox="0 0 16 16">
            <path d="M8 16a2 2 0 0 0 2-2H6a2 2 0 0 0 2 2m.995-14.901a1 1 0 1 0-1.99 0A5.002 5.002 0 0 0 3 6c0 1.098-.5 6-2 7h14c-1.5-1-2-5.902-2-7a5.002 5.002 0 0 0-4.005-4.901"/>
        </svg>
        @if ($unreadNotificationsCount > 0)
            <span class="ss-notification-count">{{ $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount }}</span>
        @endif
    </span>
    <span class="ss-notification-mobile-label">Notifications</span>
</button>

<ul class="dropdown-menu dropdown-menu-end ss-dropdown ss-notification-menu" aria-labelledby="{{ $notificationsMenuId }}">
    <li class="ss-notification-menu-heading">
        <span class="fw-bold">Notifications</span>
        <span class="small text-body-secondary">{{ $unreadNotificationsCount }} non lue{{ $unreadNotificationsCount === 1 ? '' : 's' }}</span>
    </li>
    @forelse ($recentUnreadNotifications as $notification)
        @php
            $isSafeNotificationLink = in_array($notification->getKey(), $safeRecentUnreadNotificationIds, true);
        @endphp
        <li>
            @if ($isSafeNotificationLink)
                <a class="dropdown-item ss-notification-preview" href="{{ route('notifications.open', $notification) }}">
                    @include('partials._notification-preview-content', ['notification' => $notification])
                </a>
            @else
                <div class="dropdown-item ss-notification-preview">
                    @include('partials._notification-preview-content', ['notification' => $notification])
                </div>
            @endif
        </li>
    @empty
        <li><p class="ss-notification-empty mb-0">Vous êtes à jour.</p></li>
    @endforelse
    <li><a class="dropdown-item ss-notification-all-link" href="{{ route('notifications.index') }}">Voir toutes mes notifications</a></li>
</ul>
