<?php

namespace App\Filament\Resources\FeaturedVideos;

use App\Filament\Resources\FeaturedVideos\Pages\ListFeaturedVideos;
use App\Filament\Resources\Videos\VideoResource;
use App\Models\Video;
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
 * "Featured Videos" (own admin tab): the films picked for the home page "Featured Videos" block, in their own order.
 * Separate from the films' "Featured" toggle (home "Featured Films") and from the Films page.
 */
class FeaturedVideoResource extends Resource
{
    protected static ?string $model = Video::class;

    protected static ?string $slug = 'featured-videos';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static string|\UnitEnum|null $navigationGroup = 'Films';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Featured Videos';

    protected static ?string $modelLabel = 'featured video';

    protected static ?string $pluralModelLabel = 'Featured Videos';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('in_featured_videos', true);
    }

    public static function canCreate(): bool
    {
        return false;   // videos are added with the "Add videos" button (picked from Videos)
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('position')->label('#')->rowIndex(),
                ImageColumn::make('thumb')->label('')->getStateUsing(fn (Video $r) => $r->thumbnail_url)->width(96)->height(54),
                TextColumn::make('title')->limit(50)->searchable(),
                TextColumn::make('category.name')->label('Category')->badge()->placeholder('—'),
                TextColumn::make('is_published')->label('Shown')->formatStateUsing(fn ($s) => $s ? 'Yes' : 'Hidden')->badge()
                    ->color(fn ($s) => $s ? 'success' : 'gray'),
            ])
            ->defaultSort('featured_videos_sort')
            ->reorderable('featured_videos_sort')->afterReordering(fn () => \App\Services\ContentCache::bump())
            ->paginated([50, 100, 'all'])
            ->emptyStateHeading('No featured videos yet')
            ->emptyStateDescription('Press "Add videos" to choose the films for the home page Featured Videos block.')
            ->recordActions([
                Action::make('top')->label('Move to first')->icon('heroicon-o-arrow-up-circle')->action(fn (Video $r) => self::moveToTop($r)),
                Action::make('edit')->label('Edit video')->icon('heroicon-o-pencil-square')->url(fn (Video $r) => VideoResource::getUrl('edit', ['record' => $r])),
                Action::make('remove')->label('Remove')->icon('heroicon-o-x-mark')->color('danger')
                    ->requiresConfirmation()->modalDescription('The video stays on the Films page; it is only taken off the home page Featured Videos block.')
                    ->action(fn (Video $r) => self::remove(collect([$r]))),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('remove')->label('Remove from Featured Videos')->icon('heroicon-o-x-mark')->requiresConfirmation()
                        ->action(fn (Collection $records) => self::remove($records))->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    /** Add videos at the end of the list, in the order picked. */
    public static function add(array $ids): int
    {
        $next = (int) Video::where('in_featured_videos', true)->max('featured_videos_sort');
        $n = 0;
        foreach (Video::whereIn('id', $ids)->where('in_featured_videos', false)->get()->sortBy(fn ($v) => array_search($v->id, $ids)) as $v) {
            $v->update(['in_featured_videos' => true, 'featured_videos_sort' => ++$next]);
            $n++;
        }
        \App\Services\ContentCache::bump();

        return $n;
    }

    public static function remove($records): void
    {
        $records->each->update(['in_featured_videos' => false, 'featured_videos_sort' => 0]);
        \App\Services\ContentCache::bump();
    }

    /** Put one video first and renumber the rest 2, 3, 4… in their current order. */
    public static function moveToTop(Video $video): void
    {
        $ids = Video::where('in_featured_videos', true)->whereKeyNot($video->id)->orderBy('featured_videos_sort')->orderBy('id')->pluck('id');
        $video->update(['featured_videos_sort' => 1]);
        foreach ($ids as $i => $id) {
            Video::whereKey($id)->update(['featured_videos_sort' => $i + 2]);
        }
        \App\Services\ContentCache::bump();
    }

    public static function getPages(): array
    {
        return ['index' => ListFeaturedVideos::route('/')];
    }
}
