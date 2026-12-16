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

/** Website > Testimonials: hand-written client testimonials for the Testimonials page (text on the left, photo on the right). */
class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Testimonials';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('client_name')->label('Client name')->required()->maxLength(120),
            TextInput::make('client_role')->label('Role / event')->maxLength(120)->placeholder('e.g. Bride'),
            Select::make('rating')->options([5 => '★★★★★ (5)', 4 => '★★★★☆ (4)', 3 => '★★★☆☆ (3)', 2 => '★★☆☆☆ (2)', 1 => '★☆☆☆☆ (1)'])->default(5)->required()->native(false),
            TextInput::make('sort_order')->label('Position (1 = shown first)')->numeric()->default(0)->minValue(0),
            FileUpload::make('photo_path')->label('Client photograph')->image()->disk('public')->directory('testimonials/photos')->visibility('public')
                ->acceptedFileTypes(\App\Support\Media::imageTypes())->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())
                ->helperText('Shown on the right of this testimonial (portrait photos look best).')->columnSpanFull(),
            Textarea::make('body')->label('Testimonial description')->required()->rows(6)->maxLength(4000)->columnSpanFull(),
            Toggle::make('is_published')->label('Published')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')->label('#')->sortable(),
                ImageColumn::make('photo')->label('')->getStateUsing(fn (Testimonial $r) => $r->photo_url),
                TextColumn::make('client_name')->searchable(),
                TextColumn::make('client_role')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('rating')->formatStateUsing(fn ($state) => str_repeat('★', (int) $state)),
                TextColumn::make('body')->limit(60),
                ToggleColumn::make('is_published')->label('Published'),
            ])
            ->defaultSort('sort_order')->reorderable('sort_order')->afterReordering(fn () => \App\Services\ContentCache::bump())
            ->reorderRecordsTriggerAction(fn ($action, bool $isReordering) => $action->label($isReordering ? 'Done ordering' : 'Change order')->button())
            ->recordActions([
                \Filament\Actions\Action::make('up')->label('')->icon('heroicon-o-chevron-up')->tooltip('Move up')->color('gray')
                    ->action(fn (Testimonial $r) => self::move($r, -1)),
                \Filament\Actions\Action::make('down')->label('')->icon('heroicon-o-chevron-down')->tooltip('Move down')->color('gray')
                    ->action(fn (Testimonial $r) => self::move($r, 1)),
                EditAction::make(),
                DeleteAction::make(),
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
