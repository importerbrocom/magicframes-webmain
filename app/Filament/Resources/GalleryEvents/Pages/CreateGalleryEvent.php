<?php

namespace App\Filament\Resources\GalleryEvents\Pages;

use App\Filament\Resources\GalleryEvents\GalleryEventResource;
use App\Models\GalleryEvent;
use App\Models\GalleryImage;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateGalleryEvent extends CreateRecord
{
    protected static string $resource = GalleryEventResource::class;

    /** The entry, then one gallery photo per uploaded file (in the order they were arranged). */
    protected function handleRecordCreation(array $data): Model
    {
        $files = array_values($data['photos'] ?? []);
        unset($data['photos']);
        $event = GalleryEvent::create($data);
        foreach ($files as $i => $path) {
            GalleryImage::create([
                'gallery_category_id' => $event->gallery_category_id, 'gallery_event_id' => $event->id,
                'path' => $path, 'sort_order' => $i + 1, 'is_published' => true,
            ]);
        }

        return $event;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
