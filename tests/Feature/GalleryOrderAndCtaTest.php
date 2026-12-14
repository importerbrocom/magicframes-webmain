<?php

namespace Tests\Feature;

use App\Filament\Resources\FeaturedPhotos\Pages\ListFeaturedPhotos;
use App\Filament\Resources\GalleryImages\Pages\CreateGalleryImage;
use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use App\Models\HomeSection;
use App\Models\Service;
use App\Models\Setting;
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

class GalleryOrderAndCtaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed([RolesAndAdminSeeder::class, SiteContentSeeder::class]);
        Filament::setCurrentPanel('admin');
    }

    private function admin(): void
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('super-admin');
        $this->actingAs($u);
    }

    private function photos(string $cat, int $n): GalleryCategory
    {
        $c = GalleryCategory::create(['name' => $cat, 'is_published' => true]);
        for ($i = 1; $i <= $n; $i++) {
            GalleryImage::create(['gallery_category_id' => $c->id, 'title' => "$cat $i", 'path' => "gallery/$cat-$i.jpg", 'sort_order' => $i, 'is_published' => true]);
        }

        return $c;
    }

    private function order(string $url): array
    {
        return collect($this->getJson($url)->assertOk()->json('data'))->pluck('title')->all();
    }

    public function test_home_page_has_the_get_in_touch_band_last(): void
    {
        $migration = require database_path('migrations/2026_12_14_000000_add_home_get_in_touch_block.php');
        $migration->up();
        $html = $this->get('/')->assertOk()->getContent();
        $band = strpos($html, 'block block--cta');
        $this->assertNotFalse($band);
        $this->assertStringContainsString('href="/contact" class="btn">Get in Touch</a>', $html);
        foreach (HomeSection::visible()->where('key', '!=', 'cta')->pluck('key') as $key) {
            $this->assertLessThan($band, max(0, (int) strpos($html, 'id="'.$key.'"')), "$key comes before the band");
        }
        $this->assertLessThan(strpos($html, '<footer'), $band, 'right above the footer');
    }

    public function test_service_page_offers_open_gallery_and_open_videos(): void
    {
        Storage::disk('public')->put('services/gallery/a.jpg', 'x');
        Service::create(['title' => 'Engagement', 'is_published' => true,
            'gallery' => [['image' => 'services/gallery/a.jpg', 'title' => 'Ring']],
            'videos' => [['title' => 'Film', 'source' => 'link', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ']]]);
        $html = $this->get('/services/engagement')->assertOk()->getContent();
        $this->assertStringContainsString('{"@context":"https://schema.org","@type":"Service"', $html, 'structured data is valid JSON-LD again');
        $this->assertMatchesRegularExpression('~href="#gallery" class="btn btn--outline" data-open-gallery~', $html);
        $this->assertMatchesRegularExpression('~href="#videos" class="btn btn--outline" data-open-videos~', $html);
        $this->assertStringContainsString('Enquire now', $html);

        // without its own photos / videos: the matching gallery and video category
        $this->photos('Wedding Photography', 2);
        VideoCategory::create(['name' => 'Wedding Photography', 'is_published' => true]);
        Service::create(['title' => 'Wedding Photography', 'is_published' => true]);
        $html = $this->get('/services/wedding-photography')->assertOk()->getContent();
        $this->assertStringContainsString('href="/gallery/wedding-photography" class="btn btn--outline"', $html);
        $this->assertStringContainsString('href="/videos?category=wedding-photography" class="btn btn--outline"', $html);
    }

    public function test_photos_and_videos_are_shuffled_per_hour_and_stable_for_load_more(): void
    {
        $this->photos('Engagement', 30);
        $fixed = array_map(fn ($i) => "Engagement $i", range(1, 30));

        $a = array_merge($this->order('/api/v1/gallery/images?category=engagement&per_page=15&seed=101'), $this->order('/api/v1/gallery/images?category=engagement&per_page=15&page=2&seed=101'));
        $this->assertNotSame($fixed, $a, 'shuffled');
        $this->assertEqualsCanonicalizing($fixed, $a, 'page 1 + page 2 = every photo once');
        $this->assertNotSame($a, array_merge($this->order('/api/v1/gallery/images?category=engagement&per_page=15&seed=102'), $this->order('/api/v1/gallery/images?category=engagement&per_page=15&page=2&seed=102')), 'another hour, another order');

        // the category page uses the same order as its "Load more"
        $cat = collect($this->getJson('/api/v1/gallery/categories/engagement?per_page=15&seed=101')->json('images.data'))->pluck('title')->all();
        $this->assertSame(array_slice($a, 0, 15), $cat);
        $this->get('/gallery/engagement')->assertOk()->assertSee('data-seed=', false);

        Setting::setMany(['gallery.shuffle' => '0']);
        $this->assertSame(array_slice($fixed, 0, 15), $this->order('/api/v1/gallery/images?category=engagement&per_page=15&seed=101'), 'switched off: admin order');

        $vc = VideoCategory::create(['name' => 'Engagement', 'is_published' => true]);
        foreach (range(1, 12) as $i) {
            Video::create(['video_category_id' => $vc->id, 'title' => "Film $i", 'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'sort_order' => $i, 'is_published' => true]);
        }
        $v = $this->order('/api/v1/videos?category=engagement&per_page=12&seed=101');
        $this->assertNotSame(array_map(fn ($i) => "Film $i", range(1, 12)), $v);
        $this->assertCount(12, $v);
    }

    public function test_all_photos_mixed_with_no_two_of_one_category_side_by_side(): void
    {
        $this->photos('Engagement', 12);
        $this->photos('Wedding', 8);
        $this->photos('Haldi', 5);
        $all = array_merge($this->order('/api/v1/gallery/images?per_page=13&seed=7'), $this->order('/api/v1/gallery/images?per_page=13&page=2&seed=7'));
        $this->assertCount(25, $all);
        $this->assertCount(25, array_unique($all), 'every photo once across Load more');
        $cats = array_map(fn ($t) => explode(' ', $t)[0], $all);
        for ($i = 1; $i < 25; $i++) {
            $this->assertNotSame($cats[$i - 1], $cats[$i], "positions $i and ".($i + 1)." are both {$cats[$i]}");
        }
        $this->assertNotSame($all, array_merge($this->order('/api/v1/gallery/images?per_page=13&seed=8'), $this->order('/api/v1/gallery/images?per_page=13&page=2&seed=8')));

        $html = $this->get('/services')->assertOk()->getContent();
        $this->assertStringContainsString('href="/gallery" class="btn btn--outline"', $html);
        $this->assertStringContainsString('href="/videos" class="btn btn--outline"', $html);
        $this->assertGreaterThan(strpos($html, 'class="services section"'), strpos($html, 'Open Gallery'), 'after the services');
        $this->assertLessThan(strpos($html, '<footer'), strpos($html, 'Open Gallery'), 'right above the footer');
        $this->assertStringContainsString('Gallery &amp; Films', $html);
        $this->assertStringNotContainsString('Enquire now', $html);
    }

    public function test_a_photo_opens_its_own_collection_starting_with_that_photo(): void
    {
        $wedding = $this->photos('Wedding', 30);
        $this->photos('Engagement', 3);
        $pick = GalleryImage::where('title', 'Wedding 17')->first();

        // Gallery and Portfolio pages: every photo links to its own gallery
        foreach (['/gallery', '/portfolio'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('data-related', $html);
            $this->assertMatchesRegularExpression('~href="/gallery/(wedding|engagement)\?photo=\d+" data-collection=~', $html, $url);
        }
        $this->assertSame('/gallery/wedding', collect($this->getJson('/api/v1/gallery/images?per_page=60')->json('data'))->firstWhere('id', $pick->id)['category']['slug'] ? '/gallery/wedding' : null);

        // the collection page: the clicked photo first (highlighted, opened large), the rest after it, no repeats
        $res = $this->get('/gallery/wedding?photo='.$pick->id)->assertOk();
        $imgs = $res->viewData('images');
        $this->assertSame($pick->id, $imgs[0]['id']);
        $this->assertCount(25, $imgs, "the chosen photo + the first 24 others");
        $this->assertCount(25, array_unique(array_column($imgs, 'id')));
        $html = $res->getContent();
        $this->assertStringContainsString('data-exclude="'.$pick->id.'" data-open-selected', $html);
        $this->assertStringContainsString('m-item is-selected', $html);
        $this->assertStringNotContainsString('data-collection=', $html, 'inside the collection, photos open large (lightbox)');
        $more = collect($this->getJson("/api/v1/gallery/images?category=wedding&per_page=24&page=2&exclude={$pick->id}&seed=".\App\Support\Shuffle::seed())->json('data'))->pluck('id')->all();
        $this->assertNotContains($pick->id, $more, 'Load more does not repeat it');
        $this->assertCount(30, array_unique(array_merge(array_column($imgs, 'id'), $more)), 'all 30 wedding photos reachable');

        // a photo from another gallery is ignored
        $other = GalleryImage::where('title', 'Engagement 1')->first();
        $this->assertNotSame($other->id, $this->get('/gallery/wedding?photo='.$other->id)->viewData('images')[0]['id']);
    }

    public function test_category_slug_with_capital_letters_still_opens_the_collection(): void
    {
        $c = GalleryCategory::create(['name' => 'Engagement-Photography', 'slug' => 'Engagement-photography', 'is_published' => true]);
        $this->assertSame('engagement-photography', $c->slug, 'saved lower-case');
        $p = GalleryImage::create(['gallery_category_id' => $c->id, 'title' => 'Ring', 'path' => 'gallery/r.jpg', 'is_published' => true]);

        $this->get('/gallery/Engagement-photography?photo='.$p->id)->assertRedirect('/gallery/engagement-photography?photo='.$p->id);
        $res = $this->get('/gallery/engagement-photography?photo='.$p->id)->assertOk();
        $this->assertSame($p->id, $res->viewData('images')[0]['id']);
        $this->assertStringContainsString('href="/gallery/engagement-photography?photo='.$p->id.'"', $this->get('/gallery')->getContent());

        // existing capital slugs are fixed by the migration
        \Illuminate\Support\Facades\DB::table('gallery_categories')->where('id', $c->id)->update(['slug' => 'Engagement-photography']);
        (require database_path('migrations/2026_12_15_000000_lowercase_gallery_category_slugs.php'))->up();
        $this->assertSame('engagement-photography', $c->fresh()->slug);
    }

    public function test_discover_our_stories_shows_the_portfolio_photos_as_a_photo_grid(): void
    {
        $this->photos('Wedding', 8);
        GalleryImage::whereIn('title', ['Wedding 2', 'Wedding 5'])->get()->each->update(['is_featured' => true]);
        HomeSection::where('key', 'recent')->update(['is_visible' => true, 'label' => 'The Gallery', 'title' => 'Discover Our Stories', 'items_limit' => 6]);
        $html = $this->get('/')->assertOk()->getContent();
        preg_match('~<section class="section recent recent--photos".*?</section>~s', $html, $m);
        $this->assertNotEmpty($m, 'block rendered');
        $this->assertStringContainsString('Discover Our Stories', $m[0]);
        $this->assertStringNotContainsString('pf-card', $m[0], 'no category cards');
        $this->assertSame(2, substr_count($m[0], 'class="gallery__item"'), 'the featured (Portfolio) photos');
        $id = GalleryImage::where('title', 'Wedding 2')->value('id');
        $this->assertStringContainsString('href="/gallery/wedding?photo='.$id.'"', $m[0]);
    }

    public function test_featured_photos_have_their_own_order(): void
    {
        $c = $this->photos('Weddings', 3);
        GalleryImage::whereIn('title', ['Weddings 3', 'Weddings 1'])->get()->each->update(['is_featured' => true]);   // 1 then 3 (by id)
        $this->assertSame(['Weddings 1', 'Weddings 3'], $this->order('/api/v1/gallery/images?featured=1'));

        $this->admin();
        $three = GalleryImage::where('title', 'Weddings 3')->first();
        Livewire::test(ListFeaturedPhotos::class)->assertCanSeeTableRecords(GalleryImage::where('is_featured', true)->get())
            ->assertCanNotSeeTableRecords(GalleryImage::where('is_featured', false)->get())
            ->callAction(TestAction::make('top')->table($three));
        $this->assertSame(['Weddings 3', 'Weddings 1'], $this->order('/api/v1/gallery/images?featured=1'));
        $this->assertSame('Weddings 3', collect($this->get('/portfolio')->viewData('images'))->first()['title']);
    }

    public function test_bulk_upload_can_feature_the_first_photo_and_set_the_cover(): void
    {
        $this->admin();
        $cat = GalleryCategory::create(['name' => 'Engagement', 'is_published' => true]);
        Livewire::test(CreateGalleryImage::class)
            ->fillForm([
                'gallery_category_id' => $cat->id,
                'uploads' => [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.jpg', 800, 600), UploadedFile::fake()->image('c.jpg', 800, 600)],
                'feature_mode' => 'first', 'set_cover' => true,
            ])->call('create')->assertHasNoFormErrors();

        $imgs = GalleryImage::orderBy('sort_order')->get();
        $this->assertCount(3, $imgs);
        $this->assertSame([true, false, false], $imgs->pluck('is_featured')->all());
        $this->assertSame([1, 2, 3], $imgs->pluck('sort_order')->all());
        $cover = $cat->fresh()->cover_path;
        $this->assertStringStartsWith('gallery/covers/', $cover);
        Storage::disk('public')->assertExists($cover);
    }
}
