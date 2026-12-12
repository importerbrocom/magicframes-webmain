<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\GoogleReviews;
use App\Services\InstagramFeed;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

class SiteSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Site settings';

    protected static ?string $title = 'Site settings';

    protected static ?string $slug = 'site-settings';

    public const KEYS = [
        'site.name', 'site.tagline', 'site.effects', 'gallery.shuffle', 'videos.shuffle', 'footer.about', 'footer.copyright',
        'contact.phone', 'contact.whatsapp', 'contact.email', 'contact.address', 'contact.hours', 'contact.map_embed_url',
        'instagram.limit', 'instagram.account_id', 'google.maps_url', 'google.min_stars', 'google.show_manual', 'social.instagram', 'social.facebook', 'social.youtube', 'social.pinterest',
        'seo.default_description', 'seo.default_og_image',
    ];

    protected static function permission(): string
    {
        return 'manage settings';
    }

    protected function fields(): array
    {
        return [
            Section::make('Studio')->columns(2)->schema([
                TextInput::make('site.name')->label('Studio name')->required()->maxLength(80),
                TextInput::make('site.tagline')->maxLength(160),
                Select::make('site.effects')->label('Decorative motion effects')->native(false)
                    ->options(['1' => 'On (recommended)', '0' => 'Off'])->selectablePlaceholder(false)
                    ->helperText('Golden sparkles, photo reveals, tilt and hover effects. Visitors who prefer reduced motion never see them. Switch off for the simplest, fastest pages.'),
                Textarea::make('footer.about')->label('Footer description')->rows(2)->maxLength(300)->columnSpanFull(),
                TextInput::make('footer.copyright')->label('Footer copyright text')->maxLength(160)->helperText('The © and year are added automatically.'),
            ]),
            Section::make('Order of photos and videos')->columns(2)->schema([
                Select::make('gallery.shuffle')->label('Gallery photos')->native(false)->selectablePlaceholder(false)
                    ->options(['1' => 'Shuffle automatically (changes every hour)', '0' => 'Keep the order I set (drag in Gallery > Images)'])
                    ->helperText('Applies to the Gallery page and every gallery category, Engagement included. Featured photos always keep their own order (Gallery > Featured photos).'),
                Select::make('videos.shuffle')->label('Videos')->native(false)->selectablePlaceholder(false)
                    ->options(['1' => 'Shuffle automatically (changes every hour)', '0' => 'Keep the order I set (drag in Videos)'])
                    ->helperText('Applies to the Videos page and its categories. Featured videos on the home page keep their order.'),
            ]),
            Section::make('Contact details')->description('Shown in the footer and on the Contact page. Leave a field empty to hide it.')->columns(2)->schema([
                TextInput::make('contact.phone')->tel()->maxLength(40),
                TextInput::make('contact.whatsapp')->label('WhatsApp number')->tel()->maxLength(40)->helperText('International format, e.g. +91…'),
                TextInput::make('contact.email')->email()->maxLength(120),
                TextInput::make('contact.hours')->label('Opening hours')->maxLength(120),
                Textarea::make('contact.address')->rows(2)->maxLength(300)->columnSpanFull(),
                Textarea::make('contact.map_embed_url')->label('Google Maps location')->rows(2)->maxLength(3000)
                    ->helperText('Paste the Google Maps link of the studio (open the place in Google Maps and copy the address bar, or Share → Copy link). The "Embed a map" code also works. The map and the clickable address are made from it automatically.')
                    ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                        if (filled($value) && ! \App\Support\MapLink::parse($value)['embed']) {
                            $fail('This does not look like a Google Maps link. Open the studio in Google Maps and copy the address from the browser bar.');
                        }
                    })->columnSpanFull(),
            ]),
            Section::make('Social media')->columns(2)->schema([
                TextInput::make('social.instagram')->url()->maxLength(255),
                TextInput::make('social.facebook')->url()->maxLength(255),
                TextInput::make('social.youtube')->url()->maxLength(255),
                TextInput::make('social.pinterest')->url()->maxLength(255),
            ]),
            Section::make('Instagram feed (latest posts on the home page)')->columns(2)->collapsed(fn () => ! app(InstagramFeed::class)->token())->schema([
                TextInput::make('instagram_token')->label('Instagram access token')->password()->revealable()->maxLength(600)->dehydrated()
                    ->placeholder(fn () => app(InstagramFeed::class)->token() ? '•••••••• saved - paste a new token only to replace it' : 'Paste the token here')
                    ->helperText(fn () => app(InstagramFeed::class)->token()
                        ? (app(InstagramFeed::class)->lastError() ? 'Connected, but the last update failed: '.app(InstagramFeed::class)->lastError() : 'Connected. New posts are picked up automatically about every hour.')
                        : 'Not connected yet. How to get the token: see "Instagram feed" in docs/ADMIN-GUIDE.md (Meta developer app > Instagram API with Instagram Login > Generate token). The Instagram account must be a Professional (Business or Creator) account.')
                    ->columnSpanFull(),
                TextInput::make('instagram.account_id')->label('Instagram account ID (only for Meta "Unified login" tokens)')
                    ->maxLength(30)->rule('nullable')->rule('regex:/^\d{5,30}$/')->placeholder('e.g. 17841405012112577')
                    ->helperText('The long number shown under your Instagram account name in the Meta app (Generate access tokens). Leave empty for normal Instagram Login tokens.')
                    ->columnSpanFull(),
                Select::make('instagram.limit')->label('Number of posts to show (4 per swipe)')->native(false)->selectablePlaceholder(false)
                    ->options(['4' => '4 (no swipe)', '8' => '8 (2 swipes)', '12' => '12 (3 swipes)', '16' => '16 (4 swipes)', '20' => '20 (5 swipes)', '24' => '24 (6 swipes)'])
                    ->helperText('Visitors swipe (or drag / use the arrows) to see the next 4 posts.'),
                Toggle::make('instagram_disconnect')->label('Disconnect Instagram (remove the saved token and the feed)')->inline(false),
            ]),
            Section::make('Google reviews (testimonials slider on the home page)')->columns(2)->collapsed(fn () => ! app(GoogleReviews::class)->connected())->schema([
                TextInput::make('google_api_key')->label('Google API key (Places API)')->password()->revealable()->maxLength(200)->dehydrated()
                    ->placeholder(fn () => app(GoogleReviews::class)->connected() ? '•••••••• saved - paste a new key only to replace it' : 'Paste the key here (starts with AIza…)')
                    ->helperText(fn () => app(GoogleReviews::class)->connected()
                        ? (app(GoogleReviews::class)->lastError() ? 'Connected, but the last update failed: '.app(GoogleReviews::class)->lastError() : 'Connected. New Google reviews are picked up automatically once a day.')
                        : 'Not connected yet. How to get the key: see "Google reviews" in docs/ADMIN-GUIDE.md (Google Cloud > enable "Places API (New)" > create an API key).')
                    ->columnSpanFull(),
                TextInput::make('google.maps_url')->label('Google Maps link of the business')->url()->maxLength(1000)->columnSpanFull()
                    ->helperText('Used to find the business on Google. Change it only if the business moves to a different Google listing.'),
                Select::make('google.min_stars')->label('Show new reviews automatically from')->native(false)->selectablePlaceholder(false)
                    ->options(['5' => '★★★★★ 5 stars only', '4' => '★★★★ 4 stars and up', '3' => '★★★ 3 stars and up', '1' => 'All reviews'])
                    ->helperText('Lower-rated reviews still appear in Website > Testimonials, switched off, so you can decide.'),
                Toggle::make('google.show_manual')->label('Also show testimonials added by hand')->inline(false)
                    ->helperText('Off: only Google reviews are shown once Google is connected.'),
                Toggle::make('google_disconnect')->label('Disconnect Google reviews (remove the key and the Google reviews)')->inline(false),
            ]),
            Section::make('Default SEO')->collapsed()->schema([
                Textarea::make('seo.default_description')->rows(2)->maxLength(320)->label('Default meta description'),
                FileUpload::make('seo.default_og_image')->label('Default social sharing image')->image()->disk('public')->directory('seo')->visibility('public')->maxSize(\App\Support\Media::imageKb())->hint(\App\Support\Media::imageHint())
                    ->acceptedFileTypes(\App\Support\Media::imageTypes()),
            ]),
        ];
    }

    protected function load(): array
    {
        $values = Setting::allValues();
        $out = [];
        foreach (self::KEYS as $key) {
            data_set($out, $key, $values[$key] ?? null);
        }
        data_set($out, 'instagram.limit', (string) max(4, min(24, (int) (4 * ceil(((int) ($values['instagram.limit'] ?? 12)) / 4)))));
        data_set($out, 'google.min_stars', $values['google.min_stars'] ?? '4');
        data_set($out, 'google.show_manual', ($values['google.show_manual'] ?? '0') === '1');
        data_set($out, 'site.effects', ($values['site.effects'] ?? null) === '0' ? '0' : '1');
        data_set($out, 'gallery.shuffle', ($values['gallery.shuffle'] ?? null) === '0' ? '0' : '1');
        data_set($out, 'videos.shuffle', ($values['videos.shuffle'] ?? null) === '0' ? '0' : '1');

        return $out;
    }

    protected function store(array $data): void
    {
        $flat = [];
        foreach (self::KEYS as $key) {
            $flat[$key] = data_get($data, $key);
        }
        $flat['google.show_manual'] = ! empty($flat['google.show_manual']) ? '1' : '0';
        // Map: any Google Maps link -> embed address; the pasted link also becomes the clickable studio address.
        $map = \App\Support\MapLink::parse($flat['contact.map_embed_url'] ?? null);
        $flat['contact.map_embed_url'] = $map['embed'];
        if ($map['link']) {
            $flat['google.maps_url'] = $map['link'];
            data_set($this->data, 'google.maps_url', $map['link']);
        }
        data_set($this->data, 'contact.map_embed_url', $map['embed']);
        $old = Setting::get('seo.default_og_image');
        if ($old && $old !== ($flat['seo.default_og_image'] ?? null)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($old);
        }
        Setting::setMany($flat);

        // Instagram: the token is stored encrypted and never shown again
        $feed = app(InstagramFeed::class);
        if (! empty($data['instagram_disconnect'])) {
            $feed->saveToken(null);
            $this->data['instagram_disconnect'] = false;
            $this->data['instagram_token'] = null;
            Notification::make()->title('Instagram disconnected')->success()->send();
        } elseif (filled($data['instagram_token'] ?? null)) {
            $feed->saveToken($data['instagram_token']);
            $r = $feed->sync();
            $this->data['instagram_token'] = null;
            Notification::make()->title($r['ok'] ? 'Instagram connected' : 'Token saved, but Instagram refused it')->body($r['message'])->{$r['ok'] ? 'success' : 'danger'}()->send();
        } elseif ($feed->token()) {
            // Saving again (e.g. after changing the account ID) retries the feed straight away
            $r = $feed->sync();
            Notification::make()->title($r['ok'] ? 'Instagram feed updated' : 'Instagram feed could not be updated')->body($r['message'])->{$r['ok'] ? 'success' : 'danger'}()->send();
        }

        // Google reviews: the key is stored encrypted and never shown again
        $google = app(GoogleReviews::class);
        if (! empty($data['google_disconnect'])) {
            $google->saveApiKey(null);
            \App\Models\Testimonial::where('source', \App\Models\Testimonial::SOURCE_GOOGLE)->get()->each->delete();
            $this->data['google_disconnect'] = false;
            $this->data['google_api_key'] = null;
            Notification::make()->title('Google reviews disconnected')->success()->send();
        } elseif (filled($data['google_api_key'] ?? null)) {
            $google->saveApiKey($data['google_api_key']);
            Setting::setMany(['google.place_id' => null]);   // look the business up again with the (new) key
            $r = $google->sync();
            $this->data['google_api_key'] = null;
            Notification::make()->title($r['ok'] ? 'Google reviews connected' : 'Key saved, but Google refused it')->body($r['message'])->{$r['ok'] ? 'success' : 'danger'}()->send();
        }
    }
}
