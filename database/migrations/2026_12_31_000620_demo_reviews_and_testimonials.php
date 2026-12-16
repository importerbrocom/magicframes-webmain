<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Client request (Dec 2026): demo content so the admin lists and the website show how the two lists look.
 * - Website > Google Reviews: three sample reviews (Google and Facebook) and the home block is switched on.
 * - Website > Testimonials: three sample testimonials for the Testimonials page.
 * Every item is named "Sample: …" so it is easy to edit or delete. Skipped in tests so test data stays exact.
 */
return new class extends Migration
{
    private const SAMPLES = [
        'google' => [
            ['Sample: Priya & Vinod', 'Google', 'portrait-veil', "Magic Frames made our wedding feel effortless. They were calm, kind and thoughtful with our families, and the photos capture the day exactly as it was."],
            ['Sample: Kavya Menon', 'Facebook', 'couple-garlands', "Our engagement shoot was fun from start to finish. The team found the right light everywhere we went, and our parents love the prints."],
            ['Sample: Thomas & Ann', 'Google', 'couple-smiling', "Warm, professional and very creative. The films bring back every laugh from the day. Highly recommended for anyone planning a celebration."],
        ],
        'testimonials' => [
            ['Sample: Anjali & Rahul', 'prewed-umbrella', "We were absolutely blown away by the incredible work this team did for our wedding! From the very beginning, their dedication and professionalism stood out. The planning calls were very helpful as they took the time to understand exactly what we wanted.\n\nThe photos and films captured every single emotion: joy, love, and even a few happy tears. The transitions in the films flowed beautifully between the heartfelt and fun parts of the day.\n\nThank you for making our day unforgettable! If you are looking for a team that is talented, thoughtful and truly passionate about what they do, we could not recommend them more."],
            ['Sample: Meera & Arjun', 'wedding-garland', "We had the absolute pleasure of working with Magic Frames for our wedding, and I cannot recommend them enough! From start to finish, the experience was seamless, creative and so personal.\n\nThe team brought such a calm, professional energy to our big day. They truly went above and beyond to capture every moment beautifully, from candid laughter to emotional exchanges and all the tiny, magical details that made our day special.\n\nOur gallery and films make us feel like we are reliving the day all over again."],
            ['Sample: Sneha & Joel', 'couple-happy', "Choosing Magic Frames for our engagement was the best decision. They made us feel relaxed in front of the camera and the pictures look natural, warm and full of life.\n\nOur families kept telling us how comfortable the team was to have around. Delivery was quick, and the extra edits we asked for were done without any fuss.\n\nThank you for capturing our story so beautifully."],
        ],
    ];

    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if (Schema::hasTable('google_reviews')) {
            $order = (int) DB::table('google_reviews')->max('sort_order');
            foreach (self::SAMPLES['google'] as [$name, $platform, $image, $body]) {
                if (! DB::table('google_reviews')->where('client_name', $name)->exists()) {
                    DB::table('google_reviews')->insert([
                        'source' => 'manual', 'client_name' => $name, 'platform' => $platform, 'rating' => 5, 'body' => $body,
                        'photo_path' => $this->photo($image, 'google-reviews'), 'sort_order' => ++$order, 'is_published' => true,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
            if (Schema::hasTable('home_sections')) {
                DB::table('home_sections')->where('key', 'testimonials')->update(['is_visible' => true]);
            }
        }

        if (Schema::hasTable('testimonials')) {
            // sort_order is unsigned: the samples go after any existing entries, counting up from 1
            $last = (int) DB::table('testimonials')->max('sort_order');
            foreach (self::SAMPLES['testimonials'] as $i => [$name, $image, $body]) {
                if (! DB::table('testimonials')->where('client_name', $name)->exists()) {
                    DB::table('testimonials')->insert([
                        'source' => 'manual', 'client_name' => $name, 'rating' => 5, 'body' => $body,
                        'photo_path' => $this->photo($image, 'testimonials/photos'), 'sort_order' => $last + $i + 1,
                        'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }

        \App\Services\ContentCache::bump();
    }

    /** Copies a demo picture from database/demo-images into the public disk and returns its path. */
    private function photo(string $image, string $dir): ?string
    {
        $src = database_path("demo-images/{$image}.jpg");
        if (! is_file($src)) {
            return null;
        }
        $path = "{$dir}/sample-{$image}.jpg";
        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->put($path, file_get_contents($src));
        }

        return $path;
    }

    public function down(): void {}
};
