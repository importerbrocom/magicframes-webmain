<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\Concerns\BuildsPages;
use App\Http\Resources\GalleryImageResource;
use App\Models\GalleryCategory;
use App\Models\GalleryEvent;
use App\Services\SiteData;
use Illuminate\Support\Str;

/** Portfolio = Stories only (Dec 2026): a grid of every story, and one full-screen page per story. Photos only, no videos. */
class StoryController extends Controller
{
    use BuildsPages;

    /** Published stories that have photos, as cards (cover + title). */
    private function cards(?int $except = null, ?int $limit = null): array
    {
        return GalleryEvent::published()->with('category')->whereHas('publishedImages')
            ->when($except, fn ($q) => $q->whereKeyNot($except))->when($limit, fn ($q) => $q->limit($limit))
            ->orderBy('sort_order')->orderByDesc('event_date')->orderByDesc('id')->get()
            ->map(fn (GalleryEvent $e) => [
                'title' => $e->title, 'url' => $e->url, 'date' => $e->event_date?->format('M j, Y'),
                'couple' => $e->couple, 'cover' => $e->coverUrl(), 'place' => $e->location ?: null,
                'category' => $e->category ? str_replace('-', ' ', $e->category->name) : null,
            ])->all();
    }

    /** /portfolio: every story, cover image and title. */
    public function index()
    {
        $page = $this->sectionPage('portfolio');
        $stories = $this->cards();

        // left slideshow: each story's cover, then up to 2 more of its photos (at most 24 slides)
        $slides = [];
        $events = GalleryEvent::published()->whereHas('publishedImages')
            ->orderBy('sort_order')->orderByDesc('event_date')->orderByDesc('id')->get();
        foreach ($events as $n => $e) {
            $srcs = collect([$e->coverUrl()])->concat($e->publishedImages()->limit(3)->get()->map(fn ($i) => $i->large_url))
                ->filter()->unique()->take(3);
            foreach ($srcs as $src) {
                $slides[] = ['src' => $src, 'title' => $e->title, 'url' => $e->url, 'index' => $n];
            }
        }
        $slides = array_slice($slides, 0, 24);

        return view('portfolio', [
            'site' => SiteData::site(), 'page' => $page, 'stories' => $stories, 'slides' => $slides,
            'seo' => $this->seoFrom($page['seo'], url('/portfolio')), 'bodyClass' => 'page-portfolio',
        ]);
    }

    /** /portfolio/{story}: full-screen cover, text, the story's own photos. An old category address goes back to /portfolio. */
    public function show(string $story)
    {
        $ev = GalleryEvent::published()->with('category')->where('slug', strtolower($story))->first();
        if (! $ev) {
            abort_unless(GalleryCategory::published()->where('slug', strtolower($story))->exists(), 404);

            return redirect('/portfolio', 301);
        }
        $photos = GalleryImageResource::collection($ev->publishedImages()->get())->resolve();
        abort_if(! $photos, 404);
        $site = SiteData::site();

        return view('story-show', [
            'site' => $site, 'event' => $ev, 'photos' => $photos,
            'cover' => $ev->coverUrl(), 'more' => $this->cards($ev->id, 3),
            'seo' => [
                'title' => ($ev->meta_title ?: $ev->title).' — '.$site['name'],
                'description' => $ev->meta_description ?: Str::limit(trim(strip_tags((string) $ev->intro)), 160) ?: 'A story by '.$site['name'],
                'og_image' => $ev->coverUrl(), 'canonical' => url($ev->url),
            ],
            'bodyClass' => 'page-story',
        ]);
    }

    /** Old address /portfolio/{category}/{story}: permanent redirect to /portfolio/{story}. */
    public function legacy(string $category, string $story)
    {
        $ev = GalleryEvent::published()->where('slug', strtolower($story))->firstOrFail();

        return redirect($ev->url, 301);
    }
}
