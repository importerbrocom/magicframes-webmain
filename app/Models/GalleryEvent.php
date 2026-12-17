<?php

namespace App\Models;

use App\Models\Concerns\CleansUpFiles;
use App\Observers\ContentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** One wedding / engagement / birthday… inside a function (gallery category), with its own photos. */
#[ObservedBy(ContentObserver::class)]
class GalleryEvent extends Model
{
    use CleansUpFiles;

    protected array $fileColumns = ['cover_path', 'reference_path'];

    protected $fillable = [
        'gallery_category_id', 'title', 'bride_name', 'groom_name', 'slug', 'location', 'event_date', 'intro', 'cover_path', 'reference_path',
        'meta_title', 'meta_description', 'sort_order', 'is_published',
    ];

    protected function casts(): array
    {
        return ['event_date' => 'date', 'is_published' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $e) {
            // no title typed: "Bride & Groom"
            if (blank($e->title)) {
                $e->title = collect([$e->bride_name, $e->groom_name])->map(fn ($n) => trim((string) $n))->filter()->implode(' & ') ?: 'Untitled';
            }
            $base = Str::slug($e->slug ?: $e->title) ?: 'event';
            $slug = $base;
            $i = 2;
            // unique across all stories: each story has its own address /portfolio/{slug}
            while (static::where('slug', $slug)->whereKeyNot($e->id ?? 0)->exists()) {
                $slug = $base.'-'.$i++;
            }
            $e->slug = $slug;
        });
        // photos follow their event into its function
        static::saved(function (self $e) {
            if ($e->wasChanged('gallery_category_id')) {
                $e->images()->update(['gallery_category_id' => $e->gallery_category_id]);
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(GalleryCategory::class, 'gallery_category_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(GalleryImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function publishedImages(): HasMany
    {
        return $this->images()->where('is_published', true);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true)->whereHas('category', fn ($c) => $c->where('is_published', true));
    }

    public function getUrlAttribute(): string
    {
        return '/portfolio/'.$this->slug;
    }

    /** "Bride & Groom" when names are filled in. */
    public function getCoupleAttribute(): ?string
    {
        return collect([$this->bride_name, $this->groom_name])->map(fn ($n) => trim((string) $n))->filter()->implode(' & ') ?: null;
    }

    /** The chosen cover, else the event's first photo. */
    public function coverUrl(): ?string
    {
        return $this->publicUrl($this->cover_path) ?: $this->publishedImages()->first()?->thumb_url;
    }
}
