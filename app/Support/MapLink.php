<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Turns whatever the studio pastes into the map field into a working embed address:
 *  - a Google Maps place link  (https://www.google.com/maps/place/Magic+Frames/@9.99,76.31,17z/data=...!3d9.99!4d76.31...)
 *  - a share link              (https://maps.app.goo.gl/...  : followed to the full link)
 *  - the "Embed a map" HTML    (<iframe src="https://www.google.com/maps/embed?pb=..." ...>)
 *  - an embed address          (https://www.google.com/maps/embed?pb=...)
 */
final class MapLink
{
    /** @return array{embed:?string,link:?string} link = address to open in Google Maps (null for embed codes) */
    public static function parse(?string $input): array
    {
        $s = trim((string) $input);
        if ($s === '') {
            return ['embed' => null, 'link' => null];
        }
        if (preg_match('~src=["\']([^"\']+)["\']~i', $s, $m)) {      // pasted <iframe ...> code
            $s = html_entity_decode($m[1]);
        }
        if (preg_match('~^https://(www\.)?google\.[a-z.]+/maps/embed\?~i', $s) || str_contains($s, 'output=embed')) {
            return ['embed' => $s, 'link' => null];
        }
        $link = $s;
        if (preg_match('~^https?://(maps\.app\.goo\.gl|goo\.gl/maps)/~i', $s)) {
            $s = self::follow($s) ?? $s;
        }
        if (! preg_match('~^https?://(www\.|maps\.)?google\.[a-z.]+/maps~i', $s)) {
            return ['embed' => null, 'link' => null];
        }

        $name = preg_match('~/maps/place/([^/@?]+)~', $s, $m) ? urldecode(str_replace('+', ' ', $m[1])) : null;
        // the exact place pin (!3d…!4d…) is better than the map centre (@lat,lng)
        if (preg_match('~!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)~', $s, $m) || preg_match('~@(-?\d+\.\d+),(-?\d+\.\d+)~', $s, $m)) {
            $q = $m[1].','.$m[2].($name ? ' ('.$name.')' : '');
        } elseif ($name) {
            $q = $name;
        } elseif (preg_match('~[?&]q=([^&]+)~', $s, $m)) {
            $q = urldecode($m[1]);
        } else {
            return ['embed' => null, 'link' => null];
        }

        return ['embed' => 'https://maps.google.com/maps?q='.rawurlencode($q).'&z=17&hl=en&output=embed', 'link' => $link];
    }

    private static function follow(string $url): ?string
    {
        try {
            for ($i = 0; $i < 5; $i++) {
                $res = Http::timeout(8)->withoutRedirecting()->get($url);
                $next = $res->header('Location');
                if (! $next) {
                    return $url;
                }
                $url = $next;
            }

            return $url;
        } catch (Throwable) {
            return null;
        }
    }
}
