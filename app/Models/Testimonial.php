<?php

namespace App\Models;

use App\Models\Concerns\CleansUpFiles;
use App\Observers\ContentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(ContentObserver::class)]
class Testimonial extends Model
{
    use CleansUpFiles;

    protected array $fileColumns = ['photo_path', 'feature_photo_path'];

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_GOOGLE = 'google';

    protected $fillable = [
        'source', 'external_id', 'client_name', 'client_role', 'photo_path', 'feature_photo_path', 'rating', 'body', 'sort_order', 'is_published',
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

    /**
     * What the website shows: Google reviews once Google is connected and has reviews,
     * plus hand-written testimonials only if "Also show testimonials added by hand" is on.
     */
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

    /** Large photo next to the words on the Testimonials page (any testimonial, Google ones too). */
    public function getFeaturePhotoUrlAttribute(): ?string
    {
        return $this->publicUrl($this->feature_photo_path);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->publicUrl($this->photo_path) ?: $this->author_photo_url;
    }
}
