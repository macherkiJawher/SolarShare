<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Generic database notification for SolarShare interface events.
 */
class SolarShareNotification extends Notification
{
    public function __construct(
        private readonly string $title,
        private readonly string $message,
        private readonly string $event,
        private readonly string $url,
        private readonly string $icon,
        private readonly array $metadata = [],
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'event' => $this->event,
            'url' => $this->url,
            'icon' => $this->icon,
            'metadata' => $this->metadata,
        ];
    }
}
