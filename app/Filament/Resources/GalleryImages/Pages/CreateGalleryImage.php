<?php

namespace App\Filament\Resources\GalleryImages\Pages;

use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use Illuminate\Support\Facades\Storage;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CreateGalleryImage extends CreateRecord
{
    protected static string $resource = GalleryImageResource::class;

    protected static bool $canCreateAnother = false;

    /** One record per uploaded file. */
    protected function handleRecordCreation(array $data): Model
    {
        $files = array_values($data['uploads'] ?? []);
        $number = ! empty($data['number_titles']) && count($files) > 1 && filled($data['title'] ?? null);
        $mode = $data['feature_mode'] ?? 'none';
        $setCover = ! empty($data['set_cover']);
        unset($data['uploads'], $data['number_titles'], $data['feature_mode'], $data['set_cover']);
        $title = filled($data['title'] ?? null) ? trim($data['title']) : null;
        $i = 0;

        $order = (int) GalleryImage::where('gallery_category_id', $data['gallery_category_id'])->max('sort_order');
        $first = null;

        foreach ($files as $path) {
            $i++;
            $record = GalleryImage::create(array_merge($data, [
                'path' => $path,
                'title' => $title !== null && $number ? "$title $i" : $title,
                'sort_order' => ++$order,
                'is_featured' => $mode === 'all' || ($mode === 'first' && $i === 1),
            ]));
            $first ??= $record;
        }

        // Optional: the first photo becomes the category's cover image (copied, so either can be deleted later).
        if ($setCover && $first && ($cat = GalleryCategory::find($data['gallery_category_id']))) {
            $disk = Storage::disk('public');
            $cover = 'gallery/covers/'.Str::random(24).'.'.pathinfo($first->path, PATHINFO_EXTENSION);
            if ($disk->copy($first->path, $cover)) {
                $cat->update(['cover_path' => $cover]);
            }
        }

        return $first ?? new GalleryImage;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Images uploaded';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
