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

    protected ?string $subheading = 'Shown in the home page "Featured Videos" block, in this order. Drag the rows (or use "Move to first") to rearrange. Separate from the Films page and the "Featured Films" block.';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add')->label('Add videos')->icon('heroicon-o-plus')
                ->visible(fn () => (bool) auth()->user()?->can('update', new Video))
                ->modalHeading('Add to Featured Videos')->modalSubmitActionLabel('Add')
                ->schema([
                    Select::make('videos')->label('Videos')->multiple()->required()->searchable()->preload()
                        ->options(fn () => Video::where('in_featured_videos', false)->orderBy('title')->pluck('title', 'id')->all())
                        ->helperText('Pick one or more films (upload new ones under Videos first).'),
                ])
                ->action(function (array $data) {
                    $n = FeaturedVideoResource::add(array_map('intval', $data['videos'] ?? []));
                    Notification::make()->success()->title($n === 1 ? '1 video added' : "{$n} videos added")->send();
                }),
        ];
    }
}
