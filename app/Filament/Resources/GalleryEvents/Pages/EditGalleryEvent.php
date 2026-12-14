<?php

namespace App\Filament\Resources\GalleryEvents\Pages;

use App\Filament\Resources\GalleryEvents\GalleryEventResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGalleryEvent extends EditRecord
{
    protected static string $resource = GalleryEventResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
