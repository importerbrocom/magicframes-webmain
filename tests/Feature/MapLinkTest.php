<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteSettings;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Support\MapLink;
use Database\Seeders\RolesAndAdminSeeder;
use Database\Seeders\SiteContentSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class MapLinkTest extends TestCase
{
    use RefreshDatabase;

    private const PLACE = 'https://www.google.com/maps/place/Magic+Frames/@9.9909578,76.3147151,17z/data=!4m16!1m9!3m8!1s0x3b07e695c8e9a7f5:0xf97c2aaf84257985!2sMagic+Frames!8m2!3d9.9909578!4d76.31729!9m1!1b1!16s%2Fg%2F11c31tyk_f!3m5!1s0x3b07e695c8e9a7f5:0xf97c2aaf84257985!8m2!3d9.9909578!4d76.31729!16s%2Fg%2F11c31tyk_f?entry=ttu&g_ep=EgoyMDI2MTIwOS4wIKXMDSoASAFQAw%3D%3D';

    public function test_any_google_maps_link_becomes_a_map(): void
    {
        $p = MapLink::parse(self::PLACE);
        $this->assertSame('https://maps.google.com/maps?q='.rawurlencode('9.9909578,76.31729 (Magic Frames)').'&z=17&hl=en&output=embed', $p['embed'], 'exact pin, not the map centre');
        $this->assertSame(self::PLACE, $p['link']);

        $code = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!2sMagic%20Frames" width="600" height="450"></iframe>';
        $this->assertSame(['embed' => 'https://www.google.com/maps/embed?pb=!1m18!2sMagic%20Frames', 'link' => null], MapLink::parse($code));

        Http::fake(['maps.app.goo.gl/*' => Http::response('', 302, ['Location' => self::PLACE]), 'www.google.com/*' => Http::response('ok')]);
        $s = MapLink::parse('https://maps.app.goo.gl/AtmVDUwujdQAchSx5');
        $this->assertStringContainsString('9.9909578%2C76.31729', $s['embed']);
        $this->assertSame('https://maps.app.goo.gl/AtmVDUwujdQAchSx5', $s['link']);

        $this->assertNull(MapLink::parse('https://example.com/whatever')['embed']);
    }

    public function test_pasting_the_link_in_site_settings_sets_the_map_and_the_address_link(): void
    {
        $this->seed([RolesAndAdminSeeder::class, SiteContentSeeder::class]);
        Filament::setCurrentPanel('admin');
        $u = User::factory()->create(['is_active' => true]);
        $u->assignRole('super-admin');
        $this->actingAs($u);

        Livewire::test(SiteSettings::class)->fillForm(['contact' => ['address' => 'Kochi', 'map_embed_url' => self::PLACE]])->call('save')->assertHasNoFormErrors();
        $this->assertStringContainsString('output=embed', Setting::get('contact.map_embed_url'));
        $this->assertSame(self::PLACE, Setting::get('google.maps_url'));

        Page::where('slug', 'about')->update(['is_published' => true]);
        $about = $this->get('/about')->getContent();
        $this->assertStringContainsString('maps.google.com/maps?q=', $about);
        $this->assertStringContainsString(e(self::PLACE), $this->get('/contact')->getContent(), 'the studio address opens this place');

        Livewire::test(SiteSettings::class)->fillForm(['contact' => ['map_embed_url' => 'not a map']])->call('save')->assertHasFormErrors(['contact.map_embed_url']);
    }
}
