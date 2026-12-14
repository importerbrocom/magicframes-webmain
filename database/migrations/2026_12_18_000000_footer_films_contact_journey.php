<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Footer "Explore": Videos is called Films (/films); The Journey (/learn-more) and Contact added. */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('navigation_menus')->where('location', 'footer')->exists()) {
            return;
        }
        $now = now();
        DB::table('navigation_menus')->where('location', 'footer')->where('url', '/videos')->update(['label' => 'Films', 'url' => '/films', 'updated_at' => $now]);
        $last = (int) DB::table('navigation_menus')->where('location', 'footer')->where('sort_order', '<', 20)->max('sort_order');
        foreach ([['The Journey', '/learn-more'], ['Contact', '/contact']] as [$label, $url]) {
            if (! DB::table('navigation_menus')->where('location', 'footer')->where('url', $url)->exists()) {
                DB::table('navigation_menus')->insert(['location' => 'footer', 'label' => $label, 'url' => $url, 'sort_order' => ++$last, 'is_visible' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        \App\Services\ContentCache::bump();
    }

    public function down(): void {}
};
