<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AssociationAnnouncement extends Notification
{
    public function __construct(public string $message, public ?string $announcementId = null) {}

    public function via(object $user): array
    {
        return ['database'];
    }

    public function toArray(object $user): array
    {
        return ['message' => $this->message, 'announcement_id' => $this->announcementId];
    }
}
