<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Client request: blog content in any order. A post's pictures, films and text become one ordered list ("blocks").
 * Existing pictures come first and films after them, in the order they had; the old columns are kept untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('blog_posts')) {
            return;
        }
        if (! Schema::hasColumn('blog_posts', 'blocks')) {
            Schema::table('blog_posts', function (Blueprint $table) {
                $table->json('blocks')->nullable();
            });
        }
        foreach (DB::table('blog_posts')->whereNull('blocks')->get(['id', 'images', 'videos']) as $row) {
            $blocks = [];
            foreach (json_decode((string) $row->images, true) ?: [] as $img) {
                if (! empty($img['file'])) {
                    $blocks[] = ['type' => 'image', 'data' => ['file' => $img['file'], 'description' => $img['description'] ?? null]];
                }
            }
            foreach (json_decode((string) $row->videos, true) ?: [] as $v) {
                $blocks[] = ['type' => 'video', 'data' => [
                    'title' => $v['title'] ?? null, 'source' => $v['source'] ?? 'upload',
                    'file' => $v['file'] ?? null, 'poster' => $v['poster'] ?? null, 'url' => $v['url'] ?? null,
                    'description' => $v['description'] ?? ($v['caption'] ?? null),
                ]];
            }
            DB::table('blog_posts')->where('id', $row->id)->update(['blocks' => json_encode($blocks)]);
        }
        \App\Services\ContentCache::bump();
    }

    public function down(): void {}
};
