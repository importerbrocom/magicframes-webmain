<?php

namespace App\Filament\Resources\GalleryImages\Tables;

use App\Models\GalleryImage;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class GalleryImagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('thumb')->label('')->getStateUsing(fn (GalleryImage $r) => $r->thumb_url)->square()->size(64),
                TextColumn::make('title')->searchable()->placeholder('—')->limit(40),
                TextColumn::make('category.name')->label('Category')->sortable()->badge(),
                TextColumn::make('event.title')->label('Event')->placeholder('—')->limit(30)->toggleable(),
                ToggleColumn::make('is_featured')->label('Featured'),
                ToggleColumn::make('is_published')->label('Published'),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')->afterReordering(fn () => \App\Services\ContentCache::bump())
            ->description('Drag the rows to change the order of photos inside a gallery (pick a category in the filter first). Featured photos have their own order under Featured photos.')
            ->filters([
                SelectFilter::make('gallery_category_id')->label('Category')->relationship('category', 'name')->preload(),
                SelectFilter::make('gallery_event_id')->label('Portfolio event')->relationship('event', 'title')->preload(),
                TernaryFilter::make('is_featured')->label('Featured'),
                TernaryFilter::make('is_published')->label('Published'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')->label('Publish')->icon('heroicon-o-eye')
                        ->action(fn (Collection $records) => $records->each->update(['is_published' => true]))->deselectRecordsAfterCompletion(),
                    BulkAction::make('unpublish')->label('Unpublish')->icon('heroicon-o-eye-slash')
                        ->action(fn (Collection $records) => $records->each->update(['is_published' => false]))->deselectRecordsAfterCompletion(),
                    BulkAction::make('first')->label('Move to first position')->icon('heroicon-o-arrow-up-circle')
                        ->action(function (Collection $records) {
                            // selected photos go first in their gallery (in their current order), the rest follow
                            foreach ($records->groupBy('gallery_category_id') as $catId => $chosen) {
                                $rest = GalleryImage::where('gallery_category_id', $catId)->whereNotIn('id', $chosen->pluck('id'))->orderBy('sort_order')->orderBy('id')->pluck('id');
                                $n = 0;
                                foreach ($chosen->sortBy(['sort_order', 'id'])->pluck('id')->concat($rest) as $id) {
                                    GalleryImage::whereKey($id)->update(['sort_order' => ++$n]);
                                }
                            }
                            \App\Services\ContentCache::bump();
                        })->deselectRecordsAfterCompletion(),
                    BulkAction::make('feature')->label('Mark featured')->icon('heroicon-o-star')
                        ->action(fn (Collection $records) => $records->each->update(['is_featured' => true]))->deselectRecordsAfterCompletion(),
                    BulkAction::make('story')->label('Put in a portfolio event')->icon('heroicon-o-book-open')
                        ->schema([\Filament\Forms\Components\Select::make('gallery_event_id')->label('Portfolio event')->searchable()->required()
                            ->options(fn () => \App\Models\GalleryEvent::with('category')->orderBy('gallery_category_id')->orderBy('sort_order')->get()
                                ->mapWithKeys(fn ($e) => [$e->id => $e->category->name.' › '.$e->title]))])
                        ->action(fn (Collection $records, array $data) => $records->each->update(['gallery_event_id' => $data['gallery_event_id']]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('unstory')->label('Take out of its event')->icon('heroicon-o-x-mark')
                        ->action(fn (Collection $records) => $records->each->update(['gallery_event_id' => null]))->deselectRecordsAfterCompletion(),
                    BulkAction::make('move')->label('Move to category')->icon('heroicon-o-arrow-right-circle')
                        ->schema([\Filament\Forms\Components\Select::make('gallery_category_id')->label('Category')
                            ->options(\App\Models\GalleryCategory::orderBy('name')->pluck('name', 'id'))->required()])
                        ->action(fn (Collection $records, array $data) => $records->each->update(['gallery_category_id' => $data['gallery_category_id']]))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make()->requiresConfirmation(),
                ]),
            ]);
    }
}
