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

    /**
     * Shuffled and spread out: photos (or videos) of the same category are never next to each other
     * while another category can go in between. Each category is shuffled on its own, then the categories
     * are interleaved, always continuing with the one that has most items left (and is not the previous one).
     *
     * @param  iterable<array{0:int,1:int|null}>  $rows  [id, category id]
     * @return list<int> ids in display order
     */
    public static function spread(iterable $rows, int $seed): array
    {
        $m = ($seed * 7919) % (self::P - 1) + 1;
        $key = fn (int $id) => ($id * $m) % self::P;
        $groups = [];
        foreach ($rows as [$id, $group]) {
            $groups[(int) $group][] = (int) $id;
        }
        foreach ($groups as &$ids) {
            usort($ids, fn ($a, $b) => $key($a) <=> $key($b) ?: $a <=> $b);
        }
        unset($ids);

        $out = [];
        $last = null;
        while ($groups) {
            $pick = null;
            foreach ($groups as $g => $ids) {
                if ($g === $last && count($groups) > 1) {
                    continue;
                }
                // most items left first; ties broken by the seed so the category order changes too
                if ($pick === null || count($ids) > count($groups[$pick])
                    || (count($ids) === count($groups[$pick]) && $key($g + 1) < $key($pick + 1))) {
                    $pick = $g;
                }
            }
            $out[] = array_shift($groups[$pick]);
            if (! $groups[$pick]) {
                unset($groups[$pick]);
            }
            $last = $pick;
        }

        return $out;
    }

    /** Paginate a query in the spread order (works on every database: ids are sorted in PHP). */
    public static function paginateSpread(Builder $query, string $groupColumn, int $seed, int $perPage, int $page): \Illuminate\Pagination\LengthAwarePaginator
    {
        $rows = (clone $query)->reorder()->toBase()->get([$query->getModel()->getTable().'.id', $groupColumn])
            ->map(fn ($r) => [$r->id, $r->{$groupColumn}]);
        $order = self::spread($rows, $seed);
        $slice = array_slice($order, ($page - 1) * $perPage, $perPage);
        $pos = array_flip($slice);
        $items = $slice ? (clone $query)->reorder()->whereKey($slice)->get()->sortBy(fn ($m) => $pos[$m->getKey()])->values() : collect();

        return new \Illuminate\Pagination\LengthAwarePaginator($items, count($order), $perPage, $page, ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]);
    }

    public static function apply(Builder|Relation $query, int $seed, string $table): Builder|Relation
    {
        $m = ($seed * 7919) % (self::P - 1) + 1;   // 1..p-1: every value gives a different shuffle

        return $query->reorder()->orderByRaw("(({$table}.id * {$m}) % ".self::P.')')->orderBy("{$table}.id");
    }
}
