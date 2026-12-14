<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * JPEG XL (.jxl) uploads. Not every browser can show JPEG XL yet, so an uploaded .jxl is converted to a
 * high-quality JPEG (quality 95) that every phone and computer shows, and the usual web-size versions are
 * made from it. Converts with Imagick (when it has JXL support) or the `djxl` / `magick` / `vips` command.
 * If the server has none of these, the .jxl is kept as uploaded (shown in browsers that support JPEG XL).
 */
final class JpegXl
{
    public static function isJxl(?string $name, ?string $mime = null): bool
    {
        return $mime === 'image/jxl' || strtolower(pathinfo((string) $name, PATHINFO_EXTENSION)) === 'jxl';
    }

    /** Convert a stored .jxl on the disk to .jpg; returns the path to use (the original when it cannot convert). */
    public static function toJpeg(string $disk, string $path): string
    {
        $store = Storage::disk($disk);
        $target = preg_replace('/\.jxl$/i', '', $path).'.jpg';
        $src = tempnam(sys_get_temp_dir(), 'jxl').'.jxl';
        $out = tempnam(sys_get_temp_dir(), 'jpg').'.jpg';

        try {
            file_put_contents($src, $store->get($path));
            if (! self::convert($src, $out) || ! is_file($out) || filesize($out) < 100) {
                Log::warning("JPEG XL kept as uploaded (no converter on this server): {$path}");

                return $path;
            }
            $store->put($target, file_get_contents($out), 'public');
            $store->delete($path);

            return $target;
        } catch (Throwable $e) {
            Log::warning('JPEG XL conversion failed: '.$e->getMessage(), ['path' => $path]);

            return $path;
        } finally {
            @unlink($src);
            @unlink($out);
        }
    }

    public static function canConvert(): bool
    {
        return self::imagickHasJxl() || self::command() !== null;
    }

    private static function convert(string $src, string $out): bool
    {
        if (self::imagickHasJxl()) {
            try {
                $im = new \Imagick($src);
                $im->setImageFormat('jpeg');
                $im->setImageCompressionQuality(95);
                $im->stripImage();
                $ok = $im->writeImage($out);
                $im->clear();
                if ($ok) {
                    return true;
                }
            } catch (Throwable) {
                // try a command below
            }
        }
        if (($cmd = self::command()) !== null) {
            $line = sprintf($cmd, escapeshellarg($src), escapeshellarg($out)).' 2>&1';
            @exec($line, $o, $code);

            return $code === 0;
        }

        return false;
    }

    private static function imagickHasJxl(): bool
    {
        return class_exists(\Imagick::class) && in_array('JXL', \Imagick::queryFormats('JXL'), true);
    }

    /** printf pattern (%1$s = input, %2$s = output) of an available converter command, or null. */
    private static function command(): ?string
    {
        if (! function_exists('exec') || in_array('exec', array_map('trim', explode(',', (string) ini_get('disable_functions'))), true)) {
            return null;
        }
        foreach (['djxl' => 'djxl %1$s %2$s --quality=95', 'magick' => 'magick %1$s -quality 95 %2$s', 'vips' => 'vips copy %1$s %2$s[Q=95]'] as $bin => $pattern) {
            @exec('command -v '.$bin.' 2>/dev/null', $o, $code);
            if ($code === 0 && ! empty($o)) {
                return $pattern;
            }
            $o = [];
        }

        return null;
    }
}
