<?php

namespace App\Filament\Resources\TextModels;

use App\Filament\Resources\TextModels\Pages\ManageTextModels;
use App\Models\TextModel;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Content of the "Text Models" page (own list, separate from Testimonials and Google Reviews). */
class TextModelResource extends Resource
{
    protected static ?string $model = TextModel::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Text Models';

    protected static ?string $modelLabel = 'text model';

    protected static ?string $pluralModelLabel = 'Text Models';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('title')->label('Heading (optional)')->maxLength(160)->columnSpanFull(),
            Textarea::make('body')->label('Text')->required()->rows(8)->maxLength(8000)->columnSpanFull()
                ->helperText('Press Enter twice to start a new paragraph.'),
            FileUpload::make('image_path')->label('Picture')->image()->disk('public')->directory('text-models')->visibility('public')
                ->acceptedFileTypes(\App\Support\Media::imageTypes())->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())
                ->helperText('Shown on the opposite side of the text. Without a picture the text is shown on its own.')->columnSpanFull(),
            TextInput::make('image_alt')->label('Picture description (alt text)')->maxLength(200),
            Toggle::make('is_published')->label('Published')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')->label('')->disk('public')->square()->size(56),
                TextColumn::make('title')->placeholder('—')->searchable(),
                TextColumn::make('body')->label('Text')->limit(70),
                ToggleColumn::make('is_published')->label('Published'),
            ])
            ->defaultSort('sort_order')->reorderable('sort_order')->afterReordering(fn () => \App\Services\ContentCache::bump())
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()->requiresConfirmation()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTextModels::route('/')];
    }
}
