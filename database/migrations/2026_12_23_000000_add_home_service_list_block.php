<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Client request (Dec 2026): the scrolling band of gallery names under the hero is replaced by a "Services" list
 * (big service names, each opening its part of the Learn More page, then "View More").
 * The band itself stays in the code: switching this block off brings the band back.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('home_sections')->where('key', 'service_list')->exists()) {
            return;
        }
        $after = DB::table('home_sections')->where('key', 'hero')->value('sort_order');
        $order = $after !== null ? $after + 1 : 1;
        DB::table('home_sections')->where('sort_order', '>=', $order)->increment('sort_order');
        DB::table('home_sections')->insert([
            'key' => 'service_list', 'admin_label' => 'Services list (under the hero)', 'label' => null, 'title' => 'Services',
            'button_label' => 'View More', 'button_url' => '/learn-more', 'items_limit' => 12,
            'sort_order' => $order, 'is_visible' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        \App\Services\ContentCache::bump();
    }

    public function down(): void
    {
        DB::table('home_sections')->where('key', 'service_list')->delete();
    }
};
