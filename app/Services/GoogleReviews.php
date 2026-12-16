<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\GoogleReview;
use App\Models\Testimonial;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Google reviews of the studio's Google Maps listing, via the official Places API (New).
 *
 * - Needs a Google Maps Platform API key with "Places API (New)" enabled (Admin > Site settings > Google reviews).
 * - Google returns at most 5 reviews per place (its "most relevant" ones). Every sync adds new ones, so the list
 *   grows over time; the admin decides which are shown and in which order.
 * - Google's terms allow keeping Places content for up to 30 days, so reviews Google has not returned for 30 days
 *   are removed automatically. The website always credits Google and links to each review author.
 */
class GoogleReviews
{
    private const API = 'https://places.googleapis.com/v1';

    private const KEEP_DAYS = 30;

    public function apiKey(): ?string
    {
        $enc = Setting::get('google.places_key_enc');
        if (! $enc) {
            return null;
        }
        try {
            return Crypt::decryptString($enc);
        } catch (Throwable) {
            return null;
        }
    }

    public function saveApiKey(?string $key): void
    {
        Setting::setMany(['google.places_key_enc' => $key ? Crypt::encryptString(trim($key)) : null]);
        if (! $key) {
            Setting::setMany(['google.place_id' => null, 'google.rating' => null, 'google.rating_count' => null, 'google.error' => null]);
        }
    }

    public function connected(): bool
    {
        return (bool) $this->apiKey();
    }

    /** Summary shown above the slider: average rating, total number of Google reviews, link to all reviews. */
    public function summary(): ?array
    {
        $rating = Setting::get('google.rating');
        if (! $this->connected() || ! $rating) {
            return null;
        }

        return [
            'rating' => round((float) $rating, 1),
            'count' => (int) Setting::get('google.rating_count', '0'),
            'url' => Setting::get('google.reviews_url') ?: Setting::get('google.maps_url'),
        ];
    }

    /** @return array{ok:bool,message:string,added:int} */
    public function sync(int $timeout = 15): array
    {
        $key = $this->apiKey();
        if (! $key) {
            return ['ok' => false, 'message' => 'No Google API key saved.', 'added' => 0];
        }

        try {
            $placeId = Setting::get('google.place_id') ?: $this->findPlaceId($key, $timeout);
            if (! $placeId) {
                return $this->fail('Could not find the business on Google Maps. Check the Google Maps link in Site settings.');
            }

            $res = Http::timeout($timeout)->acceptJson()->withHeaders([
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'id,displayName,rating,userRatingCount,googleMapsUri,reviews',
            ])->get(self::API.'/places/'.rawurlencode($placeId), ['languageCode' => 'en']);

            if (! $res->successful()) {
                if ($res->status() === 404) {
                    Setting::setMany(['google.place_id' => null]);   // stale id: look it up again next time
                }

                return $this->fail($this->explain($res));
            }

            Setting::setMany([
                'google.place_id' => $placeId,
                'google.rating' => (string) ($res->json('rating') ?? ''),
                'google.rating_count' => (string) ($res->json('userRatingCount') ?? ''),
                'google.reviews_url' => $res->json('googleMapsUri'),
                'google.error' => null,
                'google.synced_at' => now()->toDateTimeString(),
            ]);

            $added = 0;
            $minStars = (int) Setting::get('google.min_stars', '4');
            $order = (int) GoogleReview::max('sort_order');
            foreach ((array) $res->json('reviews', []) as $r) {
                $id = (string) ($r['name'] ?? '');
                $text = trim((string) ($r['text']['text'] ?? $r['originalText']['text'] ?? ''));
                if ($id === '' || $text === '') {
                    continue;   // star-only reviews have nothing to show in the slider
                }
                $author = $r['authorAttribution'] ?? [];
                $values = [
                    'source' => GoogleReview::SOURCE_GOOGLE,
                    'client_name' => mb_substr((string) ($author['displayName'] ?? 'Google user'), 0, 120),
                    'client_role' => 'Google review',
                    'rating' => max(1, min(5, (int) ($r['rating'] ?? 5))),
                    'body' => mb_substr($text, 0, 4000),
                    'author_url' => $this->safeUrl($author['uri'] ?? null),
                    'author_photo_url' => $this->safeUrl($author['photoUri'] ?? null),
                    'review_url' => $this->safeUrl($r['googleMapsUri'] ?? null),
                    'reviewed_at' => ! empty($r['publishTime']) ? Carbon::parse($r['publishTime']) : null,
                    'last_seen_at' => now(),
                ];
                $existing = GoogleReview::where('external_id', $id)->first();
                if ($existing) {
                    $existing->update($values);   // keeps the admin's order and "Published" choice
                } else {
                    GoogleReview::create($values + [
                        'external_id' => $id,
                        'sort_order' => ++$order,
                        'is_published' => $values['rating'] >= $minStars,
                    ]);
                    $added++;
                }
            }

            // Google's terms: do not keep reviews longer than 30 days without refreshing them (both lists)
            foreach ([GoogleReview::class, Testimonial::class] as $model) {
                $model::where('source', 'google')->where('last_seen_at', '<', now()->subDays(self::KEEP_DAYS))->get()->each->delete();
            }

            $total = GoogleReview::where('source', GoogleReview::SOURCE_GOOGLE)->count();

            return ['ok' => true, 'message' => "Google reviews updated: {$added} new, {$total} in total.", 'added' => $added];
        } catch (Throwable $e) {
            return $this->fail('Could not reach Google: '.$e->getMessage());
        }
    }

