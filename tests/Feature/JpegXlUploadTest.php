<?php

namespace Tests\Feature;

use App\Filament\Resources\BlogPosts\Pages\CreateBlogPost;
use App\Filament\Resources\GalleryImages\Pages\CreateGalleryImage;
use App\Models\BlogPost;
use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use App\Models\User;
use App\Support\JpegXl;
use Database\Seeders\RolesAndAdminSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class JpegXlUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(RolesAndAdminSeeder::class);
        Filament::setCurrentPanel('admin');
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('super-admin');
        $this->actingAs($u);
    }

    private function jxl(string $name = 'photo.jxl')
    {
        return UploadedFile::fake()->createWithContent($name, file_get_contents(base_path('tests/fixtures/sample.jxl')));
    }

    public function test_jpeg_xl_is_accepted_everywhere(): void
    {
        $this->assertContains('image/jxl', config('media.image_mimes'));
        $this->assertStringContainsString('JPEG XL', \App\Support\Media::imageHint());
    }

    public function test_gallery_jxl_upload_becomes_a_jpeg_with_web_versions(): void
    {
        $cat = GalleryCategory::create(['name' => 'Engagement', 'is_published' => true]);
        Livewire::test(CreateGalleryImage::class)
            ->fillForm(['gallery_category_id' => $cat->id, 'uploads' => [$this->jxl('a.jxl'), $this->jxl('b.jxl')]])
            ->call('create')->assertHasNoFormErrors();

        $imgs = GalleryImage::orderBy('sort_order')->get();
        $this->assertCount(2, $imgs);
        if (! JpegXl::canConvert()) {
            $this->assertStringEndsWith('.jxl', $imgs[0]->path, 'kept as uploaded when the server cannot convert');

            return;
        }
        foreach ($imgs as $img) {
            $this->assertStringEndsWith('.jpg', $img->path);
            Storage::disk('public')->assertExists($img->path);
            $this->assertSame([640, 400], [$img->width, $img->height]);
            $this->assertNotEmpty($img->variants, 'web-size versions made');
            $this->assertSame('image/jpeg', (new \finfo(FILEINFO_MIME_TYPE))->buffer(Storage::disk('public')->get($img->path)));
        }
        $this->assertEmpty(array_filter(Storage::disk('public')->allFiles('gallery'), fn ($f) => str_ends_with($f, '.jxl')), 'no .jxl left behind');
    }

    public function test_blog_cover_can_be_jpeg_xl(): void
    {
        Livewire::test(CreateBlogPost::class)
            ->fillForm(['title' => 'XL', 'content' => '<p>x</p>', 'cover_path' => [$this->jxl()]])
            ->call('create')->assertHasNoFormErrors();
        $cover = BlogPost::firstOrFail()->cover_path;
        Storage::disk('public')->assertExists($cover);
        $this->assertStringEndsWith(JpegXl::canConvert() ? '.jpg' : '.jxl', $cover);
    }
}
