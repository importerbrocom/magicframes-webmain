<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Client request (Dec 2026): the home page "Testimonials" block is now "Google Reviews". Admin-edited titles are kept. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('home_sections')) {
            return;
        }
        DB::table('home_sections')->where('key', 'testimonials')->update(['admin_label' => 'Google Reviews']);
        $block = fn () => DB::table('home_sections')->where('key', 'testimonials');
        $block()->where(fn ($q) => $q->whereIn('label', ['Kind Words', 'Testimonials'])->orWhereNull('label'))->update(['label' => 'Google Reviews']);
        $block()->where(fn ($q) => $q->whereIn('title', ['Love Notes', 'Kind Words', 'Testimonials'])->orWhereNull('title'))->update(['title' => 'Google Reviews']);
        \App\Services\ContentCache::bump();
    }

    public function down(): void {}
};
