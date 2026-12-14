<?php

namespace App\Filament\Resources\GalleryEvents\Pages;

use App\Filament\Resources\GalleryEvents\GalleryEventResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGalleryEvents extends ListRecords
{
    protected static string $resource = GalleryEventResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
