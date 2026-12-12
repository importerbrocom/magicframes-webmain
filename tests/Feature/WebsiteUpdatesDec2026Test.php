<?php

namespace Tests\Feature;

use App\Filament\Resources\BlogPosts\Pages\CreateBlogPost;
use App\Filament\Resources\GalleryImages\Pages\CreateGalleryImage;
use App\Models\BlogPost;
use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use App\Models\Header;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Services\ImageProcessor;
use Database\Seeders\RolesAndAdminSeeder;
use Database\Seeders\SiteContentSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class WebsiteUpdatesDec2026Test extends TestCase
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

    /** A real 640x400 AVIF photo (made with PHP's imageavif). */
    /** A real 640x400 AVIF photo (made with PHP's imageavif). */
    private function avif(): \Illuminate\Http\Testing\File
    {
        return UploadedFile::fake()->createWithContent('photo.avif', file_get_contents(base_path('tests/fixtures/sample.avif')));
    }

    public function test_large_limits_and_avif_are_allowed(): void
    {
        $this->assertContains('image/avif', config('media.image_mimes'));
        // defaults (the server .env may override them)
        $env = file_get_contents(base_path('.env.production.example'));
        $this->assertStringContainsString('MEDIA_MAX_IMAGE_KB=102400', $env);
        $this->assertStringContainsString('MEDIA_MAX_VIDEO_KB=2097152', $env);
        $this->assertStringContainsString("'MEDIA_MAX_IMAGE_KB', 102400", file_get_contents(config_path('media.php')));
        $this->assertStringContainsString('upload_max_filesize = 2048M', file_get_contents(public_path('.user.ini')));
    }

    public function test_avif_gallery_upload_gets_webp_variants(): void
    {
        $this->admin();
        $canDecode = @imagecreatefromstring(file_get_contents(base_path('tests/fixtures/sample.avif'))) !== false;
        $cat = GalleryCategory::create(['name' => 'Weddings']);
        Livewire::test(CreateGalleryImage::class)
            ->fillForm(['gallery_category_id' => $cat->id, 'uploads' => [$this->avif()]])
            ->call('create')->assertHasNoFormErrors();
        $img = GalleryImage::firstOrFail();
        $this->assertStringEndsWith('.avif', $img->path);
        $this->assertSame(640, $img->width);
        if ($canDecode) {
            $this->assertNotEmpty($img->variants, 'AVIF is resized to WebP variants like other photos');
        }
        $this->get('/portfolio')->assertOk()->assertSee('.avif', false);
    }

    public function test_blog_cover_image_and_videos_in_the_article(): void
    {
        $this->admin();
        Livewire::test(CreateBlogPost::class)
            ->fillForm([
                'title' => 'Video story', 'content' => '<p>Our day</p>', 'is_published' => true,
                'cover_path' => [$this->avif()],
                'videos' => [
                    ['title' => 'Highlights', 'source' => 'upload', 'file' => [UploadedFile::fake()->create('film.mp4', 5000, 'video/mp4')], 'caption' => 'Full film'],
                    ['title' => 'On YouTube', 'source' => 'link', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
                ],
            ])->call('create')->assertHasNoFormErrors();

        $post = BlogPost::firstOrFail();
        $this->assertStringEndsWith('.avif', $post->cover_path);
        $this->assertCount(2, $post->videos);
        $file = collect($post->videos)->firstWhere('source', 'upload')['file'];
        Storage::disk('public')->assertExists($file);

        $html = $this->get('/blog/video-story')->assertOk()->getContent();
        $this->assertStringContainsString('<video controls playsinline', $html);
        $this->assertStringContainsString(Storage::disk('public')->url($file), $html);
        $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $html);
        $this->assertStringContainsString('Full film', $html);

        // removing a video from the list deletes its file
        $post->update(['videos' => [collect($post->videos)->firstWhere('source', 'link')]]);
        Storage::disk('public')->assertMissing($file);
    }

    public function test_blog_categories_engagement_first_all_last(): void
    {
        foreach (['Wedding', 'Birthday', 'Engagement', 'Baptism'] as $i => $c) {
            BlogPost::create(['title' => "P$i", 'category' => $c, 'content' => '<p>x</p>', 'is_published' => true, 'published_at' => now()->subDay()]);
        }
        $html = $this->get('/blog')->assertOk()->getContent();
        preg_match_all('~class="filter[^"]*">([^<]+)</a>~', $html, $m);
        $this->assertSame(['All', 'Wedding', 'Engagement', 'Baptism', 'Birthday'], $m[1]);
    }

    public function test_about_page_small_map_and_studio_opens_google_maps(): void
    {
        Setting::setMany([
            'contact.map_embed_url' => 'https://www.google.com/maps/embed?pb=example',
            'contact.address' => "Magic Frames\nKochi",
            'google.maps_url' => 'https://maps.app.goo.gl/AtmVDUwujdQAchSx5',
        ]);
        Page::where('slug', 'about')->update(['is_published' => true]);

        $about = $this->get('/about')->assertOk()->getContent();
        $this->assertStringContainsString('map-embed--small', $about);
        $this->assertStringContainsString('google.com/maps/embed?pb=example', $about);
        $this->assertStringContainsString('href="https://maps.app.goo.gl/AtmVDUwujdQAchSx5"', $about);

        $contact = $this->get('/contact')->assertOk()->getContent();
        $this->assertStringContainsString('data-enquiry', $contact, 'contact form on the Contact page');
        $this->assertStringNotContainsString('map-embed', $contact, 'no map on the Contact page');
        $this->assertStringNotContainsString('Open in Google Maps</a>', $contact);
        $this->assertMatchesRegularExpression('~<h4>Studio</h4><p><a href="https://maps.app.goo.gl/AtmVDUwujdQAchSx5" target="_blank"~', $contact);

        // without the business link: a Google Maps search for the address
        Setting::setMany(['google.maps_url' => null]);
        $this->assertStringContainsString('google.com/maps/search/?api=1&amp;query=Magic%20Frames%20Kochi', $this->get('/contact')->getContent());
    }

    public function test_contact_form_shows_even_if_the_contact_page_template_changed(): void
    {
        Page::where('slug', 'contact')->update(['template' => 'default']);
        $this->get('/contact')->assertOk()->assertSee('data-enquiry', false);
    }

    public function test_header_is_cream(): void
    {
        $this->assertSame('cream', Header::query()->value('background_style') ?? (new Header)->getAttribute('background_style') ?? 'cream');
        Header::query()->update(['background_style' => 'solid']);
        $migration = require database_path('migrations/2026_12_13_000001_header_background_cream.php');
        $migration->up();
        $this->assertSame('cream', Header::query()->value('background_style'));
        $this->assertStringContainsString('header--cream', $this->get('/')->getContent());
    }
}
