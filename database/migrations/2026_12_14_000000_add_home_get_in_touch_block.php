<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Client request: the About page's "Get in Touch" band also on the home page, at the very bottom (above the footer).
 * Copies the wording of the About page's call-to-action block when there is one. Does nothing if the block exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Fresh install (no blocks yet): the seeder creates it in its place at the end. Already there: nothing to do.
        if (! DB::table('home_sections')->where('key', 'contact')->exists() || DB::table('home_sections')->where('key', 'cta')->exists()) {
            return;
        }
        $aboutId = DB::table('pages')->where('slug', 'about')->value('id');
        $src = $aboutId ? DB::table('page_sections')->where('page_id', $aboutId)->where('type', 'cta')->orderBy('sort_order')->first() : null;
        $body = $src && filled($src->body) ? trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], "\n", $src->body)), ENT_QUOTES | ENT_HTML5)) : null;

        DB::table('home_sections')->insert([
            'key' => 'cta', 'admin_label' => 'Get in Touch band (bottom)',
            'label' => $src->label ?? 'Ready when you are',
            'title' => $src->heading ?? 'Let’s plan your day',
            'body' => $body ?: 'Tell us about your celebration.',
            'button_label' => $src->button_label ?? 'Get in Touch',
            'button_url' => $src->button_url ?? '/contact',
            'sort_order' => (int) DB::table('home_sections')->max('sort_order') + 1,
            'is_visible' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        \App\Services\ContentCache::bump();
    }

    public function down(): void
    {
        DB::table('home_sections')->where('key', 'cta')->delete();
    }
};
