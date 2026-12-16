<?php

namespace App\Filament\Resources\Slides;

use App\Filament\Resources\Slides\Pages\ManageSlides;
use App\Models\Slide;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Website > Slides: pictures for the home page slideshow and the bottom slideshow of the Services page. */
class SlideResource extends Resource
{
    protected static ?string $model = Slide::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Slides';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Select::make('placement')->label('Where the slides show')->required()->default(Slide::PLACE_HOME)->native(false)
                ->options([Slide::PLACE_HOME => 'Home page (just above "Our Story")', Slide::PLACE_SERVICES => 'Services page (bottom of the page)']),
            FileUpload::make('image_path')->label('Picture')->image()->disk('public')->directory('slides')->visibility('public')->required()
                ->acceptedFileTypes(\App\Support\Media::imageTypes())->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())
                ->helperText('Wide pictures look best (landscape). Pictures are resized for the website automatically.'),
            TextInput::make('alt')->label('Picture description')->maxLength(200)->helperText('Short description of the picture (for search engines and screen readers).'),
            Toggle::make('is_published')->label('Shown on the website')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')->label('#')->sortable(),
                ImageColumn::make('image')->label('')->getStateUsing(fn (Slide $r) => $r->image_url)->width(120)->height(68),
                TextColumn::make('placement')->label('Shown on')->badge()
                    ->formatStateUsing(fn ($state) => $state === Slide::PLACE_HOME ? 'Home page' : 'Services page'),
                TextColumn::make('alt')->label('Description')->limit(40),
                ToggleColumn::make('is_published')->label('Shown'),
            ])
            ->defaultSort('sort_order')->reorderable('sort_order')->afterReordering(fn () => \App\Services\ContentCache::bump())
            ->reorderRecordsTriggerAction(fn ($action, bool $isReordering) => $action->label($isReordering ? 'Done ordering' : 'Change order')->button())
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()->requiresConfirmation()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSlides::route('/')];
    }
}
