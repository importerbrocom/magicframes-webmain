<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Models\HomeSection;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\GoogleReviews;
use Database\Seeders\RolesAndAdminSeeder;
use Database\Seeders\SiteContentSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class GoogleReviewsTest extends TestCase
{
    use RefreshDatabase;

    private const MAPS = 'https://www.google.com/maps/place/Magic+Frames/@9.9909578,76.3147151,17z/data=!4m8!3m7!1s0x3b07e695c8e9a7f5:0xf97c2aaf84257985!8m2!3d9.9909578!4d76.31729!9m1!1b1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndAdminSeeder::class, SiteContentSeeder::class]);
        Filament::setCurrentPanel('admin');
        HomeSection::where('key', 'testimonials')->update(['is_visible' => true, 'items_limit' => 12]);
        Setting::setMany(['google.maps_url' => self::MAPS]);
    }

    private function review(string $id, string $name, int $stars, string $text): array
    {
        return [
            'name' => "places/PLACE1/reviews/$id", 'rating' => $stars, 'text' => ['text' => $text],
            'publishTime' => '2026-10-01T10:00:00Z', 'googleMapsUri' => "https://www.google.com/maps/reviews/$id",
            'authorAttribution' => ['displayName' => $name, 'uri' => "https://www.google.com/maps/contrib/$id", 'photoUri' => "https://lh3.googleusercontent.com/$id"],
        ];
    }

    private function fakeGoogle(array $reviews): void
    {
        Http::fake([
            'places.googleapis.com/v1/places:searchText' => Http::response(['places' => [['id' => 'PLACE1', 'displayName' => ['text' => 'Magic Frames']]]]),
            'places.googleapis.com/v1/places/PLACE1*' => Http::response([
                'id' => 'PLACE1', 'rating' => 4.9, 'userRatingCount' => 87, 'googleMapsUri' => 'https://maps.google.com/?cid=1', 'reviews' => $reviews,
            ]),
        ]);
    }

    public function test_sync_imports_reviews_and_the_slider_shows_only_google_reviews(): void
    {
        Testimonial::create(['client_name' => 'Hand Written', 'body' => 'Manual testimonial', 'rating' => 5]);
        $this->fakeGoogle([
            $this->review('r1', 'Anu Thomas', 5, 'Beautiful wedding photos!'),
            $this->review('r2', 'Rahul Nair', 4, 'Great team.'),
            $this->review('r3', 'Low Star', 2, 'Not happy.'),
            ['name' => 'places/PLACE1/reviews/r4', 'rating' => 5],   // stars only, no text: skipped
        ]);
        $g = app(GoogleReviews::class);
        $g->saveApiKey('AIzaTEST');
        $this->assertNotSame('AIzaTEST', Setting::get('google.places_key_enc'));

        $r = $g->sync();
        $this->assertTrue($r['ok'], $r['message']);
        $this->assertSame(3, $r['added']);
        $this->assertSame('PLACE1', Setting::get('google.place_id'));
        $this->assertFalse(Testimonial::where('client_name', 'Low Star')->first()->is_published);

        Http::assertSent(fn ($req) => str_contains($req->url(), 'searchText')
            && $req['textQuery'] === 'Magic Frames' && abs($req['locationBias']['circle']['center']['latitude'] - 9.9909578) < 0.0001);

        $html = $this->get('/')->assertOk()->getContent();
        foreach (['Anu Thomas', 'Beautiful wedding photos!', 'Rahul Nair', 'Google review', '4.9', '87 Google reviews', 'Read all reviews on Google', 'https://www.google.com/maps/contrib/r1'] as $t) {
            $this->assertStringContainsString($t, $html, $t);
        }
        $this->assertStringNotContainsString('Not happy.', $html);
        $this->assertStringNotContainsString('Manual testimonial', $html);

        // optionally keep showing hand-written testimonials too
        Setting::setMany(['google.show_manual' => '1']);
        $this->get('/')->assertSee('Manual testimonial');
    }

    public function test_resync_keeps_admin_order_and_choices_and_removes_stale_reviews(): void
    {
        $this->fakeGoogle([$this->review('r1', 'Anu', 5, 'One'), $this->review('r2', 'Rahul', 5, 'Two')]);
        $g = app(GoogleReviews::class);
        $g->saveApiKey('AIzaTEST');
        $g->sync();

        $r2 = Testimonial::where('external_id', 'places/PLACE1/reviews/r2')->first();
        $r2->update(['sort_order' => 0, 'is_published' => false]);
        $old = Testimonial::create(['source' => 'google', 'external_id' => 'places/PLACE1/reviews/old', 'client_name' => 'Old', 'body' => 'x', 'rating' => 5, 'last_seen_at' => now()->subDays(31)]);

        $this->assertTrue($g->sync()['ok']);
        $r2->refresh();
        $this->assertSame(0, $r2->sort_order);
        $this->assertFalse($r2->is_published);
        $this->assertNull(Testimonial::find($old->id));
        $this->assertSame(2, Testimonial::where('source', 'google')->count());
    }

    public function test_helpful_message_when_places_api_is_not_enabled(): void
    {
        Http::fake(['places.googleapis.com/*' => Http::response(['error' => ['message' => 'Places API (New) has not been used in project 123 before or it is disabled.']], 403)]);
        $g = app(GoogleReviews::class);
        $g->saveApiKey('AIzaTEST');
        $r = $g->sync();
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('Enable', $r['message']);
        $this->assertSame($r['message'], $g->lastError());
    }

    public function test_admin_connects_orders_and_disconnects(): void
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('super-admin');
        $this->actingAs($u);
        $this->fakeGoogle([$this->review('r1', 'Anu', 5, 'One'), $this->review('r2', 'Rahul', 5, 'Two'), $this->review('r3', 'Meera', 5, 'Three')]);

        Livewire::test(SiteSettings::class)->fillForm(['google_api_key' => 'AIzaTEST'])->call('save')
            ->assertHasNoFormErrors()->assertNotified('Google reviews connected');
        $this->assertSame(3, Testimonial::where('source', 'google')->count());

        // move "Meera" (third) up to first with the ▲ button
        $meera = Testimonial::where('client_name', 'Meera')->first();
        Livewire::test(ManageTestimonials::class)->callTableAction('up', $meera)->callTableAction('up', $meera->fresh());
        $this->assertSame(['Meera', 'Anu', 'Rahul'], Testimonial::orderBy('sort_order')->pluck('client_name')->all());
        $html = $this->get('/')->getContent();
        $this->assertLessThan(strpos($html, 'Anu'), strpos($html, 'Meera'));

        Livewire::test(ManageTestimonials::class)->assertActionVisible('syncGoogle')->callAction('syncGoogle')->assertNotified();
        $this->get('/admin/testimonials')->assertOk()->assertSee('Google');

        Livewire::test(SiteSettings::class)->fillForm(['google_disconnect' => true])->call('save')->assertNotified('Google reviews disconnected');
        $this->assertSame(0, Testimonial::where('source', 'google')->count());
        $this->assertFalse(app(GoogleReviews::class)->connected());
    }

    public function test_reviews_sync_command_does_nothing_without_a_key(): void
    {
        Http::fake();
        $this->artisan('reviews:sync')->assertSuccessful();
        Http::assertNothingSent();
    }
}
