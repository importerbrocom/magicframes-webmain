<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Footer "Explore": Blog moves under "The Journey", with Testimonials and Learn More (sub-links). */
return new class extends Migration
{
    public function up(): void
    {
        $journey = DB::table('navigation_menus')->where('location', 'footer')->where('label', 'The Journey')->whereNull('parent_id')->first();
        if (! $journey) {
            return;
        }
        $now = now();
        DB::table('navigation_menus')->where('id', $journey->id)->update(['url' => '#', 'page_id' => null, 'updated_at' => $now]);
        foreach ([['Blog', '/blog'], ['Testimonials', '/testimonials'], ['Learn More', '/learn-more']] as $i => [$label, $url]) {
            $row = DB::table('navigation_menus')->where('location', 'footer')->where('url', $url)->where('id', '!=', $journey->id)->first();
            $vals = ['parent_id' => $journey->id, 'sort_order' => $i, 'is_visible' => true, 'updated_at' => $now];
            $row ? DB::table('navigation_menus')->where('id', $row->id)->update($vals)
                 : DB::table('navigation_menus')->insert($vals + ['location' => 'footer', 'label' => $label, 'url' => $url, 'created_at' => $now]);
        }
        \App\Services\ContentCache::bump();
    }

    public function down(): void {}
};
