<?php

namespace App\Filament\Resources\Collaborators\Pages;

use App\Filament\Resources\Collaborators\CollaboratorResource;
use App\Models\Collaborator;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Str;

class ManageCollaborators extends ManageRecords
{
    protected static string $resource = CollaboratorResource::class;

    protected ?string $subheading = 'Company logos shown on the home page, right before the "Get in Touch" band. Drag the rows to set the order.';

    protected function getHeaderActions(): array
    {
        return [
            // several logos in one go; each becomes its own row (name taken from the file name, edit it later)
            Action::make('upload')->label('Upload logos')->icon('heroicon-o-arrow-up-tray')
                ->visible(fn () => (bool) auth()->user()?->can('create', Collaborator::class))
                ->modalHeading('Upload collaborator logos')->modalSubmitActionLabel('Upload')
                ->schema([
                    FileUpload::make('logos')->label('Logos')->multiple()->reorderable()->appendFiles()->required()->image()
                        ->acceptedFileTypes(CollaboratorResource::TYPES)->maxSize(5120)->maxFiles(60)
                        ->disk('public')->directory('collaborators')->visibility('public')->panelLayout('grid')->imagePreviewHeight('90')
                        ->storeFileNamesIn('names')
                        ->helperText('Select or drop many logos at once. PNG with a transparent background looks best.'),
                ])
                ->action(function (array $data) {
                    $next = (int) Collaborator::max('sort_order');
                    $names = $data['names'] ?? [];
                    foreach (array_values($data['logos'] ?? []) as $path) {
                        $original = $names[$path] ?? null;
                        Collaborator::create([
                            'logo_path' => $path, 'sort_order' => ++$next,
                            'name' => $original ? Str::headline(pathinfo($original, PATHINFO_FILENAME)) : null,
                        ]);
                    }
                    Notification::make()->success()->title(count($data['logos'] ?? []).' logo(s) added')->send();
                }),
            CreateAction::make()->label('Add one logo'),
        ];
    }
}
