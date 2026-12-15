<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Client request (Dec 2026): collaborator / partner company logos, managed in the admin (Homepage > Collaborators),
 * shown in a home page block right before the "Get in Touch" band at the bottom.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collaborators', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->nullable();
            $table->string('logo_path');
            $table->string('url')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        // fresh installs (no "Get in Touch" band yet) get the block from the seeder (HomeSection::DEFAULTS)
        $order = DB::table('home_sections')->where('key', 'cta')->value('sort_order');
        if ($order === null || DB::table('home_sections')->where('key', 'partners')->exists()) {
            return;
        }
        $order = (int) $order;
        DB::table('home_sections')->where('sort_order', '>=', $order)->increment('sort_order');
        DB::table('home_sections')->insert([
            'key' => 'partners', 'admin_label' => 'Collaborators (logos)', 'label' => null, 'title' => null,
            'items_limit' => 48, 'sort_order' => $order, 'is_visible' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        \App\Services\ContentCache::bump();
    }

    public function down(): void
    {
        DB::table('home_sections')->where('key', 'partners')->delete();
        Schema::dropIfExists('collaborators');
    }
};
