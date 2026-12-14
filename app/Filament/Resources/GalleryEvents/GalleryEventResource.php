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

    protected static ?string $navigationLabel = 'Portfolio events';

    protected static ?string $modelLabel = 'event';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                Select::make('gallery_category_id')->label('Function (gallery category)')->relationship('category', 'name')
                    ->searchable()->preload()->required()->default(fn () => request()->integer('category') ?: null)
                    ->helperText('e.g. Wedding, Engagement, Birthday. Add more in Gallery > Categories.'),
                TextInput::make('title')->required()->maxLength(200)->live(onBlur: true)
                    ->placeholder('e.g. Anu & Rahul | Kochi')
                    ->afterStateUpdated(fn (string $operation, ?string $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('slug')->label('Web address')->maxLength(220)->helperText('/portfolio/{function}/this-part'),
                TextInput::make('location')->maxLength(160)->placeholder('e.g. Kochi'),
                DatePicker::make('event_date')->label('Date')->native(false),
                Toggle::make('is_published')->label('Published')->default(true)->inline(false),
                FileUpload::make('cover_path')->label('Cover photo (optional)')->image()->disk('public')->directory('gallery/events')->visibility('public')
                    ->acceptedFileTypes(\App\Support\Media::imageTypes())->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())
                    ->helperText('Shown on the list and at the top of the event page. Without it the first photo is used.')->columnSpanFull(),
                RichEditor::make('intro')->label('Text about this event (optional)')->fileAttachments(false)->columnSpanFull(),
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
                TextColumn::make('title')->searchable()->weight('bold')->description(fn (GalleryEvent $r) => collect([$r->location, $r->event_date?->format('d M Y')])->filter()->implode(' · ') ?: null),
                TextColumn::make('category.name')->label('Function')->badge()->sortable(),
                TextColumn::make('images_count')->counts('images')->label('Photos'),
                ToggleColumn::make('is_published')->label('Published'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')->afterReordering(fn () => \App\Services\ContentCache::bump())
            ->filters([SelectFilter::make('gallery_category_id')->label('Function')->relationship('category', 'name')->preload()])
            ->recordActions([
                Action::make('photos')->label('Add photos')->icon('heroicon-o-photo')
                    ->url(fn (GalleryEvent $r) => GalleryImageResource::getUrl('create', ['category' => $r->gallery_category_id, 'event' => $r->id])),
                Action::make('view')->label('View')->icon('heroicon-o-eye')->url(fn (GalleryEvent $r) => url($r->url), shouldOpenInNewTab: true),
                EditAction::make(),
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
