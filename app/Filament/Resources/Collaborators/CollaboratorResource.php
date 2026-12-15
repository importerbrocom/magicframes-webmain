<?php

namespace App\Filament\Resources\Collaborators;

use App\Filament\Resources\Collaborators\Pages\ManageCollaborators;
use App\Models\Collaborator;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Collaborator / partner logos for the home page "Collaborators" block (drag to set the order). */
class CollaboratorResource extends Resource
{
    protected static ?string $model = Collaborator::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static string|\UnitEnum|null $navigationGroup = 'Homepage';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Collaborators';

    protected static ?string $modelLabel = 'collaborator logo';

    protected static ?string $pluralModelLabel = 'Collaborators';

    /** Logos: PNG (transparent background looks best), JPG, WebP or AVIF. */
    public const TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/avif'];

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            FileUpload::make('logo_path')->label('Logo')->image()->required()->disk('public')->directory('collaborators')->visibility('public')
                ->acceptedFileTypes(self::TYPES)->maxSize(5120)->imagePreviewHeight('100')
                ->helperText('PNG with a transparent background looks best. About 400×200 px is plenty.')->columnSpanFull(),
            TextInput::make('name')->label('Company name')->maxLength(120)->helperText('Used as the logo description (not shown).'),
            TextInput::make('url')->label('Link (optional)')->url()->maxLength(255)->placeholder('https://…'),
            Toggle::make('is_published')->label('Shown')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('logo_path')->label('Logo')->disk('public')->height(48)->width(120)->extraImgAttributes(['style' => 'object-fit:contain']),
                TextColumn::make('name')->label('Company')->placeholder('—')->searchable(),
                TextColumn::make('url')->label('Link')->placeholder('—')->limit(40),
                ToggleColumn::make('is_published')->label('Shown'),
            ])
            ->defaultSort('sort_order')->reorderable('sort_order')->afterReordering(fn () => \App\Services\ContentCache::bump())
            ->paginated([50, 100, 'all'])
            ->emptyStateHeading('No logos yet')->emptyStateDescription('Press "Upload logos" to add several at once.')
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()->requiresConfirmation()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCollaborators::route('/')];
    }
}
