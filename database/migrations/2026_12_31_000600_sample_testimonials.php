<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Client request (Dec 2026): three SAMPLE testimonials so the Testimonials page layout can be seen.
 * Replace or delete them in Website > Testimonials. Skipped in tests so test data stays exact.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests() || ! DB::table('pages')->where('slug', 'testimonials')->exists()) {
            return;
        }
        $samples = [
            ['Sample: Anjali & Rahul', 'prewed-umbrella', "We were absolutely blown away by the incredible work this team did for our wedding! From the very beginning, their dedication and professionalism stood out. The planning calls were very helpful as they took the time to understand exactly what we wanted.\n\nThe photos and films captured every single emotion: joy, love, and even a few happy tears. The transitions in the films flowed beautifully between the heartfelt and fun parts of the day.\n\nThank you for making our day unforgettable! If you are looking for a team that is talented, thoughtful and truly passionate about what they do, we could not recommend them more."],
            ['Sample: Meera & Arjun', 'wedding-garland', "We had the absolute pleasure of working with Magic Frames for our wedding, and I cannot recommend them enough! From start to finish, the experience was seamless, creative and so personal.\n\nThe team brought such a calm, professional energy to our big day. They truly went above and beyond to capture every moment beautifully, from candid laughter to emotional exchanges and all the tiny, magical details that made our day special.\n\nOur gallery and films make us feel like we are reliving the day all over again."],
            ['Sample: Sneha & Joel', 'couple-happy', "Choosing Magic Frames for our engagement was the best decision. They made us feel relaxed in front of the camera and the pictures look natural, warm and full of life.\n\nOur families kept telling us how comfortable the team was to have around. Delivery was quick, and the extra edits we asked for were done without any fuss.\n\nThank you for capturing our story so beautifully."],
        ];
        // sort_order is unsigned: the samples go after any existing entries, counting up from 1
        $last = (int) DB::table('testimonials')->max('sort_order');
        foreach ($samples as $i => [$name, $image, $body]) {
            if (DB::table('testimonials')->where('client_name', $name)->exists()) {
                continue;
            }
            $src = database_path("demo-images/{$image}.jpg");
            $path = null;
            if (is_file($src)) {
                $path = 'testimonials/photos/sample-'.$image.'.jpg';
                Storage::disk('public')->put($path, file_get_contents($src));
            }
            DB::table('testimonials')->insert([
                'source' => 'manual', 'client_name' => $name, 'rating' => 5, 'body' => $body, 'photo_path' => $path,
                'sort_order' => $last + $i + 1, 'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        \App\Services\ContentCache::bump();
    }

    public function down(): void {}
};
