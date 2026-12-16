<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Client request (Dec 2026): the home page block becomes "Google Reviews" with its own list.
 * Every existing testimonial moves to the new google_reviews table. Photo files are COPIED first,
 * so nothing is lost and deleting a review in one list never removes a file the other list uses.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('google_reviews')) {
            Schema::create('google_reviews', function (Blueprint $table) {
                $table->id();
                $table->string('source', 20)->default('manual');
                $table->string('external_id')->nullable()->index();
                $table->string('client_name', 120);
                $table->string('client_role', 120)->nullable();
                $table->string('platform', 60)->default('Google');
                $table->string('photo_path')->nullable();
                $table->unsignedTinyInteger('rating')->default(5);
                $table->text('body');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_published')->default(true);
                $table->string('author_url', 1000)->nullable();
                $table->string('author_photo_url', 1000)->nullable();
                $table->string('review_url', 1000)->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('testimonials')) {
            return;
        }

        $ids = [];
        foreach (DB::table('testimonials')->orderBy('id')->get() as $row) {
            $ids[] = $row->id;
            $photo = null;
            $source = $row->photo_path ?: ($row->feature_photo_path ?? null);
            if ($source && Storage::disk('public')->exists($source)) {
                $photo = 'google-reviews/'.basename($source);
                if (! Storage::disk('public')->exists($photo)) {
                    Storage::disk('public')->copy($source, $photo);
                }
            }
            DB::table('google_reviews')->insert([
                'source' => $row->source ?? 'manual', 'external_id' => $row->external_id ?? null,
                'client_name' => $row->client_name, 'client_role' => $row->client_role ?? null, 'platform' => 'Google',
                'photo_path' => $photo, 'rating' => $row->rating ?? 5, 'body' => $row->body,
                'sort_order' => $row->sort_order ?? 0, 'is_published' => (bool) ($row->is_published ?? true),
                'author_url' => $row->author_url ?? null, 'author_photo_url' => $row->author_photo_url ?? null,
                'review_url' => $row->review_url ?? null, 'reviewed_at' => $row->reviewed_at ?? null,
                'last_seen_at' => $row->last_seen_at ?? null, 'created_at' => $row->created_at ?? now(), 'updated_at' => now(),
            ]);
        }
        // the rows now live in google_reviews; the photo files were copied, so only the rows are removed here
        if ($ids) {
            DB::table('testimonials')->whereIn('id', $ids)->delete();
        }
        \App\Services\ContentCache::bump();
    }

    public function down(): void {}
};
