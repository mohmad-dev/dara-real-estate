<?php

namespace App\Http\Resources\Api\V1;

use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class StaffUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $unreadAttr = $this->resource->getAttribute('unread_notifications_count');
        $unreadCount = is_numeric($unreadAttr)
            ? (int) $unreadAttr
            : $this->resource->unreadNotifications()->count();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'roles' => $this->resource->getRoleNames()
                ->map(static fn (string $role): array => [
                    'name' => $role,
                    'label' => UserRole::tryFrom($role)?->label() ?? $role,
                ])
                ->values()
                ->all(),
            'permissions' => $this->resource->getAllPermissions()
                ->pluck('name')
                ->values()
                ->all(),
            'unread_notifications_count' => $unreadCount,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
        ];
    }
}
