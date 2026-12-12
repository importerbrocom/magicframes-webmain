<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Gallery category slugs with capital letters (e.g. "Engagement-photography") made the photo links 404. Lower-case them. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('gallery_categories')->get(['id', 'slug', 'name']) as $c) {
            $new = Str::slug($c->slug ?: $c->name);
            if ($new !== $c->slug && ! DB::table('gallery_categories')->where('slug', $new)->where('id', '!=', $c->id)->exists()) {
                DB::table('gallery_categories')->where('id', $c->id)->update(['slug' => $new, 'updated_at' => now()]);
            }
        }
        \App\Services\ContentCache::bump();
    }

    public function down(): void {}
};
