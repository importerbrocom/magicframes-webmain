<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\GoogleReview */
class GoogleReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_name' => $this->client_name,
            'client_role' => $this->client_role,
            'platform' => $this->platform ?: 'Google',
            'photo_url' => $this->photo_url,
            'rating' => $this->rating,
            'body' => $this->body,
            'source' => $this->source ?? 'manual',
            'author_url' => $this->author_url,
            'review_url' => $this->review_url,
            'when' => $this->reviewed_at?->diffForHumans(),
        ];
    }
}
