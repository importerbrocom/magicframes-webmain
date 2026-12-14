<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Portfolio: Function (gallery category, e.g. Wedding) -> Event (one wedding, one engagement...)
 * -> that event's own photos. Photos keep their category, so all existing galleries keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gallery_category_id')->constrained('gallery_categories')->cascadeOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220);
            $table->string('location', 160)->nullable();
            $table->date('event_date')->nullable();
            $table->text('intro')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('meta_title', 160)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->unique(['gallery_category_id', 'slug']);
            $table->index(['gallery_category_id', 'is_published', 'sort_order']);
        });
        Schema::table('gallery_images', function (Blueprint $table) {
            $table->foreignId('gallery_event_id')->nullable()->after('gallery_category_id')->constrained('gallery_events')->nullOnDelete();
        });

        \App\Services\ContentCache::bump();
    }

    public function down(): void
    {
        Schema::table('gallery_images', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gallery_event_id');
        });
        Schema::dropIfExists('gallery_events');
    }
};
