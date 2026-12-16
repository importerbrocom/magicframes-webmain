<?php

namespace App\Filament\Resources\TextModels\Pages;

use App\Filament\Resources\TextModels\TextModelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTextModels extends ManageRecords
{
    protected static string $resource = TextModelResource::class;

    protected ?string $subheading = 'Each entry is a text with its picture on the Text Models page. The first has the text on the left, the next on the right, and so on. Drag the rows to set the order.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add text model')];
    }
}
