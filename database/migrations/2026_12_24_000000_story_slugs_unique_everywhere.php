<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Portfolio = Stories (Dec 2026): each story is at /portfolio/{slug}, so a slug must be unique across all stories. */
return new class extends Migration
{
    public function up(): void
    {
        $seen = [];
        foreach (DB::table('gallery_events')->orderBy('id')->get(['id', 'slug']) as $e) {
            $slug = $e->slug;
            $i = 2;
            while (isset($seen[$slug])) {
                $slug = $e->slug.'-'.$i++;
            }
            $seen[$slug] = true;
            if ($slug !== $e->slug) {
                DB::table('gallery_events')->where('id', $e->id)->update(['slug' => $slug]);
            }
        }
        \App\Services\ContentCache::bump();
    }

    public function down(): void
    {
    }
};
