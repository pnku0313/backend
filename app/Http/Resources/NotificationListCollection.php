<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class NotificationListCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->collection->transform(function ($notification) {
                $payload = $notification->data;
                if (is_string($payload)) {
                    $decoded = json_decode($payload, true);
                    $payload = $decoded ?: $payload;
                }

                return [
                    'id'             => $notification->id,
                    'type'           => $notification->type,
                    'notifiable_type'=> $notification->notifiable_type,
                    'notifiable_id'  => $notification->notifiable_id,
                    'head'           => $payload['head'] ?? null,
                    'body'           => $payload['body'] ?? null,
                    'url'            => $payload['url'] ?? ($payload['target_url'] ?? null),
                    'request_id'     => $payload['request_id'] ?? null,
                    'sender_id'      => $payload['sender_id'] ?? null,
                    'color'          => $payload['color'] ?? null,
                    'class'          => $payload['class'] ?? null,
                    'content'        => $payload['content'] ?? null,
                    'data'           => is_array($payload) ? $payload : null,
                    'read_at'        => $notification->read_at ? $notification->read_at->toDateTimeString() : null,
                    'created_at'     => $notification->created_at->toDateTimeString(),
                ];
            }),
            'meta' => [
                'current_page' => $this->currentPage(),
                'last_page'    => $this->lastPage(),
                'per_page'     => $this->perPage(),
                'total'        => $this->total(),
            ],
        ];
    }
}
