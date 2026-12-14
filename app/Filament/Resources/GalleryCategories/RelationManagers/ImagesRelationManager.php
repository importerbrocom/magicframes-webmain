<?php

namespace App\Filament\Resources\GalleryCategories\RelationManagers;

use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Filament\Resources\GalleryImages\Schemas\GalleryImageForm;
use App\Models\GalleryImage;
use App\Services\ContentCache;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Every photo of the category on its edit page: grid with previews, count, drag to reorder,
 * edit / delete one photo, select several to delete / feature / hide, upload more.
 */
class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    protected static ?string $title = 'Photos';

    // Load straight away with the page (not only when scrolled into view).
    protected static bool $isLazy = false;

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->images()->count();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('path')->label('Photo (upload a new file to replace this one)')
                ->image()->imagePreviewHeight('220')->required()
                ->acceptedFileTypes(GalleryImageForm::MIMES)->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())
                ->disk('public')->directory('gallery')->visibility('public')->columnSpanFull(),
            TextInput::make('title')->maxLength(160),
            TextInput::make('alt_text')->label('Alt text (accessibility / SEO)')->maxLength(200),
            Textarea::make('description')->label('Description / caption')->rows(2)->maxLength(1000)->columnSpanFull(),
            Toggle::make('is_featured')->label('Featured')->inline(false),
            Toggle::make('is_published')->label('Published')->inline(false),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        $total = fn () => $this->getOwnerRecord()->images()->count();

        return $table
            ->heading(fn () => new \Illuminate\Support\HtmlString('<span id="gallery-photos" style="scroll-margin-top:90px"></span>Photos in this gallery ('.$total().')'))
            ->description('All photos of this gallery. Drag to change the order (press "Reorder records" first), click a photo to edit it, or tick photos to delete several at once.')
            ->columns([
                Stack::make([
                    ImageColumn::make('thumb')->label('')->getStateUsing(fn (GalleryImage $r) => $r->thumb_url)
                        ->height(170)->width('100%')->extraImgAttributes(['style' => 'object-fit:cover;width:100%;border-radius:6px']),
                    // Position in the gallery (1 = shown first on the website); updates after dragging.
                    TextColumn::make('position')->getStateUsing(fn (GalleryImage $r) => 'Position '.($this->getOwnerRecord()->images()
                        ->where(fn ($q) => $q->where('sort_order', '<', $r->sort_order)->orWhere(fn ($q) => $q->where('sort_order', $r->sort_order)->where('id', '<', $r->id)))->count() + 1))
                        ->size('sm')->color('gray'),
                    TextColumn::make('title')->placeholder('No title')->limit(30)->size('sm'),
                    TextColumn::make('flags')->badge()->getStateUsing(fn (GalleryImage $r) => array_values(array_filter([
                        $r->is_featured ? 'Featured' : null, $r->is_published ? null : 'Hidden',
                    ])))->color(fn ($state) => $state === 'Hidden' ? 'gray' : 'warning'),
                ])->space(1),
            ])
            ->contentGrid(['default' => 2, 'md' => 3, 'xl' => 5])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')->afterReordering(fn () => ContentCache::bump())
            ->paginated([25, 50, 100, 'all'])->defaultPaginationPageOption('all')
            ->headerActions([
                Action::make('upload')->label('Upload more photos')->icon('heroicon-o-arrow-up-tray')
                    ->url(fn () => ($o = $this->getOwnerRecord()) instanceof \App\Models\GalleryEvent
                        ? GalleryImageResource::getUrl('create', ['category' => $o->gallery_category_id, 'event' => $o->getKey()])
                        : GalleryImageResource::getUrl('create', ['category' => $o->getKey()])),
            ])
            ->recordActions([
                Action::make('preview')->label('View')->icon('heroicon-o-eye')->iconButton()
                    ->url(fn (GalleryImage $r) => $r->large_url, shouldOpenInNewTab: true),
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton()->requiresConfirmation()
                    ->modalDescription('Only this photo is deleted; the other photos stay as they are.'),
            ])
            ->recordUrl(null)
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('feature')->label('Mark featured')->icon('heroicon-o-star')
                        ->action(fn (Collection $records) => $records->each->update(['is_featured' => true]))->deselectRecordsAfterCompletion(),
                    BulkAction::make('hide')->label('Hide from the website')->icon('heroicon-o-eye-slash')
                        ->action(fn (Collection $records) => $records->each->update(['is_published' => false]))->deselectRecordsAfterCompletion(),
                    BulkAction::make('show')->label('Show on the website')->icon('heroicon-o-eye')
                        ->action(fn (Collection $records) => $records->each->update(['is_published' => true]))->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make()->label('Delete selected photos')->requiresConfirmation(),
                ]),
            ]);
    }
}
