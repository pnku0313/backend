<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class NotificationListDetailCollection extends ResourceCollection
{
    public function toArray($request)
    {
        $data = isset($this->collection[0]) ? $this->collection[0] : null;

        if (!$data) {
            return [];
        }

        $payload = $data->data;
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            $payload = $decoded ?: $payload;
        }

        return [
            'id'             => $data->id,
            'type'           => $data->type,
            'notifiable_type'=> $data->notifiable_type,
            'notifiable_id'  => (int) $data->notifiable_id,
            'head'           => $payload['head'] ?? null,
            'body'           => $payload['body'] ?? null,
            'url'            => $payload['url'] ?? ($payload['target_url'] ?? null),
            'request_id'     => $payload['request_id'] ?? null,
            'sender_id'      => $payload['sender_id'] ?? null,
            'color'          => $payload['color'] ?? null,
            'class'          => $payload['class'] ?? null,
            'content'        => $payload['content'] ?? null,
            'data'           => is_array($payload) ? $payload : null,
            'read_at'        => $data->read_at ? $data->read_at->toDateTimeString() : null,
            'created_at'     => $data->created_at?->toDateTimeString(),
            'updated_at'     => $data->updated_at?->toDateTimeString(),
        ];
    }
	
	public function with($request)
    {
        return [
            'success' => true,
            'status' => 200
        ];
    }
}
