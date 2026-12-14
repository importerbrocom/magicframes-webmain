<?php

namespace App\Filament\Resources\GalleryImages\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class GalleryImageForm
{
    public const MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/jxl'];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                Select::make('gallery_category_id')
                    ->label('Gallery category')
                    ->relationship('category', 'name')
                    ->searchable()->preload()->required()
                    ->default(fn () => request()->integer('category') ?: null)
                    ->createOptionForm([
                        TextInput::make('name')->required()->maxLength(120),
                    ])
                    ->createOptionUsing(fn (array $data) => \App\Models\GalleryCategory::create($data)->getKey())
                    ->live(),
                Select::make('gallery_event_id')->label('Portfolio event (optional)')->native(false)->searchable()
                    ->placeholder('— not part of an event —')
                    ->options(fn (\Filament\Schemas\Components\Utilities\Get $get) => \App\Models\GalleryEvent::where('gallery_category_id', $get('gallery_category_id'))
                        ->orderBy('sort_order')->orderByDesc('id')->pluck('title', 'id'))
                    ->default(fn () => request()->integer('event') ?: null)
                    ->helperText('The wedding / event these photos belong to (Gallery > Portfolio entries). Its page shows only its own photos.'),

                // Create: select many files at once (preview before publishing).
                FileUpload::make('uploads')
                    ->label('Images')
                    ->helperText('Select or drop many images at once (JPG, PNG, WebP, AVIF or JPEG XL; up to 200 per upload, large files are fine). Drag the pictures to put them in order before saving: that is the order on the website. You can rearrange again later in the Images list.')
                    ->multiple()->reorderable()->appendFiles()
                    ->image()->imagePreviewHeight('140')->panelLayout('grid')
                    ->acceptedFileTypes(self::MIMES)->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())->maxFiles(200)
                    ->disk('public')->directory('gallery')->visibility('public')
                    ->required()->visibleOn('create')->columnSpanFull(),

                // Edit: replace the existing file.
                FileUpload::make('path')
                    ->label('Image (upload a new file to replace)')
                    ->image()->imagePreviewHeight('220')
                    ->acceptedFileTypes(self::MIMES)->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())
                    ->disk('public')->directory('gallery')->visibility('public')
                    ->required()->visibleOn('edit')->columnSpanFull(),

                TextInput::make('title')->maxLength(160)
                    ->helperText(fn ($operation) => $operation === 'create'
                        ? 'Shown as the caption in the lightbox. When you upload several images, this title is used for all of them (tick the box below to number them) - you can change each one later.'
                        : 'Shown as the caption in the lightbox.'),
                TextInput::make('alt_text')->label('Alt text (accessibility / SEO)')->maxLength(200)
                    ->helperText('Short description of the picture for Google and screen readers. Leave empty to use the title.'),
                Toggle::make('number_titles')->label('Number the titles (Title 1, Title 2, Title 3…)')->inline(false)
                    ->visibleOn('create')->dehydrated()->columnSpanFull(),
                Textarea::make('description')->label('Description / caption')->rows(3)->maxLength(1000)->columnSpanFull(),

                Toggle::make('is_featured')->label('Featured')->inline(false)->visibleOn('edit'),
                Select::make('feature_mode')->label('Featured photos (home page & Portfolio page)')->native(false)->visibleOn('create')->dehydrated()
                    ->options(['none' => 'None of these photos', 'first' => 'Automatically: the first photo', 'all' => 'All of these photos'])
                    ->default(fn () => request()->boolean('featured') ? 'all' : 'none')->selectablePlaceholder(false)
                    ->helperText('Featured photos have their own order: Gallery > Featured photos.'),
                Toggle::make('set_cover')->label('Use the first photo as the category cover image')->inline(false)->visibleOn('create')->dehydrated()
                    ->helperText('Without a cover image, a category automatically shows its first photo.'),
                Toggle::make('is_published')->label('Published')->default(true)->inline(false),
            ]),
        ]);
    }
}
