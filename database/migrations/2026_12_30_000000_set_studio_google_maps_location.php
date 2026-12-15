<?php

use App\Models\Setting;
use App\Support\MapLink;
use Illuminate\Database\Migrations\Migration;

/**
 * Client request (Dec 2026): the studio's own Google Maps place (Magic Frames, Kochi) for the About page map,
 * the "Open in Google Maps" link and the Contact page address link. Same as pasting the link in
 * Site settings > Google Maps location; it can still be changed there.
 */
return new class extends Migration
{
    private const LINK = 'https://www.google.com/maps/place/Magic+Frames/@9.9909578,76.3147151,17z/data=!4m6!3m5!1s0x3b07e695c8e9a7f5:0xf97c2aaf84257985!8m2!3d9.9909578!4d76.31729!16s%2Fg%2F11c31tyk_f';

    public function up(): void
    {
        // only on the studio's own site (its contact details are filled in); a fresh install invents nothing
        if (! Setting::query()->whereIn('key', ['contact.phone', 'contact.email', 'contact.address'])->whereNotNull('value')->where('value', '!=', '')->exists()) {
            return;
        }
        $map = MapLink::parse(self::LINK);
        $changed = Setting::get('google.maps_url') !== self::LINK;
        Setting::setMany(['contact.map_embed_url' => $map['embed'], 'google.maps_url' => self::LINK]);
        if ($changed) {
            Setting::setMany(['google.place_id' => null]);   // Google reviews: look the business up again from this place
        }
        \App\Services\ContentCache::bump();
    }

    public function down(): void
    {
        // keep the location
    }
};
