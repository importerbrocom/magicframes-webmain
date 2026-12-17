<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Service */
class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'icon' => $this->icon,
            'short_description' => $this->short_description,
            'description' => $this->when($request->is('api/v1/services/*'), $this->description),
            'image_url' => $this->image_url,
            'background_url' => $this->background_url,
            'background_x' => $this->background_x,
            'background_y' => $this->background_y,
        ];
    }
}
