<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Client request: the "Discover" dropdown is called "The Journey". */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('navigation_menus')->where('label', 'Discover')->whereIn('location', ['header_left', 'header_right'])->update(['label' => 'The Journey', 'updated_at' => now()]);
        \App\Services\ContentCache::bump();
    }

    public function down(): void
    {
        DB::table('navigation_menus')->where('label', 'The Journey')->update(['label' => 'Discover']);
    }
};
