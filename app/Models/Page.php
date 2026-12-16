<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Observers\ContentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[ObservedBy(ContentObserver::class)]
class Page extends Model
{
    use HasSeo;

    public const TEMPLATES = [
        'default' => 'Standard page',
        'home' => 'Home',
        'about' => 'About',
        'services' => 'Services',
        'portfolio' => 'Portfolio',
        'gallery' => 'Photo gallery',
        'videos' => 'Video gallery',
        'blog' => 'Blog',
        'contact' => 'Contact',
        'shop' => 'Shop',
        'testimonials' => 'Testimonials (all client reviews)',
        'learn_more' => 'Learn More (full-width photo bands)',
        'text_models' => 'Text Models (text with a picture, sides alternate)',
    ];

    protected $fillable = [
        'title', 'slug', 'template', 'is_system', 'banner_label', 'banner_title', 'banner_image_path', 'banner_video_path', 'banner_video_link', 'content', 'is_published',
    ];

    protected function casts(): array
    {
        return ['is_system' => 'boolean', 'is_published' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $page) {
            if (blank($page->slug) && $page->template !== 'home') {
                $page->slug = Str::slug($page->title);
            }
            if ($page->isDirty('banner_image_path') && $page->getOriginal('banner_image_path')) {
                Storage::disk('public')->delete($page->getOriginal('banner_image_path'));
            }
            if ($page->isDirty('banner_video_path') && $page->getOriginal('banner_video_path')) {
                Storage::disk('public')->delete($page->getOriginal('banner_video_path'));
            }
        });

        static::deleting(function (self $page) {
            abort_if($page->is_system, 403, 'System pages cannot be deleted.');
            $page->sections()->each->delete();
            foreach ([$page->banner_image_path, $page->banner_video_path] as $file) {
                if ($file) {
                    Storage::disk('public')->delete($file);
                }
            }
        });
    }

    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** Public URL path. The home page uses slug "home" and maps to "/". */
    public function getPathAttribute(): string
    {
        return $this->template === 'home' ? '/' : '/'.$this->slug;
    }

    public function getBannerImageUrlAttribute(): ?string
    {
        return $this->banner_image_path ? Storage::disk('public')->url($this->banner_image_path) : null;
    }

    public function getBannerVideoUrlAttribute(): ?string
    {
        return $this->banner_video_path ? Storage::disk('public')->url($this->banner_video_path) : null;
    }

    /** Films page banner: a YouTube / Vimeo link as a silent looping background (null when empty or not a valid link). */
    public function getBannerVideoEmbedAttribute(): ?array
    {
        $embed = \App\Services\VideoLinkParser::heroEmbed($this->banner_video_link);

        return $embed && in_array($embed['type'], ['youtube', 'vimeo'], true) ? $embed : null;
    }
}
