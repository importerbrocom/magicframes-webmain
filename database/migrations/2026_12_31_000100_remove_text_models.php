<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** Client request (Dec 2026): the "Text Models" page is removed completely (the Testimonials page takes over that layout). Safe on sites that never had it. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('text_models')) {
            foreach (DB::table('text_models')->whereNotNull('image_path')->pluck('image_path') as $path) {
                Storage::disk('public')->delete($path);
            }
            Schema::drop('text_models');
        }
        $page = DB::table('pages')->where('slug', 'text-models')->first();
        if ($page) {
            DB::table('navigation_menus')->where('page_id', $page->id)->delete();
            DB::table('pages')->where('id', $page->id)->delete();
        }
        \App\Services\ContentCache::bump();
    }

    public function down(): void {}
};
