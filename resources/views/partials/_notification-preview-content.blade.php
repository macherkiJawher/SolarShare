<span class="d-block fw-bold ss-notification-preview-title">{{ $notification->data['title'] ?? 'Notification' }}</span>
<span class="d-block small text-body-secondary ss-notification-preview-message">{{ $notification->data['message'] ?? '' }}</span>
<time class="d-block mt-1 small text-body-secondary" datetime="{{ $notification->created_at->toIso8601String() }}">
    {{ $notification->created_at->diffForHumans() }}
</time>
