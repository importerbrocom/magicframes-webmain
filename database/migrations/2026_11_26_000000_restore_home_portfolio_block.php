<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Client request: bring the home page Portfolio block back completely
 * ("Captured Moments / Our Portfolio" heading, photos and "View All Galleries").
 * Re-creates the block if it was deleted, switches it on and puts the default heading back where it is empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('home_sections')->where('key', 'portfolio')->first();
        if (! $row) {
            // put it back in its original place: right after the statistics block (or at the end)
            $after = DB::table('home_sections')->where('key', 'stats')->value('sort_order');
            $order = $after !== null ? $after + 1 : ((int) DB::table('home_sections')->max('sort_order') + 1);
            DB::table('home_sections')->where('sort_order', '>=', $order)->increment('sort_order');
            DB::table('home_sections')->insert([
                'key' => 'portfolio', 'admin_label' => 'Featured photography', 'label' => 'Captured Moments', 'title' => 'Our Portfolio',
                'items_limit' => 6, 'sort_order' => $order, 'is_visible' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } else {
            DB::table('home_sections')->where('key', 'portfolio')->update(array_filter([
                'is_visible' => true,
                'label' => blank($row->label) ? 'Captured Moments' : null,
                'title' => blank($row->title) ? 'Our Portfolio' : null,
            ], fn ($v) => $v !== null) + ['updated_at' => now()]);
        }
        \App\Services\ContentCache::bump();
    }

    public function down(): void
    {
        // nothing to undo: the block simply stays as it is
    }
};
