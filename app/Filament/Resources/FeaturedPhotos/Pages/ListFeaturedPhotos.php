<?php

namespace App\Filament\Resources\FeaturedPhotos\Pages;

use App\Filament\Resources\FeaturedPhotos\FeaturedPhotoResource;
use App\Filament\Resources\GalleryImages\GalleryImageResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListFeaturedPhotos extends ListRecords
{
    protected static string $resource = FeaturedPhotoResource::class;

    protected ?string $subheading = 'Shown on the home page Portfolio block and the Portfolio page, in this order. Drag the rows (or use "Move to first") to rearrange.';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload')->label('Upload featured photos')->icon('heroicon-o-arrow-up-tray')
                ->url(GalleryImageResource::getUrl('create', ['featured' => 1])),
        ];
    }
}
