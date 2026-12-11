<?php

namespace App\Filament\Resources\FeaturedPhotos;

use App\Filament\Resources\FeaturedPhotos\Pages\ListFeaturedPhotos;
use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Models\GalleryImage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Resources\Resource;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The Featured photos (home page Portfolio block and the Portfolio page), in their own order:
 * drag to rearrange, separate from the order inside each gallery.
 */
class FeaturedPhotoResource extends Resource
{
    protected static ?string $model = GalleryImage::class;

    protected static ?string $slug = 'featured-photos';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';

    protected static string|\UnitEnum|null $navigationGroup = 'Gallery';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Featured photos';

    protected static ?string $modelLabel = 'featured photo';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('is_featured', true);
    }

    public static function canCreate(): bool
    {
        return false;   // new featured photos are uploaded through Gallery > Images (see the header button)
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('position')->label('#')->rowIndex(),
                ImageColumn::make('thumb')->label('')->getStateUsing(fn (GalleryImage $r) => $r->thumb_url)->square()->size(64),
                TextColumn::make('title')->placeholder('—')->limit(40),
                TextColumn::make('category.name')->label('Category')->badge(),
                TextColumn::make('is_published')->label('Shown')->formatStateUsing(fn ($s) => $s ? 'Yes' : 'Hidden')->badge()
                    ->color(fn ($s) => $s ? 'success' : 'gray'),
            ])
            ->defaultSort('featured_sort')
            ->reorderable('featured_sort')->afterReordering(fn () => \App\Services\ContentCache::bump())
            ->paginated([50, 100, 'all'])
            ->recordActions([
                Action::make('top')->label('Move to first')->icon('heroicon-o-arrow-up-circle')->action(fn (GalleryImage $r) => self::moveToTop($r)),
                Action::make('edit')->label('Edit')->icon('heroicon-o-pencil-square')->url(fn (GalleryImage $r) => GalleryImageResource::getUrl('edit', ['record' => $r])),
                Action::make('unfeature')->label('Remove from featured')->icon('heroicon-o-x-mark')->color('danger')
                    ->requiresConfirmation()->modalDescription('The photo stays in its gallery; it is only taken off the home page / Portfolio page.')
                    ->action(fn (GalleryImage $r) => $r->update(['is_featured' => false, 'featured_sort' => 0])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('unfeature')->label('Remove from featured')->icon('heroicon-o-x-mark')->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['is_featured' => false, 'featured_sort' => 0]))->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    /** Put one photo first and renumber the rest 2, 3, 4… in their current order. */
    public static function moveToTop(GalleryImage $photo): void
    {
        $ids = GalleryImage::where('is_featured', true)->whereKeyNot($photo->id)->orderBy('featured_sort')->orderBy('id')->pluck('id');
        $photo->update(['featured_sort' => 1]);
        foreach ($ids as $i => $id) {
            GalleryImage::whereKey($id)->update(['featured_sort' => $i + 2]);
        }
        \App\Services\ContentCache::bump();
    }

    public static function getPages(): array
    {
        return ['index' => ListFeaturedPhotos::route('/')];
    }
}
