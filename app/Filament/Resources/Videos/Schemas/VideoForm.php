<?php

namespace App\Filament\Resources\Videos\Schemas;

use App\Services\VideoLinkParser;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class VideoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Details')->columns(2)->schema([
                TextInput::make('title')->required()->maxLength(160),
                Select::make('video_category_id')->label('Category')
                    ->relationship('category', 'name')->searchable()->preload()
                    ->createOptionForm([TextInput::make('name')->required()->maxLength(120)]),
                Textarea::make('description')->rows(3)->maxLength(2000)->columnSpanFull(),
            ]),
            Section::make('Video source')->columns(1)->schema([
                Radio::make('source_type')->label('Source')->required()->live()->inline()
                    ->options(['upload' => 'Upload a video file', 'youtube' => 'YouTube / Vimeo link'])
                    ->afterStateHydrated(fn ($component, $state) => $component->state($state === 'vimeo' ? 'youtube' : ($state ?: 'upload')))
                    ->default('upload'),
                TextInput::make('video_url')->label('YouTube or Vimeo URL')->url()->maxLength(255)
                    ->placeholder('https://www.youtube.com/watch?v=… or https://vimeo.com/…')
                    ->visible(fn (Get $get) => $get('source_type') !== 'upload')
                    ->required(fn (Get $get) => $get('source_type') !== 'upload')
                    ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                        if ($value && ! VideoLinkParser::parse($value)) {
                            $fail('Please enter a valid YouTube or Vimeo video link.');
                        }
                    }),
                FileUpload::make('video_path')->label('Video file')
                    ->helperText(new \Illuminate\Support\HtmlString(
                        'The video itself is shown on the Films page (no cover image needed).<br>'
                        .'<strong>Formats:</strong> MP4 (.mp4, best: H.264 video + AAC sound, plays on every phone and browser), WebM (.webm), MOV (.mov) and M4V (.m4v).<br>'
                        .'<strong>Tip:</strong> iPhone videos saved as HEVC/H.265 .mov may not play in Chrome or Firefox on Windows; export as MP4 (H.264) to be safe.<br>'
                        .'<strong>Recommended:</strong> 1920×1080 (Full HD) or 3840×2160 (4K), 16:9, 24–30 fps, about 8–20 Mbit/s. '
                        .'<strong>Max size:</strong> '.number_format(\App\Support\Media::videoKb() / 1024).' MB per file. Large files only load when a visitor presses play.'))
                    ->columnSpanFull()
                    ->acceptedFileTypes(\App\Support\Media::videoTypes())
                    ->maxSize(\App\Support\Media::videoKb())->hint(\App\Support\Media::hint(\App\Support\Media::videoKb()))
                    ->disk('public')->directory('videos')->visibility('public')
                    ->visible(fn (Get $get) => $get('source_type') === 'upload')
                    ->required(fn (Get $get) => $get('source_type') === 'upload'),
                FileUpload::make('thumbnail_path')->label('Thumbnail (optional)')
                    ->helperText('Not needed: YouTube and Vimeo pictures are fetched automatically.')
                    ->visible(fn (Get $get) => $get('source_type') !== 'upload')
                    ->image()->imagePreviewHeight('160')
                    ->acceptedFileTypes(\App\Support\Media::imageTypes())->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())
                    ->disk('public')->directory('videos/thumbnails')->visibility('public'),
            ]),
            Section::make('Display')->columns(3)->schema([
                TextInput::make('sort_order')->numeric()->default(0)->minValue(0),
                Toggle::make('is_featured')->label('Featured')->inline(false)->helperText('Shows the film in Featured Films (home page).'),
                Toggle::make('is_published')->label('Published')->default(true)->inline(false),
            ]),
        ]);
    }
}
