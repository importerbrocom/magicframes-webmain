<?php

namespace App\Filament\Resources\GoogleReviews;

use App\Filament\Resources\GoogleReviews\Pages\ManageGoogleReviews;
use App\Models\GoogleReview;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Website > Google Reviews: the reviews in the home page block. Managed separately from Testimonials. */
class GoogleReviewResource extends Resource
{
    protected static ?string $model = GoogleReview::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Google Reviews';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            \Filament\Schemas\Components\Text::make('Reviews from Google are updated automatically. You can change the photo, the platform, the position and whether it is shown.')
                ->visible(fn (?GoogleReview $record) => $record?->isGoogle())->columnSpanFull(),
            TextInput::make('client_name')->label('Client name')->required()->maxLength(120)->disabled(fn (?GoogleReview $record) => (bool) $record?->isGoogle()),
            TextInput::make('platform')->label('Review source / platform')->required()->maxLength(60)->default('Google')->placeholder('e.g. Google, Facebook, WeddingWire'),
            Select::make('rating')->disabled(fn (?GoogleReview $record) => (bool) $record?->isGoogle())->options([5 => '★★★★★ (5)', 4 => '★★★★☆ (4)', 3 => '★★★☆☆ (3)', 2 => '★★☆☆☆ (2)', 1 => '★☆☆☆☆ (1)'])->default(5)->required()->native(false),
            TextInput::make('sort_order')->label('Position (1 = shown first)')->numeric()->default(0)->minValue(0),
            FileUpload::make('photo_path')->label('Client photo')->image()->avatar()->disk('public')->directory('google-reviews')->visibility('public')
                ->acceptedFileTypes(\App\Support\Media::imageTypes())->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint()),
            Textarea::make('body')->label('Review description')->required()->rows(5)->maxLength(4000)->columnSpanFull()->disabled(fn (?GoogleReview $record) => (bool) $record?->isGoogle()),
            Toggle::make('is_published')->label('Published')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')->label('#')->sortable(),
                ImageColumn::make('photo')->label('')->circular()->getStateUsing(fn (GoogleReview $r) => $r->photo_url),
                TextColumn::make('client_name')->searchable(),
                TextColumn::make('platform')->badge()->color('info'),
                TextColumn::make('rating')->formatStateUsing(fn ($state) => str_repeat('★', (int) $state)),
                TextColumn::make('body')->limit(60),
                ToggleColumn::make('is_published')->label('Published'),
            ])
            ->defaultSort('sort_order')->reorderable('sort_order')->afterReordering(fn () => \App\Services\ContentCache::bump())
            ->reorderRecordsTriggerAction(fn ($action, bool $isReordering) => $action->label($isReordering ? 'Done ordering' : 'Change order')->button())
            ->recordActions([
                \Filament\Actions\Action::make('up')->label('')->icon('heroicon-o-chevron-up')->tooltip('Move up')->color('gray')
                    ->action(fn (GoogleReview $r) => self::move($r, -1)),
                \Filament\Actions\Action::make('down')->label('')->icon('heroicon-o-chevron-down')->tooltip('Move down')->color('gray')
                    ->action(fn (GoogleReview $r) => self::move($r, 1)),
                \Filament\Actions\Action::make('view_google')->label('On Google')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (GoogleReview $r) => $r->review_url)->openUrlInNewTab()->visible(fn (GoogleReview $r) => $r->isGoogle() && $r->review_url),
                EditAction::make(),
                DeleteAction::make()->modalDescription(fn (GoogleReview $r) => $r->isGoogle() ? 'A deleted Google review can come back with the next daily update. To keep it off the website, switch "Published" off instead.' : null),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()->requiresConfirmation()])]);
    }

    /** Swap with the neighbour above (-1) or below (+1); positions are renumbered 1, 2, 3… */
    public static function move(GoogleReview $record, int $step): void
    {
        $list = GoogleReview::orderBy('sort_order')->orderBy('id')->get()->values();
        $i = $list->search(fn ($t) => $t->id === $record->id);
        $j = $i + $step;
        if ($i === false || $j < 0 || $j >= $list->count()) {
            return;
        }
        $items = $list->all();
        [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
        foreach ($items as $pos => $t) {
            if ($t->sort_order !== $pos + 1) {
                $t->update(['sort_order' => $pos + 1]);
            }
        }
    }

    public static function getPages(): array
    {
        return ['index' => ManageGoogleReviews::route('/')];
    }
}
