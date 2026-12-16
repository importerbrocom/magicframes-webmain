<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Client request (Dec 2026):
 * - "Slides" pictures, managed in the admin: one set for the home page (placed just above "Our Story") and one for the Services page (bottom).
 * - A background picture for each service page.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('slides')) {
            Schema::create('slides', function (Blueprint $table) {
                $table->id();
                $table->string('placement', 20)->index();
                $table->string('image_path')->nullable();
                $table->string('alt', 200)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_published')->default(true);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('services') && ! Schema::hasColumn('services', 'background_path')) {
            Schema::table('services', function (Blueprint $table) {
                $table->string('background_path')->nullable();
            });
        }

        // the home block goes right above "Our Story" (about); later blocks move down one place
        if (Schema::hasTable('home_sections') && ! DB::table('home_sections')->where('key', 'slides')->exists()) {
            $about = DB::table('home_sections')->where('key', 'about')->first();
            $position = $about ? (int) $about->sort_order : ((int) DB::table('home_sections')->max('sort_order') + 1);
            if ($about) {
                DB::table('home_sections')->where('sort_order', '>=', $position)->increment('sort_order');
            }
            \App\Models\HomeSection::create([
                'key' => 'slides', 'admin_label' => 'Slides', 'label' => 'Slides', 'title' => null,
                'items_limit' => 12, 'sort_order' => $position, 'is_visible' => true,
            ]);
        }
        \App\Services\ContentCache::bump();
    }

    public function down(): void {}
};
