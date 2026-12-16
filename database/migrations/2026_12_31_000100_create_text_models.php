<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Client request (Dec 2026): a separate "Text Models" page (text on one side, a picture on the other) with its own admin list. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('text_models', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160)->nullable();
            $table->text('body');
            $table->string('image_path')->nullable();
            $table->string('image_alt', 200)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        // the page itself (only on sites that already have their pages; a fresh install gets it from the seeder)
        if (DB::table('pages')->exists() && ! DB::table('pages')->where('slug', 'text-models')->exists()) {
            DB::table('pages')->insert([
                'title' => 'Text Models', 'slug' => 'text-models', 'template' => 'text_models', 'is_system' => true, 'is_published' => true,
                'banner_label' => 'Words & Pictures', 'banner_title' => 'Text Models', 'created_at' => now(), 'updated_at' => now(),
            ]);
            \App\Services\ContentCache::bump();
        }
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'text-models')->delete();
        Schema::dropIfExists('text_models');
    }
};
