<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Client request (Dec 2026): the admin "Featured Videos" tab is renamed "Featured Films" and lists every film whose
 * Featured switch is on. The two lists become one: films in either are featured, in the tab's order first, then the
 * other featured films in their old home order. The home "Featured Videos" block would now repeat "Featured Films",
 * so it is switched off (it can be switched on again under Home sections) and renamed.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tab = DB::table('videos')->where('in_featured_videos', true)->orderBy('featured_videos_sort')->orderBy('id')->pluck('id')->all();
        $rest = DB::table('videos')->where('is_featured', true)->whereNotIn('id', $tab ?: [0])->orderBy('sort_order')->orderByDesc('id')->pluck('id')->all();
        DB::table('videos')->update(['featured_videos_sort' => 0]);
        foreach (array_merge($tab, $rest) as $i => $id) {
            DB::table('videos')->where('id', $id)->update(['is_featured' => true, 'in_featured_videos' => true, 'featured_videos_sort' => $i + 1]);
        }
        DB::table('videos')->where('is_featured', false)->update(['in_featured_videos' => false]);

        DB::table('home_sections')->where('key', 'featured_videos')->update([
            'is_visible' => false, 'admin_label' => 'Featured Films (mosaic layout)', 'title' => 'Featured Films', 'updated_at' => now(),
        ]);
        \App\Services\ContentCache::bump();
    }

    public function down(): void
    {
        // the films stay featured; nothing to undo safely
    }
};
