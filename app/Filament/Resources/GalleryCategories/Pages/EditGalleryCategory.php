<?php

namespace App\Filament\Resources\GalleryCategories\Pages;

use App\Filament\Resources\GalleryCategories\GalleryCategoryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGalleryCategory extends EditRecord
{
    protected static string $resource = GalleryCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('photos')->label(fn () => 'Photos ('.$this->getRecord()->images()->count().')')
                ->icon('heroicon-o-photo')->color('gray')->url('#gallery-photos'),
            DeleteAction::make(),
        ];
    }
}
