<?php

namespace App\Filament\Resources\FeaturedVideos\Pages;

use App\Filament\Resources\FeaturedVideos\FeaturedVideoResource;
use App\Models\Video;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListFeaturedVideos extends ListRecords
{
    protected static string $resource = FeaturedVideoResource::class;

    protected ?string $subheading = 'Every film with "Featured" switched on, shown in the home page "Featured Films" block in this order. Drag the rows (or use "Move to first") to rearrange.';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add')->label('Add films')->icon('heroicon-o-plus')
                ->visible(fn () => (bool) auth()->user()?->can('update', new Video))
                ->modalHeading('Add to Featured Films')->modalSubmitActionLabel('Add')
                ->schema([
                    Select::make('videos')->label('Films')->multiple()->required()->searchable()->preload()
                        ->options(fn () => Video::where('is_featured', false)->orderBy('title')->pluck('title', 'id')->all())
                        ->helperText('Pick one or more films (upload new ones under Films first).'),
                ])
                ->action(function (array $data) {
                    $n = FeaturedVideoResource::add(array_map('intval', $data['videos'] ?? []));
                    Notification::make()->success()->title($n === 1 ? '1 film added' : "{$n} films added")->send();
                }),
        ];
    }
}
