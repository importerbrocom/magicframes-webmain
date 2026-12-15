<?php

namespace Tests\Feature;

use App\Filament\Resources\FeaturedVideos\FeaturedVideoResource;
use App\Filament\Resources\FeaturedVideos\Pages\ListFeaturedVideos;
use App\Models\HeroSlide;
use App\Models\HomeSection;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\RolesAndAdminSeeder;
use Database\Seeders\SiteContentSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FeaturedVideosAndHeroArrowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndAdminSeeder::class, SiteContentSeeder::class]);
        Filament::setCurrentPanel('admin');
    }

    private function film(string $title, array $a = []): Video
    {
        return Video::create($a + ['title' => $title, 'source_type' => 'youtube', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ']);
    }

    public function test_featured_films_tab_is_the_films_featured_switch(): void
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('super-admin');
        $this->actingAs($u);
        HomeSection::where('key', 'videos')->update(['is_visible' => true]);
        \App\Services\ContentCache::bump();

        $a = $this->film('Alpha film');
        $b = $this->film('Beta film');
        $c = $this->film('Gamma film', ['is_featured' => true]);   // marked Featured on the film itself

        $this->get(FeaturedVideoResource::getUrl('index'))->assertOk()->assertSee('Featured Films')->assertDontSee('Featured Videos');
        Livewire::test(ListFeaturedVideos::class)->assertCanSeeTableRecords([$c])->assertCanNotSeeTableRecords([$a, $b])
            ->callAction('add', data: ['videos' => [$b->id, $a->id]])->assertHasNoActionErrors()
            ->assertCanSeeTableRecords([$a, $b, $c]);
        $this->assertTrue($a->fresh()->is_featured, 'adding in the tab switches Featured on');
        $this->assertSame([$c->id, $b->id, $a->id], Video::where('is_featured', true)->orderBy('featured_videos_sort')->pluck('id')->all());

        // home "Featured Films" block shows the list in its order; the mosaic copy is off by default (no repeat)
        $html = $this->get('/')->assertOk()->getContent();
        $block = substr($html, strpos($html, 'home-videos'));
        $block = substr($block, 0, strpos($block, '</section>'));
        $this->assertLessThan(strpos($block, 'Beta film'), strpos($block, 'Gamma film'));
        $this->assertLessThan(strpos($block, 'Alpha film'), strpos($block, 'Beta film'));
        $this->assertStringNotContainsString('home-featured-videos', $html);

        // Move to first; Remove switches Featured off; the film stays on the Films page
        Livewire::test(ListFeaturedVideos::class)->callAction(TestAction::make('top')->table($a));
        $this->assertSame($a->id, Video::where('is_featured', true)->orderBy('featured_videos_sort')->value('id'));
        Livewire::test(ListFeaturedVideos::class)->callAction(TestAction::make('remove')->table($a));
        $this->assertFalse($a->fresh()->is_featured);
        $this->get('/videos')->assertSee('Alpha film');

        // switching Featured on a film puts it at the end of the list
        $a->update(['is_featured' => true]);
        $this->assertSame($a->id, Video::where('is_featured', true)->orderByDesc('featured_videos_sort')->value('id'));
    }

    public function test_hero_has_arrows_instead_of_dots(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        foreach (['One', 'Two'] as $h) {
            HeroSlide::create(['heading' => $h, 'image_path' => \Illuminate\Http\UploadedFile::fake()->image("$h.jpg", 1600, 900)->store('hero', 'public')]);
        }
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('heroDots', $html);
        $this->assertStringContainsString('id="heroArrows"', $html);
        $this->assertStringContainsString('aria-label="Next slide"', $html);
        $this->assertStringContainsString('class="hero__arrow hero__arrow--prev" data-dir="-1" aria-label="Previous slide"', $html);
        $this->assertStringContainsString('class="hero__arrow hero__arrow--next" data-dir="1"', $html);

        HeroSlide::where('heading', 'Two')->first()->delete();   // model delete clears the page cache
        $this->assertStringNotContainsString('heroArrows', $this->get('/')->getContent(), 'one slide: no arrows');
    }

    public function test_discover_our_stories_has_a_gallery_link_and_hero_uses_the_white_light(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $c = \App\Models\GalleryCategory::create(['name' => 'Wedding']);
        for ($i = 0; $i < 6; $i++) {
            \App\Models\GalleryImage::create(['gallery_category_id' => $c->id, 'path' => "gallery/p$i.jpg", 'width' => 1200, 'height' => 800, 'is_featured' => true, 'featured_sort' => $i]);
        }
        HomeSection::where('key', 'recent')->update(['is_visible' => true]);
        \App\Services\ContentCache::bump();

        $html = $this->get('/')->assertOk()->getContent();
        $block = substr($html, strpos($html, 'id="recent"'));
        $block = substr($block, 0, strpos($block, '</section>'));
        $this->assertSame(6, substr_count($block, 'class="gallery__item"'));
        $this->assertStringContainsString('<a href="/gallery" class="btn btn--outline">View Our Gallery</a>', $block);
        $this->assertGreaterThan(strrpos($block, 'gallery__item'), strpos($block, 'View Our Gallery'), 'below the photos');

        $fx = file_get_contents(public_path('js/fx.js'));
        $this->assertStringNotContainsStringIgnoringCase('gold', $fx, 'no golden effect left');
        $this->assertStringContainsString('if (hero) new Particles(hero);', $fx);
        $this->assertStringNotContainsString('54,30,8', file_get_contents(public_path('css/fx.css')), 'no warm golden shade');
    }
}
