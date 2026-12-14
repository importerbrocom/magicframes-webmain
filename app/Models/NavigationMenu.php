<?php

namespace App\Models;

use App\Observers\ContentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ObservedBy(ContentObserver::class)]
class NavigationMenu extends Model
{
    public const LOCATIONS = [
        'header_left' => 'Header – left of logo',
        'header_right' => 'Header – right of logo',
        'mobile_only' => 'Mobile menu only',
        'footer' => 'Footer links',
    ];

    protected $fillable = ['location', 'parent_id', 'label', 'page_id', 'url', 'open_in_new_tab', 'sort_order', 'is_visible'];

    protected function casts(): array
    {
        return ['open_in_new_tab' => 'boolean', 'is_visible' => 'boolean', 'sort_order' => 'integer'];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /** The dropdown this item sits in (header menus only). */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    protected static function booted(): void
    {
        // an item inside a dropdown always shares its dropdown's place
        static::saving(function (self $m) {
            if ($m->parent_id && ($p = self::find($m->parent_id))) {
                $m->location = $p->location;
            }
        });
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true)->orderBy('sort_order')->orderBy('id');
    }

    public function getHrefAttribute(): string
    {
        if ($this->page) {
            return $this->page->path;
        }

        return $this->url ?: '#';
    }
}
