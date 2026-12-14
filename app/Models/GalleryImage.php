<?php

namespace App\Models;

use App\Observers\ContentObserver;
use App\Services\ImageProcessor;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[ObservedBy(ContentObserver::class)]
class GalleryImage extends Model
{
    protected $fillable = [
        'gallery_category_id', 'gallery_event_id', 'title', 'description', 'alt_text', 'path', 'variants', 'width', 'height',
        'sort_order', 'is_featured', 'featured_sort', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
            'featured_sort' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // (Re)generate responsive variants whenever the file changes (create or replace).
        static::saving(function (self $image) {
            if ($image->isDirty('path') && $image->path) {
                if ($image->exists && $image->getOriginal('path')) {
                    app(ImageProcessor::class)->delete($image->getOriginal('path'), $image->getOriginal('variants'));
                }
                $result = app(ImageProcessor::class)->process($image->path);
                $image->width = $result['width'];
                $image->height = $result['height'];
                $image->variants = $result['variants'];
            }
        });

        // A photo in an event always sits in that event's function (category).
        static::saving(function (self $image) {
            if ($image->gallery_event_id && $image->isDirty('gallery_event_id') && ($ev = GalleryEvent::find($image->gallery_event_id))) {
                $image->gallery_category_id = $ev->gallery_category_id;
            }
            // moved to another category by hand: it leaves a story of the old one
            elseif ($image->gallery_event_id && $image->isDirty('gallery_category_id') && GalleryEvent::whereKey($image->gallery_event_id)->value('gallery_category_id') != $image->gallery_category_id) {
                $image->gallery_event_id = null;
            }
        });

        // A photo that becomes Featured goes to the end of the Featured photos order.
        static::saving(function (self $image) {
            if ($image->is_featured && $image->isDirty('is_featured') && ! $image->featured_sort) {
                $image->featured_sort = (int) static::where('is_featured', true)->max('featured_sort') + 1;
            }
        });

        static::deleting(function (self $image) {
            app(ImageProcessor::class)->delete($image->path, $image->variants);
        });
    }

    /** The wedding / event this photo belongs to (optional). */
    public function event(): BelongsTo
    {
        return $this->belongsTo(GalleryEvent::class, 'gallery_event_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(GalleryCategory::class, 'gallery_category_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->whereHas('category', fn (Builder $q) => $q->where('is_published', true));
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    public function getThumbUrlAttribute(): string
    {
        $path = $this->variantFor([1280, 960, 1600, 2048, 640, 480]);

        return $path ? Storage::disk('public')->url($path) : $this->url;
    }

    /** Best size for the lightbox: the 2560/2048 px HD variant, else the full-resolution original. */
    public function getLargeUrlAttribute(): string
    {
        $path = $this->variantFor([2560, 2048]);

        return $path ? Storage::disk('public')->url($path) : $this->url;
    }

    /** First existing variant path from a preference list of widths. */
    private function variantFor(array $widths): ?string
    {
        $variants = $this->variants ?? [];
        foreach ($widths as $w) {
            if ($p = $variants[$w] ?? $variants[(string) $w] ?? null) {
                return $p;
            }
        }

        return null;
    }

    public function getSrcsetAttribute(): ?string
    {
        $parts = [];
        foreach ($this->variants ?? [] as $width => $path) {
            $parts[] = Storage::disk('public')->url($path).' '.$width.'w';
        }

        return $parts ? implode(', ', $parts) : null;
    }
}
