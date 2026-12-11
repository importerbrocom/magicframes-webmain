<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Automatic shuffle for gallery photos and videos.
 *
 * The order changes every hour (the "seed"), but stays the same within the hour, so
 * "Load more" never repeats or skips items and pages can still be cached. The order is a
 * permutation of the ids ((id * m) mod p, with m taken from the seed): it works the same on
 * MySQL/MariaDB and SQLite and needs no extra column.
 */
final class Shuffle
{
    private const P = 1000003;   // prime, larger than any id

    public static function photosOn(): bool
    {
        return Setting::get('gallery.shuffle', '1') !== '0';
    }

    public static function videosOn(): bool
    {
        return Setting::get('videos.shuffle', '1') !== '0';
    }

    /** Current seed (changes every hour); a valid seed from the request wins so a page and its "Load more" agree. */
    public static function seed(mixed $requested = null): int
    {
        $n = filter_var($requested, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9999999]]);

        return $n ?: (int) floor(time() / 3600);
    }

    public static function apply(Builder|Relation $query, int $seed, string $table): Builder|Relation
    {
        $m = ($seed * 7919) % (self::P - 1) + 1;   // 1..p-1: every value gives a different shuffle

        return $query->reorder()->orderByRaw("(({$table}.id * {$m}) % ".self::P.')')->orderBy("{$table}.id");
    }
}
