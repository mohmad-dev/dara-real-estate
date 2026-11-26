<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/**
 * @mixin DatabaseNotification
 */
class StaffNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $payload = $this->data;

        return [
            'id' => (string) $this->id,
            'type' => (string) $this->type,
            'title' => is_string($payload['title'] ?? null) ? $payload['title'] : '',
            'body' => is_string($payload['body'] ?? null) ? $payload['body'] : null,
            'data' => $payload,
            'read_at' => $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
