<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Client request (Dec 2026):
 *  - menu items can sit inside a dropdown (navigation_menus.parent_id)
 *  - header: Home hidden, "Films" (the videos) after Portfolio, a "Discover" dropdown with Blog, Testimonials, Learn More
 *  - new pages: Testimonials and Learn More
 *  - home: the Instagram block moves to the bottom (just above the "Get in Touch" band)
 * Reversible in the admin: Home is only hidden, nothing is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('navigation_menus', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('location')->constrained('navigation_menus')->cascadeOnDelete();
        });
        Schema::table('testimonials', function (Blueprint $table) {
            $table->string('feature_photo_path')->nullable()->after('photo_path');
        });

        $now = now();
        foreach ([
            ['testimonials', 'Testimonials', 'testimonials', 'Kind Words', 'Testimonials'],
            ['learn-more', 'Learn More', 'learn_more', 'Discover', 'Learn More'],
        ] as [$slug, $title, $template, $label, $banner]) {
            if (! DB::table('pages')->where('slug', $slug)->exists()) {
                DB::table('pages')->insert(['slug' => $slug, 'title' => $title, 'template' => $template, 'is_system' => true, 'is_published' => true,
                    'banner_label' => $label, 'banner_title' => $banner, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        $this->seedLearnMore();

        if (DB::table('navigation_menus')->whereIn('location', ['header_left', 'header_right'])->exists()) {
            // Home: hidden (switch it back on in Header & Menus > Menu items)
            DB::table('navigation_menus')->whereIn('location', ['header_left', 'header_right'])->where('url', '/')->whereNull('page_id')->update(['is_visible' => false, 'updated_at' => $now]);

            // Films after Portfolio
            $hasFilms = DB::table('navigation_menus')->whereIn('location', ['header_left', 'header_right'])->whereIn('url', ['/films', '/videos'])->exists();
            if (! $hasFilms) {
                $after = DB::table('navigation_menus')->where('location', 'header_left')->where('url', '/portfolio')->first();
                $loc = $after->location ?? 'header_left';
                $order = $after ? $after->sort_order + 1 : (int) DB::table('navigation_menus')->where('location', $loc)->max('sort_order') + 1;
                DB::table('navigation_menus')->where('location', $loc)->where('sort_order', '>=', $order)->increment('sort_order');
                DB::table('navigation_menus')->insert(['location' => $loc, 'label' => 'Films', 'url' => '/films', 'sort_order' => $order, 'is_visible' => true, 'created_at' => $now, 'updated_at' => $now]);
            }

            // "Discover" dropdown in the place of Blog: Blog, Testimonials, Learn More
            if (! DB::table('navigation_menus')->whereNotNull('parent_id')->exists()) {
                $blog = DB::table('navigation_menus')->whereIn('location', ['header_left', 'header_right'])->where('url', '/blog')->first();
                $loc = $blog->location ?? 'header_right';
                $order = $blog->sort_order ?? 0;
                $parent = DB::table('navigation_menus')->insertGetId(['location' => $loc, 'label' => 'Discover', 'url' => '#', 'sort_order' => $order, 'is_visible' => true, 'created_at' => $now, 'updated_at' => $now]);
                $i = 0;
                foreach ([['Blog', '/blog'], ['Testimonials', '/testimonials'], ['Learn More', '/learn-more']] as [$label, $url]) {
                    $existing = DB::table('navigation_menus')->whereIn('location', ['header_left', 'header_right'])->where('url', $url)->whereNull('parent_id')->where('id', '!=', $parent)->first();
                    if ($existing) {
                        DB::table('navigation_menus')->where('id', $existing->id)->update(['location' => $loc, 'parent_id' => $parent, 'sort_order' => $i++, 'is_visible' => true, 'updated_at' => $now]);
                    } else {
                        DB::table('navigation_menus')->insert(['location' => $loc, 'parent_id' => $parent, 'label' => $label, 'url' => $url, 'sort_order' => $i++, 'is_visible' => true, 'created_at' => $now, 'updated_at' => $now]);
                    }
                }
            }
        }

        // Instagram block to the bottom of the home page, just above the "Get in Touch" band
        $social = DB::table('home_sections')->where('key', 'social')->first();
        if ($social) {
            $cta = DB::table('home_sections')->where('key', 'cta')->first();
            $max = (int) DB::table('home_sections')->max('sort_order');
            if ($cta) {
                DB::table('home_sections')->where('key', 'social')->update(['sort_order' => $max + 1]);
                DB::table('home_sections')->where('key', 'cta')->update(['sort_order' => $max + 2]);
            } else {
                DB::table('home_sections')->where('key', 'social')->update(['sort_order' => $max + 1]);
            }
        }

        \App\Services\ContentCache::bump();
    }

    /** Learn More: one full-width photo band per published service (its photo and short description), editable in Website > Pages. */
    private function seedLearnMore(): void
    {
        $page = DB::table('pages')->where('slug', 'learn-more')->first();
        if (! $page || DB::table('page_sections')->where('page_id', $page->id)->exists() || ! Schema::hasTable('services')) {
            return;
        }
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        $order = 0;
        foreach (DB::table('services')->where('is_published', true)->orderBy('sort_order')->orderBy('id')->get() as $svc) {
            $gallery = json_decode((string) ($svc->gallery ?? '[]'), true) ?: [];
            $src = $svc->image_path ?: ($gallery[0]['image'] ?? null);
            if (! $src || ! $disk->exists($src)) {
                continue;
            }
            $copy = 'pages/'.\Illuminate\Support\Str::random(24).'.'.pathinfo($src, PATHINFO_EXTENSION);
            if (! $disk->copy($src, $copy)) {
                continue;
            }
            $text = trim((string) ($svc->short_description ?: strip_tags((string) $svc->description)));
            DB::table('page_sections')->insert([
                'page_id' => $page->id, 'type' => 'band', 'heading' => $svc->title,
                'body' => $text !== '' ? '<p>'.e(\Illuminate\Support\Str::limit($text, 420)).'</p>' : null,
                'image_path' => $copy, 'image_alt' => $svc->title, 'button_label' => 'View '.$svc->title, 'button_url' => '/services/'.$svc->slug,
                'sort_order' => $order++, 'is_visible' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('navigation_menus')->whereNotNull('parent_id')->update(['parent_id' => null]);
        Schema::table('navigation_menus', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
        });
        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropColumn('feature_photo_path');
        });
    }
};
