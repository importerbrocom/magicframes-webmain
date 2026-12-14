<?php

use App\Models\GalleryCategory;
use App\Models\GalleryEvent;
use App\Models\GalleryImage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * Builds the first portfolio stories from the photos already on the live site (Dec 2026, client request
 * "use current images and create contents"). Photos are matched by their stored file name, so nothing
 * happens on a database without them. Skipped when the client has already created events. Category texts
 * are only written where they are still empty or the old "Sample gallery:" seed text.
 */
return new class extends Migration
{
    private const DESCRIPTIONS = [
        'wedding-photography' => "Kerala Hindu, Christian and Muslim weddings, photographed as they happen. We stay close to the rituals, the families and the small moments in between, so you get the whole story of your day, not just the posed pictures.",
        'pre-wedding-photography' => "A relaxed shoot before the big day, at temples, old houses, backwaters or anywhere that means something to the two of you. Time to get comfortable in front of the camera, and photos you will want to keep forever.",
        'engagement-photography' => "The ring, the families and your first photos together as a couple. From old temple pillars to quiet temple ponds, these are some of the engagement and pre-wedding stories we have told.",
        'couple-photography' => "Natural, unposed photos of the two of you: the smiles, the glances and the way you hold each other.",
        'event-photography' => "Stages, decor, guests and every detail of your celebration, from the first light of the day to the last dance.",
        'candid-photography' => "Moments caught as they happen: the laughter, the happy tears and the looks no one planned.",
        'portraits-photography' => "Portraits that feel like you, in places that feel like home.",
        'traditional-photography' => "Classic family and ritual photographs, carefully lit and composed, for the albums that are handed down.",
    ];

    private const STORIES = [
        [
            'category' => 'engagement-photography',
            'title' => 'Among Ancient Temple Pillars, A Love Revealed | Nupur & Pratham',
            'slug' => 'nupur-pratham',
            'location' => null,
            'cover' => 'gallery/n5XDbLfdY5mrGzoHRtTYE9GGwK11wrsdXOhppDca.jpg',
            'intro' => '<h3><em>Nupur &amp; Pratham’s Pre-Wedding | A Day Among Old Stone Temples</em></h3>'
                .'<p>Nupur and Pratham wanted their photos to feel timeless, so we took them to old stone temples with carved pillars, quiet corridors and weathered wooden doors. She wore a bright orange silk saree over a red and gold brocade skirt; he wore a simple white shirt and mundu. Against the soft colours of the stone, they glowed.</p>'
                .'<p>We let the day move at their pace: walking hand in hand through the temple gates, laughing between the pillars, stealing a hug in the shade and standing by the open water at the end of the day. Most of these photos were not posed at all. They are simply the two of them, happy together.</p>'
                .'<p><em>Photography: Magic Frames</em></p>',
            'photos' => [
                '1CsGH8yNDAjRqXC6Ua0Ij8DpeCCDgqODqV7iLp6s', '12rfmUJSmwlibxdyJGALM341grOFqXQkcypB38rC', 'n5XDbLfdY5mrGzoHRtTYE9GGwK11wrsdXOhppDca',
                'wOFZD0F6uPyCMp1ed7QnQvOhw502wjCRRcVT8en2', '3KuEjDbxNjjlrDtbiVoLrs2EZdryQySddLQybNEi', 'QvM6fiVDTorLPRtN7i44YLLZ0HSOs4wkkgwfkpbw',
                '4xEbOf3rtnaj4lKkFzSnmjjKmZcQr6elv1EEOwaS', 'aKdtY9iegZNlFIewfj8XFuNsiOIhPXncQbFHudbb', 'BpoKnpIs7qGZJAFf4iBcUdQvA6lwV4LaiCxIFt7x',
                'IfIXGWMzHQtQ9yJBQxSVZJ0wHJTuy3mRGgTU8Vy2', 'Wj0MNP3x3XYOPJN5bZQ8RJdhbeAMboPum6UNC9Nq', 'cQWMukS0za4xP1IqCmaliPlGFGfUBlOpmG97Zax8',
                'NVmTmtr7LDTUljX44VKzngkCPrOnPdg2ADnRxh80', '05XtKnsNkGRrDCLkByVPHh62SLk0zZ17KcrGIg0c', 'hNAZ8jGVC95WI2mHXdRw2VLyIZvgtlotQryWQZET',
                'PazEVUbqoLS5LrgrUs3IWSWA6rY7tU4RdY49JZpB', 'QD80bLqVfjTGJNzXXf2x3AXeSr4cWRkfQIKqQ3jI', 'rcTEAFfchjYhqC4k1nN6d3CjNZCt9nmycwM4HkKu',
                'nOyo656gdXOixA1mf4wa3OuJsv2wUYc3FlCVdGqy', '6GgmMisOYPVPoCm37oEWECqednSyamKo6vUw3Bwu', 'q9lGMxHCQBXT8tAo47tkQYrQ5OiIzxqJqlAEHmAM',
                'JjZBQjTvdW1SWzwmGDjfMhWIUJlGPFzRYwqatmmW',
            ],
        ],
        [
            'category' => 'engagement-photography',
            'title' => 'By the Temple Pond, A Kerala Engagement Story',
            'slug' => 'kerala-temple-pond-engagement',
            'location' => 'Kerala',
            'cover' => 'gallery/jyuzaeE8x2uqauyCCaw4kkmFigQbqsTfHFp9lKZ1.jpg',
            'intro' => '<h3><em>A Kerala Engagement | Green Trees, Old Steps and Still Water</em></h3>'
                .'<p>For this couple we chose a quiet temple pond hidden among tall green trees, with old laterite steps going down to the water. She wore a cream Kerala saree with a gold necklace and red roses in her hair; he wore a purple kurta with a gold-bordered mundu.</p>'
                .'<p>We started with a few portraits on the forest path, then moved to the steps of the pond, where the water gave us soft light and lovely reflections. We finished indoors with the families, the ring and the small details: hands with henna, the necklace, a single red rose.</p>'
                .'<p><em>Photography: Magic Frames</em></p>',
            'photos' => [
                'tKPj4TM9a5vyMGUm500p5y7mgfXMtgTViqjLaP1a', 'b8ZPe0rjvBV7uA16EdaPy01E00sJAoJZJtF9KNrp', 'kPQQigzz9HhaWyyq545r5sM3kBesF82BDbJaqaT3',
                'py1V6X6iBIQ00ArY5yg0inAfxp2fChZlloz63jTl', '3JTHK0PXQoLFa3WTM7jIXTJ5c50Bu9V9trwjIg2v', 'DWy8OdBh830WZDHvcOiNeZhn0XG9W80mcAQKEUUM',
                'IBiWQvSadRS2U6U1gyfSAHhTFdbkH7PQX1vhS1lH', 'IHRt503GluNEsbcwRngYcKvyRCdQijSsTZu39di0', 'rMbOmDg15RwXjTo1AiZdW9psudYo3RRhweYFcCOW',
                'OtbNX2t8VB4HpjS53Cg3mjJpWw62RvgFIBCglAe0', 'gSYBJKTkCMiTdvdEPhKsEPHQWA6QuXEsMAX0qmwQ', 'dTO0lJCQ05EPHkcPzOTJavpSMvA3HP3G6Srqrx4X',
                'jyuzaeE8x2uqauyCCaw4kkmFigQbqsTfHFp9lKZ1',
            ],
        ],
    ];

    public function up(): void
    {
        foreach (self::DESCRIPTIONS as $slug => $text) {
            $cat = GalleryCategory::where('slug', $slug)->first();
            if (! $cat) {
                continue;
            }
            $old = (string) $cat->description;
            if ($old === '' || str_starts_with($old, 'Sample gallery:')) {
                $cat->description = $text;
                if (blank($cat->meta_description) || $cat->meta_description === $old) {
                    $cat->meta_description = $text;
                }
                $cat->saveQuietly();
            }
        }

        if (GalleryEvent::exists()) {
            return; // the client already builds stories by hand
        }

        foreach (self::STORIES as $i => $s) {
            $cat = GalleryCategory::where('slug', $s['category'])->first();
            if (! $cat) {
                continue;
            }
            $photos = GalleryImage::where('gallery_category_id', $cat->id)->whereNull('gallery_event_id')
                ->where(function ($q) use ($s) {
                    foreach ($s['photos'] as $name) {
                        $q->orWhere('path', 'like', 'gallery/'.$name.'.%');
                    }
                })->pluck('id');
            if ($photos->count() < 3) {
                continue; // not this site's photos
            }

            // the cover is a copy, so deleting the story later never deletes the photo itself
            $cover = null;
            $disk = Storage::disk('public');
            if ($disk->exists($s['cover'])) {
                $cover = 'gallery/events/'.basename($s['cover']);
                if (! $disk->exists($cover)) {
                    $disk->copy($s['cover'], $cover);
                }
            }

            $event = GalleryEvent::create([
                'gallery_category_id' => $cat->id, 'title' => $s['title'], 'slug' => $s['slug'], 'location' => $s['location'],
                'intro' => $s['intro'], 'cover_path' => $cover, 'sort_order' => $i + 1, 'is_published' => true,
                'meta_description' => \Illuminate\Support\Str::limit(html_entity_decode(strip_tags(explode('</p>', explode('<p>', $s['intro'])[1])[0])), 300),
            ]);
            GalleryImage::whereIn('id', $photos)->update(['gallery_event_id' => $event->id]);
        }
    }

    public function down(): void
    {
        // content only; nothing to undo automatically
    }
};
