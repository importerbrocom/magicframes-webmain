<?php

namespace App\Models;

use App\Models\Concerns\CleansUpFiles;
use App\Observers\ContentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Home page "Google Reviews" block: reviews fetched from Google plus reviews added by hand.
 * Same fields as a Testimonial (name, photo, text, source / platform) but a separate list.
 */
#[ObservedBy(ContentObserver::class)]
class GoogleReview extends Model
{
    use CleansUpFiles;

    protected array $fileColumns = ['photo_path'];

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_GOOGLE = 'google';

    protected $fillable = [
        'source', 'external_id', 'client_name', 'client_role', 'photo_path', 'rating', 'body', 'sort_order', 'is_published',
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

    /** What the home page shows: reviews from Google once connected (hand-added ones only if that switch is on), else everything published. */
    public function scopeForWebsite(Builder $query): Builder
    {
        $google = app(\App\Services\GoogleReviews::class)->connected()
            && static::where('source', self::SOURCE_GOOGLE)->where('is_published', true)->exists();
        if ($google && Setting::get('google.show_manual', '0') !== '1') {
            $query->where('source', self::SOURCE_GOOGLE);
        }

        return $query->published();
    }

    public function isGoogle(): bool
    {
        return $this->source === self::SOURCE_GOOGLE;
    }

    /** Google Reviews have no "large photo" (that belongs to the Testimonials page). */
    public function getFeaturePhotoUrlAttribute(): ?string
    {
        return null;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->publicUrl($this->photo_path) ?: $this->author_photo_url;
    }
}
