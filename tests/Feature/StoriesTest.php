<?php

namespace Tests\Feature;

use App\Filament\Resources\GalleryEvents\Pages\CreateGalleryEvent;
use App\Filament\Resources\GalleryImages\Pages\CreateGalleryImage;
use App\Filament\Resources\GalleryImages\Pages\ListGalleryImages;
use App\Models\GalleryCategory;
use App\Models\GalleryEvent;
use App\Models\GalleryImage;
use App\Models\User;
use App\Models\Video;
use App\Models\VideoCategory;
use Database\Seeders\RolesAndAdminSeeder;
use Database\Seeders\SiteContentSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StoriesTest extends TestCase
{
    use RefreshDatabase;

    private GalleryCategory $wedding;

    private GalleryCategory $engagement;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed([RolesAndAdminSeeder::class, SiteContentSeeder::class]);
        Filament::setCurrentPanel('admin');
        $this->wedding = GalleryCategory::create(['name' => 'Wedding', 'is_published' => true]);
        $this->engagement = GalleryCategory::create(['name' => 'Engagement', 'is_published' => true]);
    }

    private function event(GalleryCategory $c, string $title, int $photos, array $extra = []): GalleryEvent
    {
        $e = GalleryEvent::create($extra + ['gallery_category_id' => $c->id, 'title' => $title, 'is_published' => true]);
        for ($i = 1; $i <= $photos; $i++) {
            GalleryImage::create(['gallery_event_id' => $e->id, 'gallery_category_id' => $c->id, 'title' => "$title photo $i", 'path' => "gallery/".md5($title.$i).'.jpg', 'width' => 1200, 'height' => $i % 2 ? 800 : 1500, 'sort_order' => $i, 'is_published' => true]);
        }

        return $e;
    }

    public function test_story_place_shows_with_date_and_event_type(): void
    {
        $corp = GalleryCategory::create(['name' => 'Corporate Events', 'is_published' => true]);
        $this->event($corp, 'Quantitative Brokers', 2, ['event_date' => '2026-12-15', 'location' => 'Kerala', 'slug' => 'qb']);
        $this->event($corp, 'No place', 1, ['event_date' => '2026-12-01', 'slug' => 'np']);

        // Portfolio: "Date / Place / Event type" on one line
        $html = $this->get('/portfolio')->assertOk()->getContent();
        $this->assertStringContainsString('<span class="pf-entry__meta">Dec 15, 2026 / Kerala / Corporate Events</span>', $html);
        $this->assertStringContainsString('<span class="pf-entry__meta">Dec 1, 2026 / Corporate Events</span>', $html, 'no place: no empty slash');

        // story page: date, then place (same style), then event type
        $html = $this->get('/portfolio/qb')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~story-hero__date">15 Dec 2026</span>\s*<span class="story-hero__date story-hero__place">Kerala</span>\s*<span class="story-hero__date story-hero__type">Corporate Events</span>~', $html);
        $this->assertStringNotContainsString('story-hero__place', $this->get('/portfolio/np')->getContent());
    }

    public function test_function_then_events_then_the_events_own_photos(): void
    {
        $anu = $this->event($this->wedding, 'Anu & Rahul | Kochi', 5, ['location' => 'Kochi', 'intro' => '<p>A monsoon wedding.</p>']);
        $this->event($this->wedding, 'Meera & Arjun', 3);
        $this->event($this->engagement, 'Riya & Sam', 2);
        $this->event($this->wedding, 'Empty one', 0);
        $this->event($this->wedding, 'Draft one', 2, ['is_published' => false]);
        GalleryImage::create(['gallery_category_id' => $this->wedding->id, 'title' => 'Loose wedding photo', 'path' => 'gallery/loose.jpg', 'is_published' => true]);

        // 1. Portfolio: only stories (cover + title), no categories
        $html = $this->get('/portfolio')->assertOk()->getContent();
        $this->assertSame(3, substr_count($html, 'class="pf-entry"'), 'stories with photos only');
        foreach (['/portfolio/anu-rahul-kochi', '/portfolio/meera-arjun', '/portfolio/riya-sam'] as $u) {
            $this->assertStringContainsString('href="'.$u.'"', $html);
        }
        $this->assertStringContainsString('<span class="pf-entry__title">Anu &amp; Rahul | Kochi</span>', $html);
        $this->assertSame(2, substr_count($html, 'class="pf-masonry__col"'), 'two staggered columns');
        $this->assertGreaterThan(2, substr_count($html, 'class="pf-slide'), 'photo slideshow on the left');
        $this->assertStringContainsString('js/portfolio-split.js', $html);
        foreach (['Draft one', 'Empty one', 'href="/portfolio/wedding"', 'href="/gallery/', 'Our Work', 'stories__head'] as $no) {
            $this->assertStringNotContainsString($no, $html, $no);
        }

        // 2. no category pages: old addresses redirect
        $this->get('/portfolio/wedding')->assertRedirect('/portfolio');
        $this->get('/portfolio/wedding/anu-rahul-kochi')->assertRedirect('/portfolio/anu-rahul-kochi');

        // 3. one story: full-screen cover, title, only its own photos, no videos
        $vc = VideoCategory::create(['name' => 'Wedding', 'is_published' => true]);
        Video::create(['video_category_id' => $vc->id, 'title' => 'Some film', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'is_published' => true]);
        $html = $this->get('/portfolio/anu-rahul-kochi')->assertOk()->getContent();
        $this->assertStringContainsString('<header class="story-hero">', $html);
        $this->assertStringContainsString('class="story-hero__img"', $html);
        $this->assertStringContainsString('<h1 class="story-hero__title">Anu &amp; Rahul | Kochi</h1>', $html);
        $this->assertStringContainsString('A monsoon wedding.', $html);
        $this->assertSame(5, substr_count($html, 'class="story-photo"'));
        for ($i = 1; $i <= 5; $i++) {
            $this->assertStringContainsString('Anu &amp; Rahul | Kochi photo '.$i, $html);
        }
        foreach (['Meera &amp; Arjun photo', 'Riya &amp; Sam photo', 'Loose wedding photo', 'Some film', 'data-video'] as $no) {
            $this->assertStringNotContainsString($no, $html, $no);
        }
        $this->assertStringContainsString('More Stories', $html);
        $this->assertStringContainsString('href="/portfolio/meera-arjun"', $html);

        $this->get('/portfolio/empty-one')->assertNotFound();
        $this->get('/portfolio/draft-one')->assertNotFound();
        $this->get('/portfolio/nothing-here')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertSee('/portfolio/anu-rahul-kochi');
    }

    public function test_story_addresses_are_unique_across_categories(): void
    {
        $a = $this->event($this->wedding, 'Anu & Rahul', 1);
        $b = $this->event($this->engagement, 'Anu & Rahul', 1);
        $this->assertSame('anu-rahul', $a->slug);
        $this->assertSame('anu-rahul-2', $b->slug);
        $this->get('/portfolio/anu-rahul-2')->assertOk()->assertSee('Anu &amp; Rahul', false);
    }

    public function test_admin_creates_a_story_uploads_into_it_and_moves_existing_photos(): void
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('super-admin');
        $this->actingAs($u);

        Livewire::test(CreateGalleryEvent::class)->fillForm(['gallery_category_id' => $this->engagement->id, 'title' => 'Akhila & Arjun', 'location' => 'Thrissur'])
            ->call('create')->assertHasNoFormErrors();
        $ev = GalleryEvent::firstOrFail();
        $this->assertSame('akhila-arjun', $ev->slug);

        Livewire::test(CreateGalleryImage::class)
            ->fillForm(['gallery_category_id' => $this->engagement->id, 'gallery_event_id' => $ev->id,
                'uploads' => [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.jpg', 600, 800)]])
            ->call('create')->assertHasNoFormErrors();
        $this->assertSame(2, $ev->images()->count());

        $old = GalleryImage::create(['gallery_category_id' => $this->engagement->id, 'title' => 'Uploaded earlier', 'path' => 'gallery/e.jpg', 'is_published' => true]);
        Livewire::test(ListGalleryImages::class)->selectTableRecords([$old->id])
            ->callAction(TestAction::make('story')->table()->bulk(), ['gallery_event_id' => $ev->id]);
        $this->assertSame($ev->id, $old->fresh()->gallery_event_id);
        $this->assertSame(3, substr_count($this->get('/portfolio/akhila-arjun')->assertOk()->getContent(), 'class="story-photo"'));

        // moving a photo to another category takes it out of the story
        $old->fresh()->update(['gallery_category_id' => $this->wedding->id]);
        $this->assertNull($old->fresh()->gallery_event_id);
    }

    public function test_categories_without_stories_are_not_on_the_portfolio(): void
    {
        GalleryImage::create(['gallery_category_id' => $this->engagement->id, 'title' => 'E1', 'path' => 'gallery/e1.jpg', 'is_published' => true]);
        $html = $this->get('/portfolio')->assertOk()->getContent();
        $this->assertStringNotContainsString('Engagement', $html);
        $this->assertStringContainsString('Our stories will appear here soon.', $html);
        $this->get('/portfolio/engagement')->assertRedirect('/portfolio');
    }

    public function test_first_stories_are_built_from_the_photos_already_on_the_site(): void
    {
        $eng = GalleryCategory::create(['name' => 'Engagement-Photography', 'slug' => 'engagement-photography', 'is_published' => true, 'description' => 'Sample gallery: bridal portraits and jewellery.']);
        $own = GalleryCategory::create(['name' => 'Candid', 'slug' => 'candid-photography', 'is_published' => true, 'description' => 'Written by the client']);
        Storage::disk('public')->put('gallery/n5XDbLfdY5mrGzoHRtTYE9GGwK11wrsdXOhppDca.jpg', 'x');
        foreach (['1CsGH8yNDAjRqXC6Ua0Ij8DpeCCDgqODqV7iLp6s', 'n5XDbLfdY5mrGzoHRtTYE9GGwK11wrsdXOhppDca', 'JjZBQjTvdW1SWzwmGDjfMhWIUJlGPFzRYwqatmmW', 'tKPj4TM9a5vyMGUm500p5y7mgfXMtgTViqjLaP1a', 'b8ZPe0rjvBV7uA16EdaPy01E00sJAoJZJtF9KNrp', 'jyuzaeE8x2uqauyCCaw4kkmFigQbqsTfHFp9lKZ1', 'someOtherPhoto'] as $n) {
            GalleryImage::create(['gallery_category_id' => $eng->id, 'path' => "gallery/$n.jpg", 'width' => 800, 'height' => 1200, 'is_published' => true]);
        }

        (require database_path('migrations/2026_12_21_000000_create_portfolio_stories_from_current_photos.php'))->up();

        $this->assertSame(2, GalleryEvent::count());
        $np = GalleryEvent::where('slug', 'nupur-pratham')->firstOrFail();
        $this->assertSame(3, $np->images()->count());
        $this->assertSame('gallery/events/n5XDbLfdY5mrGzoHRtTYE9GGwK11wrsdXOhppDca.jpg', $np->cover_path);
        $this->assertSame(3, GalleryEvent::where('slug', 'kerala-temple-pond-engagement')->firstOrFail()->images()->count());
        $this->assertNull(GalleryImage::where('path', 'gallery/someOtherPhoto.jpg')->value('gallery_event_id'));
        $this->assertStringStartsWith('The ring, the families', $eng->fresh()->description);
        $this->assertSame('Written by the client', $own->fresh()->description, 'texts written by the client stay');

        $html = $this->get('/portfolio')->assertOk()->getContent();
        $this->assertStringContainsString('href="/portfolio/nupur-pratham"', $html);
        $this->get('/portfolio/nupur-pratham')->assertOk()->assertSee('Among Ancient Temple Pillars');

        // running again (or after the client made stories) changes nothing
        (require database_path('migrations/2026_12_21_000000_create_portfolio_stories_from_current_photos.php'))->up();
        $this->assertSame(2, GalleryEvent::count());
    }

    public function test_admin_adds_an_entry_with_bride_and_groom_and_its_photos_in_one_go(): void
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('super-admin');
        $this->actingAs($u);

        Livewire::test(CreateGalleryEvent::class)->fillForm([
            'gallery_category_id' => $this->wedding->id, 'bride_name' => 'Anu', 'groom_name' => 'Rahul',
            'photos' => [UploadedFile::fake()->image('a.jpg', 800, 1200), UploadedFile::fake()->image('b.jpg', 1200, 800), UploadedFile::fake()->image('c.jpg', 800, 1200)],
        ])->call('create')->assertHasNoFormErrors();

        $ev = GalleryEvent::firstOrFail();
        $this->assertSame('Anu & Rahul', $ev->title);
        $this->assertSame('anu-rahul', $ev->slug);
        $this->assertSame(3, $ev->images()->count());
        $this->assertSame([1, 2, 3], $ev->images()->pluck('sort_order')->all());
        $this->assertSame(3, $this->wedding->images()->count());
        $this->assertSame(3, substr_count($this->get('/portfolio/anu-rahul')->assertOk()->getContent(), 'class="story-photo"'));
        $this->assertStringContainsString('href="/portfolio/anu-rahul"', $this->get('/portfolio')->getContent());

        // no names and no title: the title is required
        Livewire::test(CreateGalleryEvent::class)->fillForm(['gallery_category_id' => $this->wedding->id])
            ->call('create')->assertHasFormErrors(['title' => 'required']);
    }
}
