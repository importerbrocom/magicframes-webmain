<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Client request (Dec 2026): the Privacy Policy page stays, but its link is only in the footer
 * (not in the header or the 3-bar menu). Removes any menu item pointing to it outside the footer and makes sure
 * the footer link exists and opens the Privacy Policy page.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = DB::table('pages')->where('slug', 'privacy-policy')->first();
        if (! $page) {
            return;
        }

        $outside = DB::table('navigation_menus')->where('location', '!=', 'footer')
            ->where(fn ($q) => $q->where('page_id', $page->id)->orWhere('url', 'like', '%privacy-policy%'))->pluck('id');
        if ($outside->isNotEmpty()) {
            DB::table('navigation_menus')->whereIn('id', $outside)->delete();
        }

        $footer = DB::table('navigation_menus')->where('location', 'footer')
            ->where(fn ($q) => $q->where('page_id', $page->id)->orWhere('url', 'like', '%privacy-policy%')->orWhere('label', 'Privacy Policy'))->first();
        if ($footer) {
            DB::table('navigation_menus')->where('id', $footer->id)->update(['page_id' => $page->id, 'url' => null, 'is_visible' => true, 'updated_at' => now()]);
        } else {
            DB::table('navigation_menus')->insert([
                'location' => 'footer', 'label' => 'Privacy Policy', 'page_id' => $page->id, 'url' => null,
                'sort_order' => 20, 'is_visible' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        \App\Services\ContentCache::bump();
    }

    public function down(): void
    {
    }
};
