<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BuildsPages;
use App\Http\Resources\GalleryImageResource;
use App\Models\GalleryCategory;
use App\Models\GalleryEvent;
use App\Services\SiteData;
use Illuminate\Support\Str;

/** Portfolio: Function (category) -> Event (one wedding…) -> that event's photos. Photos only, no videos. */
class StoryController extends Controller
{
    use BuildsPages;

    private function card(GalleryEvent $e): array
    {
        return [
            'title' => $e->title, 'couple' => $e->couple, 'url' => $e->url, 'location' => $e->location,
            'date' => $e->event_date?->format('M Y'), 'cover' => $e->coverUrl(),
            'count' => $e->published_images_count ?? $e->publishedImages()->count(),
        ];
    }

    /** Events of a function that have photos, as cards. */
    private function cards(GalleryCategory $cat, ?int $except = null, ?int $limit = null): array
    {
        return $cat->events()->with('category')->where('is_published', true)->whereHas('publishedImages')
            ->when($except, fn ($q) => $q->whereKeyNot($except))->when($limit, fn ($q) => $q->limit($limit))
            ->withCount(['publishedImages as published_images_count'])->get()->map(fn ($e) => $this->card($e))->all();
    }

    /**
     * /portfolio: slideshow on the left (photos of every function, each labelled with its function),
     * function titles one below another on the right, each with its entries.
     */
    public function index()
    {
        $page = $this->sectionPage('portfolio');
        $slides = [];
        $functions = GalleryCategory::published()->whereHas('publishedImages')->orderBy('sort_order')->orderBy('name')->get()
            ->map(function (GalleryCategory $c, int $n) use (&$slides) {
                $events = $this->cards($c);
                $name = str_replace('-', ' ', $c->name);
                $url = $events ? '/portfolio/'.$c->slug : '/gallery/'.$c->slug;

                // up to 4 slides per function: its cover, its entries' covers, then featured / first photos
                $own = collect($c->cover_path ? [['src' => $c->cover_url, 'caption' => null, 'url' => $url]] : [])
                    ->concat(collect($events)->filter(fn ($e) => $e['cover'])->map(fn ($e) => ['src' => $e['cover'], 'caption' => $e['title'], 'url' => $e['url']]));
                if ($own->count() < 4) {
                    $own = $own->concat($c->publishedImages()->reorder()->orderByDesc('is_featured')->orderBy('sort_order')->limit(4)->get()
                        ->map(fn ($i) => ['src' => $i->large_url, 'caption' => null, 'url' => $url]));
                }
                foreach ($own->unique('src')->take(4) as $s) {
                    $slides[] = $s + ['category' => $name, 'index' => $n];
                }

                // one photo for the category card: its cover, else its first story's cover, else its first photo
                $cover = $c->cover_path ? $c->cover_url : (collect($events)->firstWhere('cover')['cover'] ?? $own->first()['src'] ?? null);

                return ['name' => $name, 'url' => $url, 'index' => $n, 'events' => $events, 'cover' => $cover,
                    'count' => count($events), 'photos' => $c->publishedImages()->count()];
            })->all();

        return view('portfolio', [
            'site' => SiteData::site(), 'page' => $page, 'functions' => $functions, 'slides' => $slides,
            'seo' => $this->seoFrom($page['seo'], url('/portfolio')), 'bodyClass' => 'page-portfolio',
        ]);
    }

    /** /portfolio/{function}: the weddings / events of one function (same layout as the Portfolio page). */
    public function category(string $category)
    {
        $cat = GalleryCategory::published()->where('slug', strtolower($category))->firstOrFail();
        $events = $this->cards($cat);
        if (! $events) {
            abort_unless($cat->publishedImages()->exists(), 404);

            return redirect('/gallery/'.$cat->slug);
        }
        $site = SiteData::site();

        // left slideshow: category cover, every story's cover, then featured / first photos of the category (up to 10)
        $slides = collect($cat->cover_path ? [$cat->cover_url] : [])
            ->concat(collect($events)->pluck('cover')->filter())
            ->concat($cat->publishedImages()->where(fn ($q) => $q->whereNull('gallery_event_id')->orWhereHas('event', fn ($e) => $e->where('is_published', true)))
                ->reorder()->orderByDesc('is_featured')->orderBy('sort_order')->limit(10)->get()->map(fn ($i) => $i->large_url))
            ->unique()->take(10)->values()->all();

        return view('stories-category', [
            'site' => $site, 'category' => $cat, 'events' => $events, 'slides' => $slides,
            'cover' => $cat->cover_path ? $cat->cover_url : ($events[0]['cover'] ?? null),
            'seo' => ['title' => $cat->name.' — '.$site['name'], 'description' => $cat->description, 'canonical' => url('/portfolio/'.$cat->slug), 'og_image' => $events[0]['cover'] ?? null],
            'bodyClass' => 'page-portfolio',
        ]);
    }

    /** /portfolio/{function}/{event}: title, the event's own photos in full, more stories. */
    public function show(string $category, string $event)
    {
        $cat = GalleryCategory::published()->where('slug', strtolower($category))->firstOrFail();
        $ev = $cat->events()->with('category')->where('is_published', true)->where('slug', strtolower($event))->firstOrFail();
        $photos = GalleryImageResource::collection($ev->publishedImages()->get())->resolve();
        abort_if(! $photos, 404);
        $site = SiteData::site();

        return view('story-show', [
            'site' => $site, 'category' => $cat, 'event' => $ev, 'photos' => $photos,
            'cover' => $ev->coverUrl(), 'more' => $this->cards($cat, $ev->id, 3),
            'seo' => [
                'title' => ($ev->meta_title ?: $ev->title).' — '.$site['name'],
                'description' => $ev->meta_description ?: Str::limit(trim(strip_tags((string) $ev->intro)), 160) ?: $cat->name.' story by '.$site['name'],
                'og_image' => $ev->coverUrl(), 'canonical' => url($ev->url),
            ],
            'bodyClass' => 'page-story',
        ]);
    }
}
