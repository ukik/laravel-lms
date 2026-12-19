<?php

namespace App\Modules\Core\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LearningActivityNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly ?int $organizationId,
        private readonly string $event,
        private readonly string $title,
        private readonly string $message,
        private readonly string $url,
        private readonly array $context = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $data = [
            'event' => $this->event,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'context' => $this->context,
        ];

        if ($this->organizationId !== null) {
            $data['organization_id'] = $this->organizationId;
        }

        return $data;
    }
}
