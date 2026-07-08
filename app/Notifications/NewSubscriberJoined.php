<?php

namespace App\Notifications;

use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class NewSubscriberJoined extends Notification implements ShouldQueue
{
    use Queueable;

    public Subscriber $subscriber;

    /**
     * Create a new notification instance.
     */
    public function __construct(Subscriber $subscriber)
    {
        $this->subscriber = $subscriber;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database']; // keeping it database like your other format
    }

    /**
     * Store notification in database.
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'body' => 'A new subscriber (' . $this->subscriber->email . ') has just joined ' . config('app.name') . '.',
            'request_id' => $this->subscriber->id,
            'user_id' => $notifiable->id,
            'head' => 'New Subscriber Alert',
            'type' => 'new_subscriber',
            'sender_id' => auth()->id() ?? null,
            'notifiable_type' => get_class($this->subscriber),
            'url' => '/admin/subscribers/' . $this->subscriber->id,
            'color' => 'success',
            'class' => 'custom-notification',
            'content' => 'Stay connected! We’ve got a new subscriber: ' . $this->subscriber->email,
        ];
    }

    /**
     * Array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [];
    }
}
