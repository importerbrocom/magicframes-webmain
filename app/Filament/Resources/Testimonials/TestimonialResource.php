<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Models\Testimonial;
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

class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            \Filament\Schemas\Components\Text::make('From Google: the name, stars and text come from Google and cannot be changed here. You can switch it on or off and change its position.')
                ->visible(fn (?Testimonial $record) => $record?->isGoogle())->columnSpanFull(),
            TextInput::make('client_name')->required()->maxLength(120)->disabled(fn (?Testimonial $record) => (bool) $record?->isGoogle()),
            TextInput::make('client_role')->label('Role / event')->maxLength(120)->placeholder('e.g. Bride')->disabled(fn (?Testimonial $record) => (bool) $record?->isGoogle()),
            Select::make('rating')->disabled(fn (?Testimonial $record) => (bool) $record?->isGoogle())->options([5 => '★★★★★ (5)', 4 => '★★★★☆ (4)', 3 => '★★★☆☆ (3)', 2 => '★★☆☆☆ (2)', 1 => '★☆☆☆☆ (1)'])->default(5)->required()->native(false),
            FileUpload::make('photo_path')->label('Client photograph')->hidden(fn (?Testimonial $record) => (bool) $record?->isGoogle())->image()->avatar()->disk('public')->directory('testimonials')->visibility('public')
                ->acceptedFileTypes(\App\Support\Media::imageTypes())->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint()),
            FileUpload::make('feature_photo_path')->label('Photo for the Testimonials page (optional)')->image()->disk('public')->directory('testimonials/photos')->visibility('public')
                ->acceptedFileTypes(\App\Support\Media::imageTypes())->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())
                ->helperText('A photo of this couple / event, shown large next to their words (portrait photos look best). Works for Google reviews too.')->columnSpanFull(),
            Textarea::make('body')->label('Testimonial')->required()->rows(5)->maxLength(4000)->columnSpanFull()->disabled(fn (?Testimonial $record) => (bool) $record?->isGoogle())
                ->helperText('Only publish genuine client feedback.'),
            TextInput::make('sort_order')->label('Position (1 = shown first)')->numeric()->default(0)->minValue(0),
            Toggle::make('is_published')->label('Published')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')->label('#')->sortable(),
                ImageColumn::make('photo')->label('')->circular()->getStateUsing(fn (Testimonial $r) => $r->photo_url),
                TextColumn::make('client_name')->searchable(),
                TextColumn::make('source')->label('From')->badge()
                    ->formatStateUsing(fn ($state) => $state === Testimonial::SOURCE_GOOGLE ? 'Google' : 'Added by hand')
                    ->color(fn ($state) => $state === Testimonial::SOURCE_GOOGLE ? 'info' : 'gray'),
                TextColumn::make('client_role')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('rating')->formatStateUsing(fn ($state) => str_repeat('★', (int) $state)),
                TextColumn::make('body')->limit(60),
                ToggleColumn::make('is_published')->label('Published'),
            ])
            ->defaultSort('sort_order')->reorderable('sort_order')->afterReordering(fn () => \App\Services\ContentCache::bump())
            ->filters([\Filament\Tables\Filters\SelectFilter::make('source')->label('From')->options([Testimonial::SOURCE_GOOGLE => 'Google', Testimonial::SOURCE_MANUAL => 'Added by hand'])])
            ->reorderRecordsTriggerAction(fn ($action, bool $isReordering) => $action->label($isReordering ? 'Done ordering' : 'Change order')->button())
            ->recordActions([
                \Filament\Actions\Action::make('up')->label('')->icon('heroicon-o-chevron-up')->tooltip('Move up')->color('gray')
                    ->action(fn (Testimonial $r) => self::move($r, -1)),
                \Filament\Actions\Action::make('down')->label('')->icon('heroicon-o-chevron-down')->tooltip('Move down')->color('gray')
                    ->action(fn (Testimonial $r) => self::move($r, 1)),
                \Filament\Actions\Action::make('view_google')->label('On Google')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Testimonial $r) => $r->review_url)->openUrlInNewTab()->visible(fn (Testimonial $r) => $r->isGoogle() && $r->review_url),
                EditAction::make(),
                DeleteAction::make()->modalDescription(fn (Testimonial $r) => $r->isGoogle() ? 'A deleted Google review can come back with the next daily update. To keep it off the website, switch "Published" off instead.' : null),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()->requiresConfirmation()])]);
    }

    /** Swap with the neighbour above (-1) or below (+1); positions are renumbered 1, 2, 3… */
    public static function move(Testimonial $record, int $step): void
    {
        $list = Testimonial::orderBy('sort_order')->orderBy('id')->get()->values();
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
        return ['index' => ManageTestimonials::route('/')];
    }
}
