<?php

namespace App\Filament\Resources\BlogPosts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use App\Services\VideoLinkParser;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class BlogPostForm
{
    public static function configure(Schema $schema): Schema
    {
        $img = \App\Support\Media::imageTypes();

        return $schema->components([
            Tabs::make('Post')->columnSpanFull()->tabs([
                Tab::make('Article')->schema([
                    Section::make()->columns(2)->schema([
                        TextInput::make('title')->required()->maxLength(180)->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, ?string $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                        TextInput::make('slug')->required()->maxLength(200)->alphaDash()->unique(ignoreRecord: true)
                            ->helperText('Web address: /blog/your-slug'),
                        TextInput::make('category')->maxLength(80)->placeholder('e.g. Real Weddings')->datalist(fn () => \App\Models\BlogPost::whereNotNull('category')->distinct()->pluck('category')->all()),
                        TextInput::make('author')->maxLength(120),
                        Textarea::make('excerpt')->rows(2)->maxLength(500)->columnSpanFull()
                            ->helperText('Short summary on the blog list. Leave empty to use the start of the article.'),
                        FileUpload::make('cover_path')->label('Cover image (the only picture of the post)')->image()->disk('public')->directory('blog')->visibility('public')
                            ->acceptedFileTypes($img)->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())->columnSpanFull(),
                        TextInput::make('cover_alt')->label('Cover image description (alt text)')->maxLength(200)->columnSpanFull(),
                    ]),
                    Section::make('Article text')->schema([
                        // Pictures go in the cover image and in the lists below; films have their own list.
                        RichEditor::make('content')->hiddenLabel()->required()->fileAttachments(false),
                    ]),
                    Section::make('Images in the article')->description('Each picture has its own description. They are shown below the text, one after another: picture on the left with its description on the right, then description on the left with the picture on the right, and so on.')->schema([
                        Repeater::make('images')->hiddenLabel()->defaultItems(0)->addActionLabel('Add image')
                            ->reorderable()->reorderableWithButtons()->collapsible()->columns(2)
                            ->itemLabel(fn (array $state): ?string => filled($state['description'] ?? null) ? \Illuminate\Support\Str::limit($state['description'], 50) : null)
                            ->schema([
                                FileUpload::make('file')->label('Image')->image()->required()->disk('public')->directory('blog/images')->visibility('public')
                                    ->acceptedFileTypes($img)->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())->columnSpanFull(),
                                Textarea::make('description')->label('Description of this image')->rows(4)->maxLength(2000)->columnSpanFull()
                                    ->helperText('Shown next to the picture. Press Enter twice for a new paragraph.'),
                                TextInput::make('alt')->label('Picture description for screen readers (optional)')->maxLength(200)->columnSpanFull(),
                            ]),
                    ]),
                    Section::make('Films in the article')->description('Each film has its own description and is shown below the images in the same alternating layout. Upload a file or paste a YouTube, Vimeo or Google Drive link.')->schema([
                        Repeater::make('videos')->hiddenLabel()->defaultItems(0)->addActionLabel('Add film')
                            ->reorderable()->reorderableWithButtons()->collapsible()->columns(2)
                            ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                            ->schema([
                                TextInput::make('title')->label('Title (optional)')->maxLength(160),
                                Radio::make('source')->label('Source')->options(['upload' => 'Upload a video file', 'link' => 'YouTube / Vimeo / Google Drive link'])
                                    ->default('upload')->inline()->live()->required(),
                                FileUpload::make('file')->label('Video file')->disk('public')->directory('blog/videos')->visibility('public')
                                    ->acceptedFileTypes(\App\Support\Media::videoTypes())->maxSize(\App\Support\Media::videoKb())
                                    ->hint(\App\Support\Media::hint(\App\Support\Media::videoKb()))
                                    ->helperText('MP4 (H.264 + AAC) plays everywhere, including iPhone and Mac. WebM and MOV also work. It only loads when the reader presses play.')
                                    ->visible(fn (Get $get) => ($get('source') ?? 'upload') === 'upload')
                                    ->required(fn (Get $get) => ($get('source') ?? 'upload') === 'upload')->columnSpanFull(),
                                TextInput::make('url')->label('Video link')->url()->maxLength(500)->columnSpanFull()
                                    ->placeholder('https://www.youtube.com/watch?v=… or https://drive.google.com/file/d/…/view')
                                    ->visible(fn (Get $get) => ($get('source') ?? 'upload') === 'link')
                                    ->required(fn (Get $get) => ($get('source') ?? 'upload') === 'link')
                                    ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                                        if ($value && ! VideoLinkParser::parse($value) && ! VideoLinkParser::driveId($value)) {
                                            $fail('Please enter a valid YouTube, Vimeo or Google Drive video link.');
                                        }
                                    }),
                                FileUpload::make('poster')->label('Poster picture (optional)')->image()->disk('public')->directory('blog/videos/posters')->visibility('public')
                                    ->acceptedFileTypes($img)->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())
                                    ->helperText('Shown before an uploaded video plays.')
                                    ->visible(fn (Get $get) => ($get('source') ?? 'upload') === 'upload')->columnSpanFull(),
                                Textarea::make('description')->label('Description of this film')->rows(4)->maxLength(2000)->columnSpanFull()
                                    ->helperText('Shown next to the film. Press Enter twice for a new paragraph.'),
                            ]),
                    ]),
                ]),
                Tab::make('Publishing')->schema([
                    Section::make()->columns(2)->schema([
                        Toggle::make('is_published')->label('Published')->inline(false)
                            ->helperText('Off = draft, not visible on the website.'),
                        DateTimePicker::make('published_at')->label('Publish date')->native(false)
                            ->helperText('Leave empty to publish immediately. A future date schedules the post (it appears within about 15 minutes of that time).'),
                    ]),
                ]),
                Tab::make('SEO')->schema([
                    Group::make()->relationship('seo')->columns(1)->schema([
                        TextInput::make('meta_title')->maxLength(70)->helperText('Leave empty to use the post title.'),
                        Textarea::make('meta_description')->rows(3)->maxLength(320),
                        FileUpload::make('og_image_path')->label('Social sharing image')->image()->disk('public')->directory('seo')->visibility('public')
                            ->acceptedFileTypes($img)->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())->helperText('Defaults to the cover image.'),
                        Toggle::make('noindex')->label('Hide from search engines'),
                    ]),
                ]),
            ]),
        ]);
    }
}
