<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Client request (Dec 2026): a separate "Featured Videos" list in the admin (its own tab, its own order)
 * and its own home page block, apart from the films' "Featured" toggle (home "Featured Films").
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('videos', 'in_featured_videos')) {
            Schema::table('videos', function (Blueprint $table) {
                $table->boolean('in_featured_videos')->default(false)->index();
                $table->unsignedInteger('featured_videos_sort')->default(0);
            });
        }

        // fresh installs get the block from the seeder (HomeSection::DEFAULTS), in its place
        if (! DB::table('home_sections')->exists() || DB::table('home_sections')->where('key', 'featured_videos')->exists()) {
            return;
        }
        $after = DB::table('home_sections')->where('key', 'videos')->value('sort_order');
        $order = $after !== null ? $after + 1 : ((int) DB::table('home_sections')->max('sort_order') + 1);
        DB::table('home_sections')->where('sort_order', '>=', $order)->increment('sort_order');
        DB::table('home_sections')->insert([
            'key' => 'featured_videos', 'admin_label' => 'Featured Videos', 'label' => 'Handpicked', 'title' => 'Featured Videos',
            'button_label' => 'Watch All Films', 'button_url' => '/videos', 'items_limit' => 12,
            'sort_order' => $order, 'is_visible' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        \App\Services\ContentCache::bump();
    }

    public function down(): void
    {
        DB::table('home_sections')->where('key', 'featured_videos')->delete();
        Schema::table('videos', function (Blueprint $table) {
            $table->dropIndex(['in_featured_videos']);
            $table->dropColumn(['in_featured_videos', 'featured_videos_sort']);
        });
    }
};
