<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\SlackMessage;

class UserOrderNotification extends Notification
{
    use Queueable;
    protected $details;

    public function __construct($details)
    {
        $this->details = $details;
    }
    /**
     * Create a new notification instance.
     *
     * @return void
     */


    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
                    ->line('The introduction to the notification.')
                    ->action('Notification Action', url('/'))
                    ->line('Thank you for using our application!');
    }

    public function toDatabase($notifiable)
    {
        return [
            'body' => $this->details['body'],
            'request_id' => $this->details['request_id'],
            'user_id' => $this->details['user_id'],
            'head' => $this->details['head'],
            'type'  => $this->details['type'],
            'sender_id'  => $this->details['sender_id'],
            'notifiable_type'  => $this->details['notifiable_type'],
            'url' => $this->details['url'],
            'color' => $this->details['color'],
            'class' => $this->details['class'],
        ];
    }
    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            //
        ];
    }
}
