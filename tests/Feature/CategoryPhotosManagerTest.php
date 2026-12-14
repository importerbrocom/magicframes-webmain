<?php

namespace Tests\Feature;

use App\Filament\Resources\GalleryCategories\Pages\EditGalleryCategory;
use App\Filament\Resources\GalleryCategories\RelationManagers\ImagesRelationManager;
use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use App\Models\User;
use Database\Seeders\RolesAndAdminSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryPhotosManagerTest extends TestCase
{
    use RefreshDatabase;

    private GalleryCategory $cat;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(RolesAndAdminSeeder::class);
        Filament::setCurrentPanel('admin');
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('super-admin');
        $this->actingAs($u);
        $this->cat = GalleryCategory::create(['name' => 'Engagement-Photography', 'is_published' => true]);
        for ($i = 1; $i <= 36; $i++) {
            Storage::disk('public')->put("gallery/p$i.jpg", 'x');
            GalleryImage::create(['gallery_category_id' => $this->cat->id, 'title' => "Photo $i", 'path' => "gallery/p$i.jpg", 'sort_order' => $i, 'is_published' => true]);
        }
        GalleryImage::create(['gallery_category_id' => GalleryCategory::create(['name' => 'Other'])->id, 'title' => 'Not here', 'path' => 'gallery/o.jpg']);
    }

    private function manager()
    {
        return Livewire::test(ImagesRelationManager::class, ['ownerRecord' => $this->cat, 'pageClass' => EditGalleryCategory::class]);
    }

    public function test_edit_page_shows_all_36_photos_with_the_count(): void
    {
        $html = $this->get(\App\Filament\Resources\GalleryCategories\GalleryCategoryResource::getUrl('edit', ['record' => $this->cat]))->assertOk()->getContent();
        $this->assertStringContainsString('All 36 photos of this gallery', $html, 'pointer under the cover image');
        $this->assertStringContainsString('Photos (36)', $html, 'header button');
        $this->assertStringContainsString('id="gallery-photos"', $html, 'the grid is rendered with the page, not lazily');
        $this->assertSame(36, substr_count($html, 'storage/gallery/p'), 'all 36 previews on the edit page itself');
        $m = $this->manager()->assertSuccessful()
            ->assertCanSeeTableRecords($this->cat->images()->get())
            ->assertCanNotSeeTableRecords(GalleryImage::where('title', 'Not here')->get())
            ->assertSee('Photos in this gallery (36)');
        $this->assertSame(36, $m->instance()->getTableRecords()->count(), 'all on one page, none hidden');
        $m->assertSee('Position 1')->assertSee('Position 2')->assertSee('Position 36');
    }

    public function test_delete_one_reorder_and_bulk_delete(): void
    {
        $five = GalleryImage::where('title', 'Photo 5')->first();
        $this->manager()->callAction(TestAction::make('delete')->table($five));
        $this->assertModelMissing($five);
        Storage::disk('public')->assertMissing('gallery/p5.jpg');
        $this->assertSame(35, $this->cat->images()->count(), 'only that photo is gone');
        Storage::disk('public')->assertExists('gallery/p6.jpg');

        $ids = $this->cat->images()->pluck('id')->reverse()->values()->all();
        $this->manager()->call('reorderTable', $ids);
        $this->assertSame($ids, $this->cat->images()->pluck('id')->all(), 'new order saved');

        $pick = $this->cat->images()->take(3)->pluck('id')->all();
        $this->manager()->selectTableRecords($pick)->callAction(TestAction::make('delete')->table()->bulk());
        $this->assertSame(32, $this->cat->images()->count());
    }

    public function test_edit_one_photo_only(): void
    {
        $two = GalleryImage::where('title', 'Photo 2')->first();
        $this->manager()->callAction(TestAction::make('edit')->table($two), ['title' => 'Ring close-up']);
        $this->assertSame('Ring close-up', $two->fresh()->title);
        $this->assertSame('Photo 3', GalleryImage::where('sort_order', 3)->value('title'));
    }
}
