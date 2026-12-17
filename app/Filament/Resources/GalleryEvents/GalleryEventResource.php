<?php

namespace App\Filament\Resources\GalleryEvents;

use App\Filament\Resources\GalleryCategories\RelationManagers\ImagesRelationManager;
use App\Filament\Resources\GalleryEvents\Pages\CreateGalleryEvent;
use App\Filament\Resources\GalleryEvents\Pages\EditGalleryEvent;
use App\Filament\Resources\GalleryEvents\Pages\ListGalleryEvents;
use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Models\GalleryEvent;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/** Portfolio: each wedding / engagement / birthday… as its own page with its own photos. */
class GalleryEventResource extends Resource
{
    protected static ?string $model = GalleryEvent::class;

    protected static ?string $slug = 'portfolio-events';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static string|\UnitEnum|null $navigationGroup = 'Gallery';

    protected static ?int $navigationSort = 0;

    protected static ?string $navigationLabel = 'Portfolio stories';

    protected static ?string $modelLabel = 'story';

    protected static ?string $pluralModelLabel = 'stories';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Story')->columns(2)->schema([
                TextInput::make('title')->label('Story title')->maxLength(200)->live(onBlur: true)
                    ->required(fn (Get $get) => blank($get('bride_name')) && blank($get('groom_name')))
                    ->placeholder('e.g. Under Kochi\'s Monsoon Skies | Anu & Rahul')
                    ->helperText('Leave empty to use "Bride & Groom" as the title.')
                    ->afterStateUpdated(fn (string $operation, ?string $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                DatePicker::make('event_date')->label('Story date')->native(false)->displayFormat('d M Y'),
                TextInput::make('location')->label('Event location / Place')->maxLength(160)->placeholder('e.g. Kerala')
                    ->helperText('Shown with the date: "Date / Place / Event type" on the Portfolio page, and under the date on the story page.'),
                TextInput::make('groom_name')->label('Groom name')->maxLength(120)->placeholder('e.g. Rahul'),
                TextInput::make('bride_name')->label('Bride name')->maxLength(120)->placeholder('e.g. Anu'),
                FileUpload::make('cover_path')->label('Story cover image')->image()->disk('public')->directory('gallery/events')->visibility('public')
                    ->acceptedFileTypes(\App\Support\Media::imageTypes())->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())
                    ->helperText('Shown on the Portfolio page and full screen at the top of the story. A wide (landscape) photo looks best. Without it the first photo is used.')->columnSpanFull(),
                FileUpload::make('reference_path')->label('Design reference image (for you only, not shown on the website)')->image()->disk('public')->directory('gallery/reference')->visibility('public')
                    ->acceptedFileTypes(\App\Support\Media::imageTypes())->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())->columnSpanFull(),
                Toggle::make('is_published')->label('Published')->default(true)->inline(false),
            ]),
            Section::make('More details')->columns(2)->collapsed(fn (string $operation) => $operation === 'edit')->schema([
                Select::make('gallery_category_id')->label('Gallery category')->relationship('category', 'name')
                    ->searchable()->preload()->required()->default(fn () => request()->integer('category') ?: \App\Models\GalleryCategory::orderBy('sort_order')->value('id'))
                    ->label('Event type (gallery category)')->helperText('Shown as the event type after the date and place (e.g. Corporate Events). Also used for the Gallery page.'),
                TextInput::make('slug')->label('Web address')->maxLength(220)->helperText('/portfolio/this-part'),
                RichEditor::make('intro')->label('Text about this story (optional)')->fileAttachments(false)->columnSpanFull(),
            ]),
            Section::make('Photos')->visibleOn('create')->schema([
                FileUpload::make('photos')->label('Photos of this story')
                    ->helperText('Select or drop many photos at once. Drag them into order before saving. You can add, remove and rearrange photos later on the edit page.')
                    ->multiple()->reorderable()->appendFiles()->image()->imagePreviewHeight('120')->panelLayout('grid')
                    ->acceptedFileTypes(\App\Support\Media::imageTypes())->maxSize(\App\Support\Media::imageKb())->maxFiles(200)
                    ->disk('public')->directory('gallery')->visibility('public'),
            ]),
            Section::make('SEO')->collapsed()->schema([
                TextInput::make('meta_title')->maxLength(160),
                Textarea::make('meta_description')->rows(2)->maxLength(320),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover')->label('')->getStateUsing(fn (GalleryEvent $r) => $r->coverUrl())->square()->size(56),
                TextColumn::make('title')->searchable(['title', 'bride_name', 'groom_name'])->weight('bold')->description(fn (GalleryEvent $r) => collect([$r->location, $r->event_date?->format('d M Y')])->filter()->implode(' · ') ?: null),
                TextColumn::make('event_date')->label('Date')->date('d M Y')->sortable()->placeholder('—'),
                TextColumn::make('images_count')->counts('images')->label('Photos'),
                TextColumn::make('add_photos')->label('Add photos')->getStateUsing(fn () => 'Add photos')->icon('heroicon-o-photo')->color('primary')
                    ->url(fn (GalleryEvent $r) => GalleryImageResource::getUrl('create', ['category' => $r->gallery_category_id, 'event' => $r->id])),
                ToggleColumn::make('is_published')->label('Published'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')->afterReordering(fn () => \App\Services\ContentCache::bump())
            ->filters([SelectFilter::make('gallery_category_id')->label('Gallery category')->relationship('category', 'name')->preload()])
            ->recordActions([
                Action::make('view')->label('View')->icon('heroicon-o-eye')->url(fn (GalleryEvent $r) => url($r->url), shouldOpenInNewTab: true),
                EditAction::make(),
                \Filament\Actions\DeleteAction::make()->requiresConfirmation()
                    ->modalDescription('The photos stay in their gallery; only this portfolio page is removed.'),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()->requiresConfirmation()
                ->modalDescription('The photos stay in their gallery; only the event pages are removed.')])]);
    }

    public static function getRelations(): array
    {
        return [ImagesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGalleryEvents::route('/'),
            'create' => CreateGalleryEvent::route('/create'),
            'edit' => EditGalleryEvent::route('/{record}/edit'),
        ];
    }
}
