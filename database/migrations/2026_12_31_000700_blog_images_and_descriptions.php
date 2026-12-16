<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Client request: many pictures per blog post, each with its own description; films keep their description too. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('blog_posts', 'images')) {
            Schema::table('blog_posts', function (Blueprint $table) {
                $table->json('images')->nullable();
            });
        }

        // a film's old "caption" becomes its "description" (the caption is kept as a fallback)
        foreach (DB::table('blog_posts')->whereNotNull('videos')->get(['id', 'videos']) as $row) {
            $videos = json_decode((string) $row->videos, true) ?: [];
            $changed = false;
            foreach ($videos as $i => $v) {
                if (! isset($v['description']) && isset($v['caption'])) {
                    $videos[$i]['description'] = $v['caption'];
                    $changed = true;
                }
            }
            if ($changed) {
                DB::table('blog_posts')->where('id', $row->id)->update(['videos' => json_encode($videos)]);
            }
        }
        \App\Services\ContentCache::bump();
    }

    public function down(): void {}
};
