<?php

namespace Tests\Feature;

use App\Filament\Resources\GoogleReviews\Pages\ManageGoogleReviews;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\TextModels\Pages\ManageTextModels;
use App\Models\BlogPost;
use App\Models\GoogleReview;
use App\Models\HomeSection;
use App\Models\NavigationMenu;
use App\Models\Page;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\TextModel;
use App\Models\User;
use Database\Seeders\RolesAndAdminSeeder;
use Database\Seeders\SiteContentSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ReviewsBlogServicesDec2026Test extends TestCase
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
        $u->assignRole('editor');
        $this->actingAs($u);
    }

    public function test_existing_testimonials_are_copied_into_google_reviews_and_stay_on_the_testimonials_page(): void
    {
        Storage::disk('public')->put('testimonials/anu.jpg', 'photo');
        Testimonial::create(['client_name' => 'Anu & Rahul', 'client_role' => 'Bride', 'rating' => 5, 'body' => 'Magical day.', 'photo_path' => 'testimonials/anu.jpg', 'sort_order' => 2]);
        Testimonial::create(['client_name' => 'Meera', 'client_role' => 'Mother of the bride', 'rating' => 4, 'body' => 'Lovely team.', 'sort_order' => 1, 'is_published' => false]);
        GoogleReview::query()->delete();
        Schema::dropIfExists('google_reviews');
        HomeSection::where('key', 'testimonials')->update(['admin_label' => 'Client testimonials', 'title' => 'Love Notes']);

        (require base_path('database/migrations/2026_12_31_000000_create_google_reviews.php'))->up();

        $this->assertSame(2, GoogleReview::count());
        $copy = GoogleReview::where('client_name', 'Anu & Rahul')->firstOrFail();
        $this->assertSame(['Bride', 'Magical day.', 5, 2], [$copy->client_role, $copy->body, $copy->rating, $copy->sort_order]);
        $this->assertNotSame('testimonials/anu.jpg', $copy->photo_path, 'the photo is copied, not shared');
        Storage::disk('public')->assertExists($copy->photo_path);
        $this->assertFalse(GoogleReview::where('client_name', 'Meera')->first()->is_published);
        $section = HomeSection::where('key', 'testimonials')->first();
        $this->assertSame(['Google Reviews', 'Google Reviews'], [$section->admin_label, $section->title]);

        // deleting the Google review (and its photo) never touches the testimonial
        $copy->delete();
        Storage::disk('public')->assertMissing($copy->photo_path);
        Storage::disk('public')->assertExists('testimonials/anu.jpg');
        $this->assertSame(2, Testimonial::count());
        $this->get('/testimonials')->assertOk()->assertSee('Magical day.');
    }

    public function test_google_reviews_are_managed_separately_from_testimonials(): void
    {
        $this->admin();
        HomeSection::where('key', 'testimonials')->update(['is_visible' => true]);

        $this->get('/admin/google-reviews')->assertOk()->assertSee('Google Reviews');
        Livewire::test(ManageGoogleReviews::class)->callAction('create', data: [
            'client_name' => 'Priya N', 'client_role' => 'Google review', 'rating' => 5, 'body' => 'Beautiful photographs.',
            'photo_path' => UploadedFile::fake()->image('priya.jpg', 300, 300), 'is_published' => true,
        ])->assertHasNoActionErrors();
        $review = GoogleReview::where('client_name', 'Priya N')->firstOrFail();
        Storage::disk('public')->assertExists($review->photo_path);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<h2 class="section-title">Google Reviews</h2>', $html);
        $this->assertStringContainsString('Beautiful photographs.', $html);
        $this->assertStringContainsString('Google review', $html);
        $this->assertSame(0, Testimonial::count(), 'a Google review does not create a testimonial');
        $this->get('/testimonials')->assertOk()->assertDontSee('Beautiful photographs.');

        Livewire::test(ManageGoogleReviews::class)->callAction(TestAction::make('edit')->table($review), data: ['client_name' => 'Priya Nair'])->assertHasNoActionErrors();
        $this->assertSame('Priya Nair', $review->fresh()->client_name);
        Livewire::test(ManageGoogleReviews::class)->callAction(TestAction::make('delete')->table($review->fresh()));
        $this->assertSame(0, GoogleReview::count());
    }

    public function test_text_models_page_has_its_own_admin_list_and_alternating_layout(): void
    {
        $this->admin();
        $page = Page::where('slug', 'text-models')->firstOrFail();
        $this->assertSame('text_models', $page->template);
        $this->get('/text-models')->assertOk()->assertSee('Coming soon.');

        $this->get('/admin/text-models')->assertOk()->assertSee('Text Models');
        Livewire::test(ManageTextModels::class)->callAction('create', data: [
            'title' => 'Our approach', 'body' => "First paragraph.\n\nSecond paragraph.",
            'image_path' => UploadedFile::fake()->image('a.jpg', 800, 1000), 'is_published' => true,
        ])->assertHasNoActionErrors();
        TextModel::create(['title' => 'Second entry', 'body' => 'Text of the second.', 'sort_order' => 5]);
        TextModel::create(['title' => 'Hidden', 'body' => 'Not shown.', 'is_published' => false]);
        $one = TextModel::where('title', 'Our approach')->firstOrFail();
        Storage::disk('public')->assertExists($one->image_path);

        $html = $this->get('/text-models')->assertOk()->getContent();
        $this->assertStringContainsString('<article class="txm" data-reveal="up">', $html);
        $this->assertStringContainsString('txm txm--flip txm--text', $html, 'sides swap; no picture = text only');
        $this->assertStringContainsString('<p>First paragraph.</p>', $html);
        $this->assertStringNotContainsString('Not shown.', $html);
        $this->get('/testimonials')->assertOk()->assertDontSee('Our approach');
    }

    public function test_privacy_policy_link_is_in_the_footer_only(): void
    {
        $privacy = Page::where('slug', 'privacy-policy')->firstOrFail();
        $privacy->update(['is_published' => true, 'content' => '<p>We respect your privacy.</p>']);
        NavigationMenu::create(['location' => 'header_right', 'label' => 'Privacy Policy', 'page_id' => $privacy->id, 'sort_order' => 9]);
        NavigationMenu::create(['location' => 'mobile_only', 'label' => 'Privacy', 'url' => '/privacy-policy', 'sort_order' => 9]);
        NavigationMenu::where('location', 'footer')->where('label', 'Privacy Policy')->delete();

        // even before the clean-up migration the menus never show it
        $home = $this->get('/')->assertOk()->getContent();
        $mobile = substr($home, strpos($home, 'id="mobileMenu"'));
        $mobile = substr($mobile, 0, strpos($mobile, '</div>'));
        $this->assertStringNotContainsString('privacy-policy', $mobile);

        (require base_path('database/migrations/2026_12_31_000200_privacy_policy_footer_only.php'))->up();

        $this->assertSame(0, NavigationMenu::where('location', '!=', 'footer')->where(fn ($q) => $q->where('page_id', $privacy->id)->orWhere('url', 'like', '%privacy-policy%'))->count());
        $html = $this->get('/')->getContent();
        $footer = substr($html, strpos($html, '<footer'));
        $this->assertMatchesRegularExpression('~<a href="/privacy-policy"[^>]*>Privacy Policy</a>~', $footer);
        $mobile = substr($html, strpos($html, 'id="mobileMenu"'));
        $this->assertStringNotContainsString('privacy-policy', substr($mobile, 0, strpos($mobile, '</div>')));
        $this->get('/privacy-policy')->assertOk()->assertSee('We respect your privacy.');
        (require base_path('database/migrations/2026_12_31_000200_privacy_policy_footer_only.php'))->up();   // runs twice safely
        $this->assertSame(1, NavigationMenu::where('location', 'footer')->where('page_id', $privacy->id)->count());
    }

    public function test_pages_list_has_a_view_action_next_to_edit(): void
    {
        $this->admin();
        $about = Page::where('slug', 'about')->firstOrFail();
        $draft = Page::where('slug', 'terms-and-conditions')->firstOrFail();
        $draft->update(['is_published' => false]);

        Livewire::test(ListPages::class)
            ->assertActionVisible(TestAction::make('view')->table($about))
            ->assertActionHasUrl(TestAction::make('view')->table($about), url('/about'))
            ->assertActionVisible(TestAction::make('edit')->table($about))
            ->assertActionHidden(TestAction::make('view')->table($draft));
    }

    public function test_blog_images_and_films_each_have_a_description_and_alternate_sides(): void
    {
        $post = BlogPost::create(['title' => 'A day in Kochi', 'content' => '<p>Intro</p>', 'is_published' => true, 'published_at' => now()->subDay(),
            'images' => [
                ['file' => 'blog/images/a.jpg', 'description' => 'First picture text'],
                ['file' => 'blog/images/b.jpg', 'description' => 'Second picture text'],
            ],
            'videos' => [
                ['source' => 'link', 'url' => 'https://youtu.be/dQw4w9WgXcQ', 'title' => 'Highlights', 'description' => 'Film one text'],
                ['source' => 'link', 'url' => 'https://youtu.be/aaaaaaaaaaa', 'caption' => 'Old caption text'],
            ]]);

        $html = $this->get('/blog/'.$post->slug)->assertOk()->getContent();
        $this->assertSame(4, substr_count($html, '<section class="post-entry'));
        $this->assertMatchesRegularExpression('~<section class="post-entry" data-reveal="up">\s*<div class="post-entry__media">\s*<img src="[^"]*blog/images/a\.jpg~', $html, 'first: picture on the left');
        $this->assertMatchesRegularExpression('~<section class="post-entry post-entry--flip"[^>]*>\s*<div class="post-entry__media">\s*<img src="[^"]*blog/images/b\.jpg~', $html, 'second: text on the left');
        $this->assertStringContainsString('First picture text', $html);
        $this->assertStringContainsString('Second picture text', $html);
        $this->assertStringContainsString('Film one text', $html);
        $this->assertStringContainsString('Old caption text', $html, 'older captions still show as the description');
        $this->assertSame(2, substr_count($html, 'post-entry post-entry--flip'), 'entries 2 and 4 are flipped');
        $this->assertSame(2, substr_count($html, '<iframe src="https://www.youtube-nocookie.com'));
        $this->assertStringContainsString('"images":', json_encode($this->getJson('/api/v1/blog/'.$post->slug)->json('data')));

        // the admin form has both lists
        $this->admin();
        Livewire::test(\App\Filament\Resources\BlogPosts\Pages\EditBlogPost::class, ['record' => $post->getRouteKey()])
            ->assertFormFieldExists('images')->assertFormFieldExists('videos');

        // removing an image from the list deletes its file
        Storage::disk('public')->put('blog/images/b.jpg', 'x');
        $post->update(['images' => [['file' => 'blog/images/a.jpg', 'description' => 'First picture text']]]);
        Storage::disk('public')->assertMissing('blog/images/b.jpg');
    }

    public function test_service_page_says_films_and_lays_out_photos_and_films_by_count(): void
    {
        foreach (['a', 'b', 'c', 'd'] as $f) {
            Storage::disk('public')->put("services/gallery/$f.jpg", 'x');
        }
        $film = fn ($i) => ['title' => "Film $i", 'source' => 'link', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXc'.$i];
        Service::create(['title' => 'Wedding', 'is_published' => true,
            'gallery' => [['image' => 'services/gallery/a.jpg', 'title' => 'One']],
            'videos' => [$film(1), $film(2)]]);
        Service::create(['title' => 'Engagement', 'is_published' => true,
            'gallery' => [['image' => 'services/gallery/a.jpg'], ['image' => 'services/gallery/b.jpg'], ['image' => 'services/gallery/c.jpg'], ['image' => 'services/gallery/d.jpg']],
            'videos' => [$film(1), $film(2), $film(3)]]);

        $html = $this->get('/services/wedding')->assertOk()->getContent();
        $this->assertStringContainsString('Wedding Films</h2>', $html);
        $this->assertStringNotContainsString('Wedding Videos', $html);
        $this->assertStringContainsString('Open Films</a>', $html);
        $this->assertStringNotContainsString('Open Videos', $html);
        $this->assertStringContainsString('Open Gallery</a>', $html);
        $this->assertStringContainsString('data-open-videos', $html, 'the open-the-first-film behaviour is unchanged');
        $this->assertMatchesRegularExpression('~class="svc-grid" id="gallery" data-gallery data-page="1" data-last="1" data-n="1"~', $html, 'one photo');
        $this->assertMatchesRegularExpression('~class="svc-grid svc-grid--films" id="videos" data-videos data-page="1" data-last="1" data-n="2"~', $html, 'two films');

        $html = $this->get('/services/engagement')->assertOk()->getContent();
        $this->assertStringContainsString('Engagement Films</h2>', $html);
        $this->assertStringContainsString('data-gallery data-page="1" data-last="1" data-n="3"', $html, 'four photos: rows of three');
        $this->assertStringContainsString('data-videos data-page="1" data-last="1" data-n="3"', $html, 'three films');
        $this->assertSame(4, substr_count($html, 'class="m-item svc-grid__item"'));

        $this->get('/services')->assertOk()->assertSee('Open Films')->assertDontSee('Open Videos');
    }

    public function test_collaborator_logos_fill_the_width_equally_for_any_count(): void
    {
        foreach (range(1, 4) as $i) {
            \App\Models\Collaborator::create(['name' => "Logo $i", 'logo_path' => "collaborators/l$i.png", 'sort_order' => $i]);
        }
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('style="--pc-d:4;--pc-t:4;--pc-m:3"', $html, 'four logos: four equal columns');
        foreach (range(5, 9) as $i) {
            \App\Models\Collaborator::create(['name' => "Logo $i", 'logo_path' => "collaborators/l$i.png", 'sort_order' => $i]);
        }
        $this->assertStringContainsString('style="--pc-d:6;--pc-t:4;--pc-m:3"', $this->get('/')->getContent(), 'more than six: rows of six, last row centred');
    }
}
