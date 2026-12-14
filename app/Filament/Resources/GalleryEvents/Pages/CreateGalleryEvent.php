<?php

namespace App\Filament\Resources\GalleryEvents\Pages;

use App\Filament\Resources\GalleryEvents\GalleryEventResource;

use Filament\Resources\Pages\CreateRecord;

class CreateGalleryEvent extends CreateRecord
{
    protected static string $resource = GalleryEventResource::class;

}
