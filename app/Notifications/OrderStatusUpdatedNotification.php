<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class OrderStatusUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public Order $order;
    public string $status;

    /**
     * Create a new notification instance.
     */
    public function __construct(Order $order, string $status)
    {
        $this->order  = $order;
        $this->status = $status;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Store notification in database.
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'body' => 'Your order #' . $this->order->id . ' status has been updated to ' . ucfirst($this->status) . '.',
            'request_id' => $this->order->id,
            'user_id' => $notifiable->id,
            'head' => 'Order Status Updated',
            'type' => 'order_status_update',
            'sender_id' => auth()->id() ?? null,
            'notifiable_type' => get_class($this->order),
            'url' => '/orders/' . $this->order->id,
            'color' => $this->getStatusColor($this->status),
            'class' => 'order-status-notification',
            'content' => 'Order #' . $this->order->id . ' is now ' . ucfirst($this->status) . '.',
        ];
    }

    /**
     * Optional: return array representation.
     */
    public function toArray(object $notifiable): array
    {
        return [];
    }

    /**
     * Helper to map status to color.
     */
    private function getStatusColor(string $status): string
    {
        return match ($status) {
            'pending'    => 'warning',
            'processing' => 'info',
            'shipped'    => 'primary',
            'delivered'  => 'success',
            'cancelled'  => 'danger',
            default      => 'secondary',
        };
    }
}
