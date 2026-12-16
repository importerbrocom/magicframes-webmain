<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The Services page (/services) is a system page. If its row is missing, add it back so the page does not show 404. */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('pages')->where('slug', 'services')->exists()) {
            return;
        }
        DB::table('pages')->insert([
            'title' => 'Services', 'slug' => 'services', 'template' => 'services', 'is_system' => true, 'is_published' => true,
            'banner_label' => 'What We Offer', 'banner_title' => 'Our Services', 'created_at' => now(), 'updated_at' => now(),
        ]);
        \App\Services\ContentCache::bump();
    }

    public function down(): void {}
};
