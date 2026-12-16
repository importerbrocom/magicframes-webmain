<?php

namespace App\Models;

use App\Models\Concerns\CleansUpFiles;
use App\Observers\ContentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** One review on the home page "Google Reviews" block. Kept apart from the Testimonials page list. */
#[ObservedBy(ContentObserver::class)]
class GoogleReview extends Model
{
    use CleansUpFiles;

    protected array $fileColumns = ['photo_path'];

    public const SOURCE_GOOGLE = 'google';

    public const SOURCE_MANUAL = 'manual';

    protected $fillable = [
        'source', 'external_id', 'client_name', 'client_role', 'platform', 'photo_path', 'rating', 'body', 'sort_order', 'is_published',
        'author_url', 'author_photo_url', 'review_url', 'reviewed_at', 'last_seen_at',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'sort_order' => 'integer', 'rating' => 'integer', 'reviewed_at' => 'datetime', 'last_seen_at' => 'datetime'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }

    public function isGoogle(): bool
    {
        return $this->source === self::SOURCE_GOOGLE;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->publicUrl($this->photo_path) ?: $this->author_photo_url;
    }
}
