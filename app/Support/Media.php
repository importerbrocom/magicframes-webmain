<?php

namespace App\Support;

/** One place for the admin upload limits and accepted file types (config/media.php). */
final class Media
{
    /** @return list<string> */
    public static function imageTypes(): array
    {
        return config('media.image_mimes');
    }

    /** @return list<string> */
    public static function videoTypes(): array
    {
        return config('media.video_mimes');
    }

    public static function imageKb(): int
    {
        return (int) config('media.max_image_kb');
    }

    public static function videoKb(): int
    {
        return (int) config('media.max_video_kb');
    }

    public static function hint(int $kb): string
    {
        $mb = $kb / 1024;

        return 'Max file size: '.($mb >= 1024 ? rtrim(rtrim(number_format($mb / 1024, 1), '0'), '.').' GB' : number_format($mb).' MB');
    }

    public static function imageHint(): string
    {
        return self::hint(self::imageKb()).' · JPG, PNG, WebP, AVIF or JPEG XL';
    }
}
