<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Services\GoogleReviews;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

class ManageTestimonials extends ManageRecords
{
    protected static string $resource = TestimonialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncGoogle')->label('Get new Google reviews now')->icon('heroicon-o-arrow-path')->color('gray')
                ->visible(fn () => app(GoogleReviews::class)->connected())
                ->action(function () {
                    $r = app(GoogleReviews::class)->sync();
                    Notification::make()->title($r['ok'] ? 'Google reviews updated' : 'Google reviews could not be updated')->body($r['message'])->{$r['ok'] ? 'success' : 'danger'}()->send();
                }),
            CreateAction::make()->label('Add testimonial by hand'),
        ];
    }
}