    public function lastError(): ?string
    {
        return Setting::get('google.error');
    }

    /** Find the Place ID from the Google Maps link (business name + map position). */
    private function findPlaceId(string $key, int $timeout): ?string
    {
        $url = (string) Setting::get('google.maps_url');
        $name = 'Magic Frames';
        if (preg_match('~/maps/place/([^/@]+)~', $url, $m)) {
            $name = trim(urldecode(str_replace('+', ' ', $m[1])));
        }
        $body = ['textQuery' => $name, 'maxResultCount' => 5];
        if (preg_match('~!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)~', $url, $m) || preg_match('~@(-?\d+\.\d+),(-?\d+\.\d+)~', $url, $m)) {
            $body['locationBias'] = ['circle' => ['center' => ['latitude' => (float) $m[1], 'longitude' => (float) $m[2]], 'radius' => 500.0]];
        }

        $res = Http::timeout($timeout)->acceptJson()->withHeaders([
            'X-Goog-Api-Key' => $key,
            'X-Goog-FieldMask' => 'places.id,places.displayName',
        ])->post(self::API.'/places:searchText', $body);

        if (! $res->successful()) {
            throw new \RuntimeException($this->explain($res));
        }
        foreach ((array) $res->json('places', []) as $p) {
            if (mb_strtolower(trim($p['displayName']['text'] ?? '')) === mb_strtolower($name)) {
                return $p['id'];
            }
        }

        return $res->json('places.0.id');
    }

    private function explain($res): string
    {
        $msg = (string) ($res->json('error.message') ?: 'Google answered with an error ('.$res->status().').');
        if (str_contains($msg, 'API key not valid') || str_contains($msg, 'API_KEY_INVALID')) {
            return 'The Google API key is not valid. Copy it again from Google Cloud > APIs & Services > Credentials.';
        }
        if (str_contains($msg, 'has not been used') || str_contains($msg, 'is disabled') || str_contains($msg, 'SERVICE_DISABLED')) {
            return 'Places API (New) is not switched on for this key. In Google Cloud open APIs & Services > Library, search "Places API (New)" and click Enable.';
        }
        if (str_contains($msg, 'billing')) {
            return 'Google needs billing switched on for this project (Google Cloud > Billing). Normal use stays inside Google\'s free monthly credit.';
        }

        return $msg;
    }

    private function fail(string $message): array
    {
        Setting::setMany(['google.error' => $message]);

        return ['ok' => false, 'message' => $message, 'added' => 0];
    }

    private function safeUrl(?string $url): ?string
    {
        return ($url && str_starts_with($url, 'https://')) ? mb_substr($url, 0, 500) : null;
    }
}
