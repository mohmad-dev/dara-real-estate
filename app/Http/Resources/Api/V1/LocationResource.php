<?php

namespace App\Http\Resources\Api\V1;

use App\Domains\Properties\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Location
 */
class LocationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'name_ar' => $this->name_ar,
            'slug' => $this->slug,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'map_zoom' => $this->map_zoom !== null ? (float) $this->map_zoom : null,
        ];
    }
}
