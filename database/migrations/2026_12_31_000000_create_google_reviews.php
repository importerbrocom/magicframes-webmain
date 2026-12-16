<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Client request (Dec 2026): the home page "Testimonials" block becomes "Google Reviews" with its own admin list
 * (Website > Google Reviews), separate from the Testimonials page / Website > Testimonials.
 * Every existing testimonial is COPIED into the new list (photos are copied too, so deleting in one list never
 * touches the other's files); the Testimonials page keeps all of its content untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_reviews', function (Blueprint $table) {
            $table->id();
            $table->string('source', 16)->default('manual');            // manual | google (fetched from Google)
            $table->string('external_id')->nullable()->unique();        // Google review resource name
            $table->string('client_name');
            $table->string('client_role')->nullable();                   // review source / platform, e.g. "Google review"
            $table->string('photo_path')->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('body');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->string('author_url', 500)->nullable();
            $table->string('author_photo_url', 500)->nullable();
            $table->string('review_url', 500)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        $disk = Storage::disk('public');
        foreach (DB::table('testimonials')->orderBy('id')->get() as $t) {
            $photo = null;
            if ($t->photo_path && $disk->exists($t->photo_path)) {
                $photo = 'google-reviews/'.uniqid('', true).'-'.basename($t->photo_path);
                $disk->copy($t->photo_path, $photo);
            }
            DB::table('google_reviews')->insert([
                'source' => $t->source ?? 'manual', 'external_id' => $t->external_id ?? null,
                'client_name' => $t->client_name, 'client_role' => $t->client_role, 'photo_path' => $photo,
                'rating' => $t->rating, 'body' => $t->body, 'sort_order' => $t->sort_order, 'is_published' => $t->is_published,
                'author_url' => $t->author_url ?? null, 'author_photo_url' => $t->author_photo_url ?? null, 'review_url' => $t->review_url ?? null,
                'reviewed_at' => $t->reviewed_at ?? null, 'last_seen_at' => $t->last_seen_at ?? null,
                'created_at' => $t->created_at, 'updated_at' => $t->updated_at,
            ]);
        }

        // the home page block (key "testimonials") is now the Google Reviews block
        DB::table('home_sections')->where('key', 'testimonials')->update([
            'admin_label' => 'Google Reviews', 'title' => 'Google Reviews', 'updated_at' => now(),
        ]);
        \App\Services\ContentCache::bump();
    }

    public function down(): void
    {
        Schema::dropIfExists('google_reviews');
    }
};
