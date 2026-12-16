<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Blog posts can carry several pictures, each with its own description (shown beside the picture, sides alternating). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->json('images')->nullable()->after('videos');
        });

        // a film's old "caption" becomes its "description" (nothing is lost)
        foreach (DB::table('blog_posts')->whereNotNull('videos')->get(['id', 'videos']) as $post) {
            $videos = json_decode((string) $post->videos, true);
            if (! is_array($videos)) {
                continue;
            }
            $videos = array_map(function ($v) {
                if (is_array($v) && ! isset($v['description']) && ! empty($v['caption'])) {
                    $v['description'] = $v['caption'];
                }

                return $v;
            }, $videos);
            DB::table('blog_posts')->where('id', $post->id)->update(['videos' => json_encode($videos)]);
        }
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropColumn('images');
        });
    }
};
