<?php

namespace App\Models;

use App\Models\Concerns\CleansUpFiles;
use App\Observers\ContentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A picture in a slideshow: the home page block (placement "home") or the bottom of the Services page ("services"). */
#[ObservedBy(ContentObserver::class)]
class Slide extends Model
{
    use CleansUpFiles;

    protected array $fileColumns = ['image_path'];

    public const PLACE_HOME = 'home';

    public const PLACE_SERVICES = 'services';

    protected $fillable = ['placement', 'image_path', 'alt', 'sort_order', 'is_published'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'sort_order' => 'integer'];
    }

    public function scopeForPlacement(Builder $query, string $placement): Builder
    {
        return $query->where('placement', $placement)->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->publicUrl($this->image_path);
    }
}
