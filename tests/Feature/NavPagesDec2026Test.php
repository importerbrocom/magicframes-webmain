<?php

namespace Tests\Feature;

use App\Models\HomeSection;
use App\Models\NavigationMenu;
use App\Models\Page;
use App\Models\Service;
use App\Models\Testimonial;
use Database\Seeders\RolesAndAdminSeeder;
use Database\Seeders\SiteContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NavPagesDec2026Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed([RolesAndAdminSeeder::class, SiteContentSeeder::class]);
    }

    public function test_header_has_no_home_films_and_a_discover_dropdown(): void
    {
        $html = $this->get('/about')->assertOk()->getContent();
        preg_match('~<header.*?</header>~s', $html, $m);
        $header = $m[0];
        $this->assertStringNotContainsString('class="nav__link">Home</a>', $header);
        $this->assertStringContainsString('href="/films" class="nav__link">Films</a>', $header);
        $this->assertMatchesRegularExpression('~<li class="nav__drop"><button type="button" class="nav__link nav__drop-btn" aria-expanded="false" aria-haspopup="true">The Journey~', $header);
        foreach (['/blog">Blog', '/testimonials">Testimonials', '/learn-more">Learn More'] as $sub) {
            $this->assertStringContainsString('href="'.$sub, str_replace(' class="nav__sub-link"', '', $header));
        }
        $this->assertStringContainsString('mobile-menu__label">The Journey', $html, 'grouped in the phone menu');
        $this->get('/blog')->assertOk()->assertSee('nav__drop-btn active', false);
    }

    public function test_migration_rebuilds_a_live_menu(): void
    {
        NavigationMenu::query()->delete();
        foreach ([['header_left', 'Home', '/', 0], ['header_left', 'About', '/about', 1], ['header_left', 'Portfolio', '/portfolio', 2],
            ['header_right', 'Blog', '/blog', 0], ['header_right', 'Services', '/services', 1], ['header_right', 'Contact', '/contact', 2]] as [$loc, $label, $url, $o]) {
            NavigationMenu::create(['location' => $loc, 'label' => $label, 'url' => $url, 'sort_order' => $o]);
        }
        $m = require database_path('migrations/2026_12_16_000000_menu_dropdown_films_testimonials_learn_more.php');
        \Illuminate\Support\Facades\Schema::table('navigation_menus', fn ($t) => $t->dropConstrainedForeignId('parent_id'));
        \Illuminate\Support\Facades\Schema::table('testimonials', fn ($t) => $t->dropColumn('feature_photo_path'));
        $m->up();
        (require database_path('migrations/2026_12_17_000000_rename_discover_menu_to_the_journey.php'))->up();

        $menus = $this->getJson('/api/v1/site')->json('data.menus');
        $this->assertSame(['About', 'Portfolio', 'Films'], collect($menus['left'])->pluck('label')->all());
        $this->assertSame(['The Journey', 'Services', 'Contact'], collect($menus['right'])->pluck('label')->all());
        $this->assertSame(['Blog', 'Testimonials', 'Learn More'], collect($menus['right'][0]['children'])->pluck('label')->all());
        $this->assertFalse(NavigationMenu::where('label', 'Home')->value('is_visible'), 'Home only hidden');
    }

    public function test_films_page_shows_the_videos(): void
    {
        $vc = \App\Models\VideoCategory::create(['name' => 'Weddings', 'is_published' => true]);
        \App\Models\Video::create(['video_category_id' => $vc->id, 'title' => 'Our film', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'is_published' => true]);
        $this->get('/films')->assertOk()->assertSee('data-videos', false)->assertSee('Our film')->assertSee('<link rel="canonical" href="'.url('/films').'"', false);
        $this->get('/videos')->assertOk();
    }

    public function test_testimonials_page_lists_all_with_photo_on_the_right(): void
    {
        Storage::disk('public')->put('testimonials/photos/a.jpg', 'x');
        Testimonial::create(['client_name' => 'Anu & Rahul', 'body' => 'Wonderful team.', 'rating' => 5, 'is_published' => true, 'feature_photo_path' => 'testimonials/photos/a.jpg']);
        Testimonial::create(['client_name' => 'Meera', 'body' => 'Loved our photos.', 'rating' => 5, 'is_published' => true]);
        $html = $this->get('/testimonials')->assertOk()->getContent();
        $this->assertSame(2, preg_match_all('~<article class="tm-item~', $html));
        $this->assertStringContainsString('tm-item__media', $html);
        $this->assertStringContainsString('tm-item tm-item--text', $html, 'no photo: words only');
        $this->assertStringContainsString('fa-quote-left', $html);
        $this->assertStringContainsString('Anu &amp; Rahul', $html);
    }

    public function test_learn_more_page_is_built_from_the_services_as_photo_bands(): void
    {
        Storage::disk('public')->put('services/wedding.jpg', 'x');
        Service::create(['title' => 'Wedding Photography', 'short_description' => 'Full-day coverage of your wedding.', 'image_path' => 'services/wedding.jpg', 'is_published' => true]);
        Service::create(['title' => 'No Photo', 'is_published' => true]);
        $page = Page::where('slug', 'learn-more')->first();
        $page->sections()->delete();
        $m = require database_path('migrations/2026_12_16_000000_menu_dropdown_films_testimonials_learn_more.php');
        (fn () => $this->seedLearnMore())->call($m);

        $bands = $page->sections()->get();
        $this->assertCount(1, $bands, 'only services with a photo');
        $this->assertSame('band', $bands[0]->type);
        $this->assertNotSame('services/wedding.jpg', $bands[0]->image_path, 'a copy, so the service photo stays safe');
        Storage::disk('public')->assertExists($bands[0]->image_path);

        $html = $this->get('/learn-more')->assertOk()->getContent();
        $this->assertStringContainsString('class="lm-band"', $html);
        $this->assertStringContainsString('Full-day coverage of your wedding.', $html);
        $this->assertStringContainsString('href="/services/wedding-photography" class="lm-band__link"', $html);
    }

    public function test_instagram_block_sits_at_the_bottom_above_the_get_in_touch_band(): void
    {
        HomeSection::where('key', 'social')->update(['sort_order' => 3]);
        $m = require database_path('migrations/2026_12_16_000000_menu_dropdown_films_testimonials_learn_more.php');
        \Illuminate\Support\Facades\Schema::table('navigation_menus', fn ($t) => $t->dropConstrainedForeignId('parent_id'));
        \Illuminate\Support\Facades\Schema::table('testimonials', fn ($t) => $t->dropColumn('feature_photo_path'));
        $m->up();
        $order = HomeSection::orderBy('sort_order')->pluck('key')->all();
        $this->assertSame(['social', 'cta'], array_slice($order, -2));
    }

    public function test_footer_explore_has_films_the_journey_and_contact(): void
    {
        \App\Models\NavigationMenu::where('location', 'footer')->where('label', 'Films')->update(['label' => 'Videos', 'url' => '/videos']);
        \App\Models\NavigationMenu::where('location', 'footer')->whereIn('label', ['The Journey', 'Contact'])->delete();
        (require database_path('migrations/2026_12_18_000000_footer_films_contact_journey.php'))->up();
        $labels = collect($this->getJson('/api/v1/site')->json('data.menus.footer'))->pluck('label')->all();
        foreach (['Films', 'The Journey', 'Contact'] as $l) {
            $this->assertContains($l, $labels);
        }
        $this->assertNotContains('Videos', $labels);
        preg_match('~<footer.*?</footer>~s', $this->get('/')->getContent(), $m);
        $this->assertStringContainsString('href="/films"', $m[0]);
        $this->assertStringContainsString('href="/learn-more"', $m[0]);

        (require database_path('migrations/2026_12_19_000000_footer_the_journey_group.php'))->up();
        $footer = $this->getJson('/api/v1/site')->json('data.menus.footer');
        $this->assertNotContains('Blog', collect($footer)->pluck('label')->all(), 'Blog no longer on its own');
        $j = collect($footer)->firstWhere('label', 'The Journey');
        $this->assertSame(['Blog', 'Testimonials', 'Learn More'], collect($j['children'])->pluck('label')->all());
        preg_match('~<footer.*?</footer>~s', $this->get('/')->getContent(), $m);
        $this->assertMatchesRegularExpression('~<li class="footer__group"><span>The Journey</span>\s*<ul class="footer__sub"><li><a href="/blog"~', $m[0]);
    }
}
