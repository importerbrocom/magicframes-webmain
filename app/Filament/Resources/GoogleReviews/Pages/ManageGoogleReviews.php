<?php

namespace App\Filament\Resources\GoogleReviews\Pages;

use App\Filament\Resources\GoogleReviews\GoogleReviewResource;
use App\Services\GoogleReviews;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageGoogleReviews extends ManageRecords
{
    protected static string $resource = GoogleReviewResource::class;

    protected ?string $subheading = 'Shown in the "Google Reviews" block on the home page. Separate from the Testimonials page (Website > Testimonials).';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncGoogle')->label('Get new Google reviews now')->icon('heroicon-o-arrow-path')->color('gray')
                ->visible(fn () => app(GoogleReviews::class)->connected())
                ->action(function () {
                    $r = app(GoogleReviews::class)->sync();
                    Notification::make()->title($r['ok'] ? 'Google reviews updated' : 'Google reviews could not be updated')->body($r['message'])->{$r['ok'] ? 'success' : 'danger'}()->send();
                }),
            CreateAction::make()->label('Add review'),
        ];
    }
}
