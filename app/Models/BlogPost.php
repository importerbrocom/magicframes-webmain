<?php

namespace App\Models;

use App\Models\Concerns\CleansUpFiles;
use App\Models\Concerns\HasSeo;
use App\Observers\ContentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[ObservedBy(ContentObserver::class)]
class BlogPost extends Model
{
    use CleansUpFiles, HasSeo;

    protected array $fileColumns = ['cover_path'];

    protected $fillable = [
        'title', 'slug', 'category', 'excerpt', 'content', 'videos', 'images', 'blocks', 'cover_path', 'cover_alt', 'author', 'published_at', 'is_published',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime', 'videos' => 'array', 'images' => 'array', 'blocks' => 'array'];
    }

    protected static function booted(): void
    {
        // Remove uploaded video files (and their poster images) taken out of the list, or when the post is deleted.
        static::saving(function (self $post) {
            if (! $post->exists) {
                return;
            }
            $before = self::videoFiles(json_decode((string) ($post->getRawOriginal('videos') ?? '[]'), true) ?: []);
            foreach (array_diff($before, self::videoFiles($post->videos ?? [])) as $gone) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($gone);
            }
            $beforeImages = self::imageFilesOf(json_decode((string) ($post->getRawOriginal('images') ?? '[]'), true) ?: []);
            foreach (array_diff($beforeImages, self::imageFilesOf($post->images ?? [])) as $gone) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($gone);
            }
            $beforeBlocks = self::blockFiles(json_decode((string) ($post->getRawOriginal('blocks') ?? '[]'), true) ?: []);
            foreach (array_diff($beforeBlocks, self::blockFiles($post->blocks ?? [])) as $gone) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($gone);
            }
        });
        static::deleting(function (self $post) {
            foreach (self::videoFiles($post->videos ?? []) as $f) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($f);
            }
            foreach (self::imageFilesOf($post->images ?? []) as $f) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($f);
            }
            foreach (self::blockFiles($post->blocks ?? []) as $f) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($f);
            }
        });

        static::saving(function (self $post) {
            if (blank($post->slug)) {
                $base = Str::slug($post->title) ?: 'post';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->where('id', '!=', $post->id ?? 0)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $post->slug = $slug;
            }
            // Publishing without a date means "now".
            if ($post->is_published && ! $post->published_at) {
                $post->published_at = now();
            }
        });
    }

    /** Live posts: switched on and their publish date has arrived (scheduling supported). */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->where('published_at', '<=', now());
    }

    /** @return list<string> public-disk paths used by the video list */
    public static function videoFiles(array $videos): array
    {
        return array_values(array_unique(array_filter(collect($videos)->flatMap(fn ($v) => [$v['file'] ?? null, $v['poster'] ?? null])->all())));
    }

    /** @return list<string> public-disk paths of every picture, poster and film in the content blocks */
    public static function blockFiles(array $blocks): array
    {
        return array_values(array_unique(array_filter(collect($blocks)->flatMap(function ($b) {
            $d = $b['data'] ?? $b;

            return [$d['file'] ?? null, $d['poster'] ?? null];
        })->all())));
    }

    /**
     * The article's content blocks in the order set in the admin: ['type' => image|video|text, ...].
     *
     * @return list<array<string,mixed>>
     */
    public function blockList(): array
    {
        $url = fn (?string $p) => $p ? \Illuminate\Support\Facades\Storage::disk('public')->url($p) : null;

        return collect($this->blocks ?? [])->map(function ($block) use ($url) {
            $b = $block['data'] ?? $block;

            return match ($block['type'] ?? null) {
                'image' => blank($b['file'] ?? null) ? null : ['type' => 'image', 'url' => $url($b['file']), 'description' => $b['description'] ?? null, 'side' => ($b['side'] ?? 'left') === 'right' ? 'right' : 'left'],
                'text' => blank($b['text'] ?? null) ? null : ['type' => 'text', 'text' => $b['text']],
                'video' => $this->videoBlock($b, $url),
                default => null,
            };
        })->filter()->values()->all();
    }

    private function videoBlock(array $v, \Closure $url): ?array
    {
        $base = ['type' => 'video', 'title' => $v['title'] ?? null, 'description' => $v['description'] ?? null, 'poster' => $url($v['poster'] ?? null), 'side' => ($v['side'] ?? 'left') === 'right' ? 'right' : 'left'];
        if (($v['source'] ?? 'upload') === 'upload') {
            return empty($v['file']) ? null : $base + ['file' => $url($v['file']), 'embed' => null];
        }
        $link = $v['url'] ?? null;
        if ($p = \App\Services\VideoLinkParser::parse($link)) {
            return $base + ['file' => null, 'embed' => \App\Services\VideoLinkParser::embedUrl($p['type'], $p['id'])];
        }
        if ($id = \App\Services\VideoLinkParser::driveId($link)) {
            return $base + ['file' => null, 'embed' => "https://drive.google.com/file/d/{$id}/preview"];
        }

        return null;
    }

    /** @return list<string> public-disk paths of the article pictures */
    public static function imageFilesOf(array $images): array
    {
        return array_values(array_unique(array_filter(collect($images)->pluck('file')->all())));
    }

    /**
     * Pictures of the article, in order: ['url','description'].
     *
     * @return list<array{url:string,description:?string}>
     */
    public function imageList(): array
    {
        return collect($this->images ?? [])->map(function ($i) {
            if (blank($i['file'] ?? null)) {
                return null;
            }

            return ['url' => \Illuminate\Support\Facades\Storage::disk('public')->url($i['file']), 'description' => $i['description'] ?? null];
        })->filter()->values()->all();
    }

    /**
     * Videos ready for the article: ['title','caption','file','poster','embed'] (file = uploaded video URL, embed = player URL).
     *
     * @return list<array<string,?string>>
     */
    public function videoList(): array
    {
        $url = fn (?string $p) => $p ? \Illuminate\Support\Facades\Storage::disk('public')->url($p) : null;

        return collect($this->videos ?? [])->map(function ($v) use ($url) {
            $base = ['title' => $v['title'] ?? null, 'description' => $v['description'] ?? $v['caption'] ?? null, 'poster' => $url($v['poster'] ?? null)];
            if (($v['source'] ?? 'upload') === 'upload') {
                return empty($v['file']) ? null : $base + ['file' => $url($v['file']), 'embed' => null];
            }
            $link = $v['url'] ?? null;
            if ($p = \App\Services\VideoLinkParser::parse($link)) {
                return $base + ['file' => null, 'embed' => \App\Services\VideoLinkParser::embedUrl($p['type'], $p['id'])];
            }
            if ($id = \App\Services\VideoLinkParser::driveId($link)) {
                return $base + ['file' => null, 'embed' => "https://drive.google.com/file/d/{$id}/preview"];
            }

            return null;
        })->filter()->values()->all();
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->publicUrl($this->cover_path);
    }

    public function getReadingMinutesAttribute(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->content)) / 200));
    }
}
