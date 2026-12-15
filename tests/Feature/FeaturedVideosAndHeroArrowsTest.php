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

    public function test_featured_videos_tab_picks_orders_and_shows_its_own_home_block(): void
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('super-admin');
        $this->actingAs($u);

        $a = $this->film('Alpha film');
        $b = $this->film('Beta film');
        $c = $this->film('Gamma film', ['is_featured' => true]);   // "Featured Films" toggle only

        $this->get(FeaturedVideoResource::getUrl('index'))->assertOk()->assertSee('Featured Videos');
        Livewire::test(ListFeaturedVideos::class)
            ->callAction('add', data: ['videos' => [$b->id, $a->id]])->assertHasNoActionErrors()
            ->assertCanSeeTableRecords([$a, $b])->assertCanNotSeeTableRecords([$c]);
        $this->assertSame([$b->id, $a->id], Video::where('in_featured_videos', true)->orderBy('featured_videos_sort')->pluck('id')->all());

        $this->assertSame(1, HomeSection::where('key', 'featured_videos')->count());
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('home-featured-videos', $html);
        $block = substr($html, strpos($html, 'home-featured-videos'));
        $block = substr($block, 0, strpos($block, '</section>'));
        $this->assertStringContainsString('vgrid--films', $block);
        $this->assertLessThan(strpos($block, 'Alpha film'), strpos($block, 'Beta film'), 'shown in the list order');
        $this->assertStringNotContainsString('Gamma film', $block, 'separate from the Featured Films toggle');

        // Move to first, then remove: the film stays on the Films page
        Livewire::test(ListFeaturedVideos::class)->callAction(TestAction::make('top')->table($a));
        $this->assertSame($a->id, Video::where('in_featured_videos', true)->orderBy('featured_videos_sort')->value('id'));
        Livewire::test(ListFeaturedVideos::class)->callAction(TestAction::make('remove')->table($a))
            ->callAction(TestAction::make('remove')->table($b));
        $this->assertSame(0, Video::where('in_featured_videos', true)->count());
        $this->assertStringNotContainsString('home-featured-videos', $this->get('/')->getContent(), 'empty block is not shown');
        $this->get('/videos')->assertSee('Alpha film');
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
        $this->assertStringContainsString('aria-label="Previous slide"', $html);

        HeroSlide::where('heading', 'Two')->first()->delete();   // model delete clears the page cache
        $this->assertStringNotContainsString('heroArrows', $this->get('/')->getContent(), 'one slide: no arrows');
    }
}
