<?php

namespace App\Filament\Resources\Slides\Pages;

use App\Filament\Resources\Slides\SlideResource;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Schema;

class ManageSlides extends ManageRecords
{
    protected static string $resource = SlideResource::class;

    public function mount(): void
    {
        // the table is created by the migrate step: without it, show a message instead of an error page
        if (! Schema::hasTable('slides')) {
            Notification::make()->danger()->title('Slides are not set up yet')
                ->body('Run "php artisan migrate --force" on the server, then open this page again.')->persistent()->send();
            $this->redirect(url('/admin'), navigate: false);

            return;
        }
        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add slide')];
    }
}
