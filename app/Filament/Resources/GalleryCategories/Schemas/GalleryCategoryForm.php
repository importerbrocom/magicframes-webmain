<?php

namespace App\Filament\Resources\GalleryCategories\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class GalleryCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Category')->columns(2)->schema([
                TextInput::make('name')
                    ->required()->maxLength(120)->live(onBlur: true)
                    ->afterStateUpdated(fn (string $operation, ?string $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                TextInput::make('slug')
                    ->required()->maxLength(140)->alphaDash()
                    ->dehydrateStateUsing(fn (?string $state) => Str::slug((string) $state))
                    ->unique(ignoreRecord: true)
                    ->helperText('Used in the website URL, e.g. /gallery/wedding-photography'),
                Textarea::make('description')->rows(3)->maxLength(1000)->columnSpanFull(),
                FileUpload::make('cover_path')
                    ->label('Cover image')->image()->disk('public')->directory('gallery/covers')
                    ->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())->acceptedFileTypes(\App\Support\Media::imageTypes())
                    ->helperText('Only the cover (one picture). All the photos of this gallery are listed below under "Photos".')
                    ->columnSpanFull(),
                // Edit page: a clear pointer to the full photo list (the cover field holds one picture only).
                \Filament\Schemas\Components\Text::make(fn ($record) => new \Illuminate\Support\HtmlString(
                    '<a href="#gallery-photos" style="display:inline-flex;align-items:center;gap:.4rem;padding:.55rem .9rem;border-radius:8px;background:#C9A24A;color:#fff;font-weight:600">'
                    .'All '.$record->images()->count().' photos of this gallery: see and manage them below ↓</a>'))
                    ->visible(fn ($record) => $record !== null)->columnSpanFull(),
                TextInput::make('sort_order')->numeric()->default(0)->minValue(0)->helperText('Lower numbers appear first. You can also drag rows in the list.'),
                Toggle::make('is_published')->label('Published')->default(true)->inline(false),
            ]),
            Section::make('SEO')->collapsed()->columns(1)->schema([
                TextInput::make('meta_title')->maxLength(70),
                Textarea::make('meta_description')->rows(2)->maxLength(320),
            ]),
        ]);
    }
}
