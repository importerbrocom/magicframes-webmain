<?php

namespace Tests\Feature;

use App\Filament\Resources\Videos\Pages\CreateVideo;
use App\Models\HomeSection;
use App\Models\Page;
use App\Models\User;
use App\Models\Video;
use App\Services\ContentCache;
use Database\Seeders\RolesAndAdminSeeder;
use Database\Seeders\SiteContentSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FilmsAndServicesListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed([RolesAndAdminSeeder::class, SiteContentSeeder::class]);
    }

    public function test_an_uploaded_film_needs_no_cover_and_shows_the_video_itself(): void
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('super-admin');
        $this->actingAs($u);
        Filament::setCurrentPanel('admin');

        Livewire::test(CreateVideo::class)
            ->assertFormSet(['source_type' => 'upload'])
            ->assertFormFieldHidden('thumbnail_path')
            ->fillForm(['title' => 'Anu & Rahul Highlights', 'is_published' => true,
                'video_path' => UploadedFile::fake()->create('film.mp4', 2048, 'video/mp4')])
            ->call('create')->assertHasNoFormErrors();

        $v = Video::firstOrFail();
        $this->assertSame('upload', $v->source_type);
        $this->assertNull($v->thumbnail_path);

        $html = $this->get('/videos')->assertOk()->getContent();
        $this->assertStringContainsString('<video class="vcard__video" src="'.$v->file_url.'#t=0.5" muted playsinline loop preload="metadata"', $html);
        $this->assertStringContainsString('js/video-preview.js', $html);
        $this->assertStringContainsString('"file_url":"'.str_replace('/', '\/', $v->file_url).'"', $this->getJson('/api/v1/videos')->getContent());

        // YouTube links still work and keep their picture
        Livewire::test(CreateVideo::class)->fillForm(['title' => 'YT film', 'source_type' => 'youtube', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'is_published' => true])
            ->assertFormFieldVisible('thumbnail_path')->call('create')->assertHasNoFormErrors();
        $this->assertStringContainsString('img.youtube.com/vi/dQw4w9WgXcQ', $this->get('/videos')->getContent());
    }

    public function test_home_services_list_replaces_the_gallery_name_band_and_links_to_learn_more(): void
    {
        $lm = Page::where('slug', 'learn-more')->firstOrFail();
        foreach (['Weddings', 'Brand Concept Shoots', 'Engagement Shoots'] as $i => $h) {
            $lm->sections()->create(['type' => 'band', 'heading' => $h, 'body' => '<p>x</p>', 'image_path' => 'pages/x.jpg', 'sort_order' => $i, 'is_visible' => true]);
        }
        \App\Models\GalleryCategory::create(['name' => 'Nature', 'is_published' => true])->images()->create(['path' => 'gallery/n.jpg', 'is_published' => true]);
        \App\Models\GalleryCategory::create(['name' => 'Wedding Photography', 'is_published' => true])->images()->create(['path' => 'gallery/w.jpg', 'is_published' => true]);
        ContentCache::bump();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<h2 class="svc-list__heading" data-reveal="up">Services</h2>', $html);
        $this->assertStringContainsString('href="/learn-more#weddings">Weddings</a>', $html);
        $this->assertStringContainsString('href="/learn-more#brand-concept-shoots">Brand Concept Shoots</a>', $html);
        $this->assertStringNotContainsString('svc-list__more', $html, 'the View More link under the services list was removed');
        $this->assertStringNotContainsString('class="marquee"', $html, 'the gallery-name band is gone');
        $this->assertLessThan(strpos($html, 'id="about"'), strpos($html, 'svc-list'), 'right under the hero');

        $this->assertStringContainsString('id="brand-concept-shoots"', $this->get('/learn-more')->getContent());

        // switching the block off brings the old band back (nothing removed for good)
        HomeSection::where('key', 'service_list')->update(['is_visible' => false]);
        ContentCache::bump();
        $html = $this->get('/')->getContent();
        $this->assertStringNotContainsString('svc-list', $html);
        $this->assertStringContainsString('class="marquee"', $html);
    }
}
