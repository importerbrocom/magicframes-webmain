---
inclusion: always
---

# Magic Frames website: project rules

Kerala wedding and engagement photography studio site (magicframes.co.in). Live test copy: https://magicweb.nokkoo.in

## Stack (decided: keep it)
- One Laravel 13 app: Filament 5 admin at `/admin`, public pages as Blade views + plain JavaScript. No React, no separate backend, no build step.
- The client asked about switching to React for speed. Advice given: stay on Blade (server-rendered HTML is faster for a portfolio and better for SEO). Improve speed with a performance pass instead (image sizes, self-hosted fonts, trimmed icons, Cloudflare caching, deferred effects). Do not start a React rewrite unless the client explicitly asks after that advice.
- PHP 8.3 on the host. `composer.json` keeps `config.platform.php = 8.3.0`; never commit a lock file resolved for a higher PHP.
- MySQL/MariaDB in production, SQLite in tests. Spatie permission roles: `super-admin`, `editor`, `enquiry-handler`.

## Where things live
- Backend: `app/Models`, `app/Http/Controllers/{Web,Api/V1}`, `app/Filament` (admin), `app/Services` (SiteData, ImageProcessor/ImageResizer, InstagramFeed, VideoLinkParser, DemoContent), `app/Console/Commands` (`images:hd`, `instagram:sync`, `demo:install|remove`, `site:backup`), `routes/`, `database/migrations/`.
- Frontend: `resources/views/` (Blade), `public/css/`, `public/js/`, `public/images`, `public/fonts`. Uploads: `storage/app/public/` (served at `/storage`).
- Page content blocks (`PageSection::TYPES`): text, image_text, image, video, cta, team (team members stored as JSON in `items`). Rendered in `resources/views/partials/blocks.blade.php`.
- Home page blocks: `HomeSection::DEFAULTS` is the single list of keys/labels/default visibility (used by the seeder and "Restore deleted sections"). The Portfolio block ("Captured Moments / Our Portfolio", photos, "View All Galleries") was removed and then restored at the client's request; it is visible again.
- Portfolio = Stories only (latest client request, Dec 2026; replaces the earlier category split/slideshow layouts, which were removed: `stories-category.blade.php`; `portfolio-split.js` was brought back for the slideshow). `/portfolio` (`StoryController@index`, `portfolio.blade.php`, latest client reference) = no visible heading (h1 is `sr-only`, no "Our Work"): `.pf-split` with a sticky photo slideshow on the left (`js/portfolio-split.js`; each story's cover + up to 2 photos, max 24 slides, caption = story title; pointing at a story shows its slides) and every story on the right as a staggered masonry (`.pf-masonry` > two `ul.pf-masonry__col`, stories alternate by index; `li.pf-cat` > `.pf-entry`): all photos the same width, heights vary via inline `aspect-ratio` from a fixed pattern (4/5, 3/4, 2/3, 5/6, ...), the second column starts lower (`padding-top`), and under each photo sits "date / category" (date `M j, Y`) then the title. Ordered by admin drag order then date. Phones: slideshow on top, stories below. `/portfolio/{slug}` = story page (`story-show.blade.php`): `.story-hero` cover fills the screen (full width × 100vh/100svh, `object-fit:cover`, no margins; sits under the fixed header like the home hero), date + title over it, then intro, the story's photos full width (`partials/story-rows`), "More Stories" (3 cards). No category pages: `/portfolio/{category}` and old `/portfolio/{category}/{story}` 301-redirect. Story slugs are unique across all stories (migration `2026_12_24_000000_story_slugs_unique_everywhere.php`). Admin "Portfolio stories": Story title, Story date, Groom name, Bride name, Story cover image, Published; "More details" holds the Gallery category (still required, only for the Gallery page), location, web address, text. Photos uploaded with a story keep `gallery_category_id`.
- Services have their own pages at `/services/{slug}` (tabs: details, photos, videos, FAQ, SEO).
- Home sections admin has a Delete button (with confirmation) and "Restore deleted sections" (re-creates missing blocks empty and switched off). Recommend switching "Visible" off over deleting, because deleting removes the block's text and pictures.
- To bring back or remove a live home block, ship a data migration (e.g. `2026_11_26_000000_restore_home_portfolio_block.php`) so the client only runs `migrate --force`.

## Design (keep the original look)
- Colours: cream `#f7f3ee`, ink `#2b2622`, rose `#c99a86`, admin gold `#C9A24A`. Fonts: Cormorant Garamond, Jost, Great Vibes (site); Inter (admin).
- `public/css/style.css` is the original theme. **Do not edit it.** Put new site CSS in `public/css/enhancements.css`, effects in `public/css/fx.css`, admin CSS in `public/css/admin-typography.css`.
- JS: `public/js/main.js` (header, hero slider, video sound, HD YouTube thumbs), `site.js`, `media.js` (gallery, lightbox, video player), `fx.js` (motion effects; does nothing for reduced-motion visitors).
- No custom mouse cursor (client request): the `#cursor` / `#cursorFollow` elements were removed from `layouts/app.blade.php`; the JS for them is inert without those elements. Do not add them back.
- Contact/enquiry form (`partials/enquiry-form.blade.php`, `public/js/site.js`): no e-mail field (column nullable), phone required, message optional (column nullable). Visitors add any number of events (max `EnquiryController::MAX_EVENTS` = 20) with Add Event / Delete; each has a type from `config('enquiry.event_types')` or their own name via Customize → Save → Edit / Remove, plus date and place. Stored in `enquiries.events` (JSON); the first event is also copied to `event_type` / `event_date` for the admin list and filters. Do not use an HTML `pattern` on the phone input (Chrome's v-flag rejects it); the server validates the format.
- Mobile first: check phone (390 px), tablet and desktop. Nothing may overlap the floating WhatsApp, enquiry and back-to-top buttons.
- Inner pages: gap under the page banner is 28 px desktop / 18 px phone; the Contact page uses 80 px / 48 px. Ask before changing these again.

## Content rules
- **Never invent business content** (phone numbers, prices, testimonials, awards, addresses). Use labelled samples only, through the demo installer.
- Every admin-editable text and image goes through the admin; every upload field shows `->hint('Max file size: … MB')`.
- Admin repeaters (page blocks, team members, service lists) use `->reorderable()->reorderableWithButtons()` so items can be moved with ▲/▼ as well as dragged.
- Images: gallery variants are `ImageProcessor::WIDTHS` (640/1280/2048/2560) at `ImageProcessor::QUALITY` 90. Other images use `img_url($url, $width)` (2560 desktop, 1280 phone for banners and slides). Never upscale.
- Videos are served as uploaded (no re-encoding). Recommend 1080p MP4 (H.264 + AAC). Hero video limit 100 MB.

## Instagram feed
- `App\Services\InstagramFeed`. Supports Instagram Login tokens (`IGAA…`, graph.instagram.com/me) and Meta Unified login / system-user tokens (`EAA…`, needs `instagram.account_id`; tries graph.facebook.com and graph.instagram.com, Graph API `v23.0`). Token stored encrypted in settings; posts and pictures cached locally.
- The live site is connected with a Unified login token for account `magicframes.co.in` (ID 17841405012112577). Never ask the client to paste a token into chat. Recommend the minimum permission (`instagram_basic`).

- Home "On Instagram" block is a one-row carousel (`[data-carousel]` in `home/sections/social.blade.php`, JS in `site.js`): 4 visible on computers, 3 on phones (<=700px); ← / → arrows sit left and right of the row and move one full row; no counter, line or hint (client request); *Number of posts to show* = 4..24 in steps of 4; the sync fetches 24 posts.

## Google reviews (testimonials slider)
- `App\Services\GoogleReviews` (Places API (New), key stored encrypted in settings, daily `reviews:sync` at 04:30). Reviews are stored in the `testimonials` table (`source = google`, `external_id`, author fields, `last_seen_at`); `Testimonial::forWebsite()` decides what the site shows (Google only, unless "show manual" is on).
- Google returns max 5 reviews per call and its terms allow caching 30 days: keep the 30-day removal and the Google attribution/links. Admin order uses `sort_order` with the ▲/▼ buttons.
- Never ask the client to paste the API key in chat. The Maps link supplied by the client is saved as `google.maps_url`.
- Status: built and pushed (commit 77ac63b) but NOT yet connected on the live site; the client still has to create the Google Cloud project, enable billing, enable Places API (New) and paste the key in Site settings > Google reviews. Until then the testimonials section shows the old hand-written ones.
- Cost facts given to the client (from Google's pricing page, re-check before repeating): reviews are billed as "Place Details Enterprise + Atmosphere" with 1,000 free requests/month; the daily sync uses ~30. Visitors never call Google (reviews are stored in our database). A budget alert only emails; the real cap is the Places API (New) daily quota (suggest 10/day). The key must be restricted to Places API (New) with Application restriction "None" (server-side calls; a website/referrer restriction would break it).
- Client alternatives discussed: free widget services (e.g. Elfsight free = 1 widget, 200 views/month, branded; not in the admin list) or copying reviews by hand into Testimonials. Offered but not chosen: add a Google-link field and "Google review" label for hand-added reviews.

## Data safety (very important; the client has lost content before)
- `php artisan demo:install --force` **deletes the previous sample records first**, including the client's edits to them. `php artisan demo:remove` deletes all sample content. Never suggest either without a clear warning, and never as a fix for something unrelated.
- Never suggest `migrate:fresh`, `db:wipe` or deleting storage on the live server.
- Before any change that deletes records or files, tell the client to back up first (cPanel > phpMyAdmin Export, and zip `storage/app/public`). `site:backup` currently fails on the host (mysqldump access denied).
- Data migrations that change live content must only touch the old default values (see `2026_11_25_000000_hide_home_portfolio_heading.php`).
- Prefer `git revert` over history rewrites. Never force-push.

## Workflow (sandbox)
- Repo: `importerbrocom/magicframes-webmain`. Working branch: `feature/motion-effects` (PR #17). Stages 3 onward reach `main` through PR #5.
- Working copy: `/projects/sandbox/mf-fresh` (the older `/projects/sandbox/magicframes-webmain` copy has a damaged git object store; do not use it).
- PHP for tests: static PHP 8.4 "bulk" build (has gd + intl + sqlite) at `/projects/sandbox/.phplibs/bin/php`, Composer at `/projects/sandbox/.phplibs/bin/composer`. If they are missing, download `https://dl.static-php.dev/static-php-cli/bulk/php-8.4.15-cli-linux-x86_64.tar.gz` and `composer.phar` again.
- Tests: `export PATH=/projects/sandbox/.phplibs/bin:$PATH && php artisan test` (strip colours with `sed 's/\x1b\[[0-9;]*m//g'`). The whole suite must pass before every push (119 tests at last count); add a feature test for each new behaviour.
- New database columns use a new migration (never edit an old one). Tell the client when `migrate --force` is needed.
- Update `docs/ADMIN-GUIDE.md` (plain language, for the studio) when admin behaviour changes.

## Server (cPanel, user `uddjzwrz`)
- Project `/home/uddjzwrz/magicweb`, document root `magicweb/public` (`public_html` is not used). PHP `/opt/cpanel/ea-php83/root/usr/bin/php`. Behind Cloudflare (SSL "Full", `TRUSTED_PROXIES=*`).
- Standard update the client runs:
  ```
  cd ~/magicweb
  git checkout feature/motion-effects
  git pull
  /opt/cpanel/ea-php83/root/usr/bin/php artisan migrate --force      # only when there is a new migration
  /opt/cpanel/ea-php83/root/usr/bin/php artisan optimize:clear
  /opt/cpanel/ea-php83/root/usr/bin/php artisan optimize
  ```
  Then Cloudflare > Purge Everything and Ctrl+F5. After image-size changes, also run `php artisan images:hd`.
- Recommended cron (not yet confirmed set up): `* * * * * cd ~/magicweb && /opt/cpanel/ea-php83/root/usr/bin/php artisan schedule:run >> /dev/null 2>&1` (hourly Instagram sync, backups).
- Backup tag of a known-good version: `backup-632e6bd-service-pages`.

## Dec 2026 updates
- Uploads: limits/types in `config/media.php` via `App\Support\Media` (images 100 MB incl. AVIF, videos 2 GB); `public/.user.ini` raises PHP limits. Cloudflare (free/pro) still caps one request at 100 MB.
- Blog: cover image is the only picture (RichEditor attachments off); `blog_posts.videos` repeater (upload or YouTube/Vimeo/Drive link) rendered inline under the article (`BlogPost::videoList()`).
- Blog filters: All, Wedding, Engagement, then the other categories A-Z (client changed this twice; latest wins).
- Small map (`partials/map.blade.php`, 720x300) only at the bottom of About (removed from Contact at the client's request); the studio address itself is the link (no separate "Open in Google Maps" text) to `google.maps_url` (or a Maps search for the address).
- Header default background is cream (migration switched `solid` -> `cream`).

- Home `cta` block ("Get in Touch band (bottom)", same markup as the About page cta block) sits last above the footer; added by migration 2026_12_14_000000 for existing sites.
- Service page CTA: Open Gallery (opens the service photos in the lightbox, or the gallery category with the same name) / Open Videos (plays the first service video, or the video category with the same name) / Enquire now.
- Shuffle across all categories (Gallery page "All", Videos page "All") uses `Shuffle::spread`: no two items of one category side by side. Services list page ends (above the footer) with a "Gallery & Films" heading + Open Gallery (/gallery) / Open Videos (/videos); no Enquire now there.
- Shuffle: `App\Support\Shuffle` (hourly seed, `?seed=` keeps Load more consistent), on by default; Site settings > Order of photos and videos (`gallery.shuffle`, `videos.shuffle`). Featured photos/videos are never shuffled.
- Featured photos have their own order: `gallery_images.featured_sort`, admin Gallery > Featured photos (drag, Move to first). Bulk upload (up to 200) can feature none / the first / all and copy the first photo as category cover.
- Every reorderable admin table bumps ContentCache after reordering (Filament reorder bypasses model events).
- Blade compiles `@context` even inside strings: JSON-LD uses "\x40context".

- Related photos: on /gallery and /portfolio (`data-related`) a photo links to `/gallery/{its category}?photo={id}` (no lightbox there). The category page shows that photo first (highlighted `is-selected`), opens it in the lightbox (arrows browse the whole collection) and excludes it from Load more (`exclude` API param). Inside a category page photos still open in the lightbox.

- Site settings > Contact details > "Google Maps location" (`contact.map_embed_url`) accepts any Google Maps place link, maps.app.goo.gl share link (followed server-side), embed code or embed URL; `App\Support\MapLink` turns it into an embed (`maps.google.com/maps?q=lat,lng (Name)&output=embed`, exact !3d/!4d pin) and the pasted link becomes `google.maps_url` (clickable studio address).

- Gallery category edit page has a "Photos" relation manager (`GalleryCategories/RelationManagers/ImagesRelationManager`): grid of all photos (all on one page, count in the tab badge + heading), drag reorder (`sort_order`), view / edit / delete one, bulk delete / feature / hide / show, Upload more.

- JPEG XL: `image/jxl` accepted on every image upload; a global `FileUpload::configureUsing` (AppServiceProvider) converts .jxl to JPEG q95 right after upload via `App\Support\JpegXl` (Imagick with JXL, or djxl/magick/vips CLI); without a converter the .jxl is kept as uploaded.

- Header (Dec 2026): ~25% lower (90px desktop, logo 82px). Menu items can be dropdowns (`navigation_menus.parent_id`; parent link "#"), rendered `.nav__drop` (hover/click, `main.js`) and grouped in the phone menu. Live menu: About, Portfolio, Films | Discover (Blog, Testimonials, Learn More), Services, Contact; Home only hidden.
- /films = the videos page (same as /videos). New system pages: /testimonials (template `testimonials`: all `Testimonial::forWebsite()`, words left + optional `feature_photo_path` right) and /learn-more (template `learn_more`: page blocks of type `band` = full-width photo with text; first filled from the services by migration 2026_12_16).
- Team block: photo + name/role/bio side by side, alternating (`team__row--flip`); member field `bio`.
- Home "recent" block ("Discover Our Stories") shows the Portfolio photos (`portfolioItems`) as a gapless `gallery__grid`, each linking to its collection. Instagram grid: no gaps, edge to edge, 12 posts.
- Home Instagram block = 3-column grid (account name from IG `username` or the profile link, album/video badges, Load More reveals the next `instagram.limit` posts, 6..18; fetch `InstagramFeed::FETCH` = 36); sits last before the cta band.

## mPanel server (magicframes.co.in, live since Dec 2026)
- No crontab in the website container. Scheduled jobs run via `GET /cron/run?key=CRON_KEY` (`Web\CronController`, same jobs as `routes/console.php`, cache-locked intervals) opened every 5 min by an external pinger (cron-job.org).

## Other projects (not in this repo)
- Magic Frames CRM is repo `importerbrocom/magicframes` (Laravel + Inertia). Live branch `feat/shared-hosting-deploy` (PRs go there, never `main`), live at `magic.nokkoo.in` on the old cPanel server (`~/magic.nokkoo.in`, deploy: `git pull origin feat/shared-hosting-deploy && ./deploy-shared.sh`, which runs migrations).
- Contact form -> CRM lead: website `App\Services\CrmLeads` POSTs each enquiry (after the response) to `CRM_LEADS_URL` (`/integrations/website/leads`) with `X-Website-Token: CRM_LEADS_TOKEN` (= CRM `WEBSITE_LEAD_TOKEN`). Result stored on the enquiry (`crm_lead_id`, `crm_synced_at`, `crm_error`, `crm_attempts`); `crm:push` retries every 10 min (needs the cron); admin bulk action "Send to CRM (Leads)" for old ones. CRM side: `WebsiteLeadController`, idempotent on `leads.website_enquiry_id`.
- `album-magicframes` and `selectpic-magicframes` are separate Laravel + React apps.

## Talking to the client
- The client writes short messages, often with screenshots, in simple English. Reply in simple words with copy-paste commands, and say exactly which admin menu to open.
- When a request can be read in more than one way, especially "delete/remove the last update", confirm which commit or feature is meant before changing anything.
- The client sometimes reverses a request (e.g. removed the home Portfolio block, then asked for it back). Prefer reversible changes (switch off, keep data) over deleting, so a later "bring it back" is easy.
- Films (Dec 2026): the video form defaults to "Upload a video file"; the thumbnail field is hidden for uploads (shown only for YouTube/Vimeo, optional). Cards of uploaded films (`partials/video-media.blade.php`, also built in `media.js`) show the `<video>` itself (`#t=0.5`, `muted playsinline loop preload="metadata"`, never `auto`); `js/video-preview.js` plays it silently on hover (desktop, not reduced motion). Formats: MP4 (H.264/AAC best), WebM, MOV, M4V; max `media.max_video_kb` (2 GB); HEVC .mov may not play in Chrome/Firefox on Windows.
- Home "Services list" block (`service_list`, migration `2026_12_23_000000_add_home_service_list_block.php`, right after the hero): heading "Services", big serif names, the first one large and bold across the block, the rest smaller at one shared size (`js/fit-lines.js`, 560px block, 340px on phones) = the Learn More page's section headings (each `/learn-more#{slug}`; band sections carry that id), "View More" oval button. The old gallery-name marquee under the hero shows only while this block is switched off (client: do not remove permanently). The client said they will send the final service names; they are edited on the Learn More page.
- Home "Featured Films" (`home/sections/videos.blade.php`, client reference = the "Discover Our Stories" photo grid): the films grid sits outside `.container`, edge to edge with no side margins, 3 columns of square (1:1) films with a 4px gap (2 columns ≤900px, 1 ≤560px); title + category sit over the bottom of each film on a dark fade. Hover/click effect copies the "Discover Our Stories" photos (dark veil, 1.12 zoom, thin white ring play button shown only on hover, viewfinder corners; `fx.js` adds corners to `.home-videos` tiles that hold a `<video>`). CSS is scoped to `.home-videos`, so the `/videos` page cards are unchanged.- Films page (`/videos`, `/films`, `videos.blade.php`, client reference Dec 2026; an earlier full-screen 'Vidflow' stage was reverted at the client's request): taller centred banner (`page-banner--films`, 72vh, 440–760px; script label "In Motion", big "Films", crumbs; no play triangle, client), then `.vgrid--films` almost edge to edge (8px side padding, 8px gaps): 24-column grid repeating rows of 3 equal films (span 8, 15.6vw tall) then 2 films narrow + wide (span 9 + 15, 19vw tall); uneven endings fill the row. Each film shows "▶ title" (serif) and "— category —" over a bottom fade; no play circle. No category buttons (`?category=` links still filter on the server). Phones: one column, 16:10.
- Films page banner video: `pages.banner_video_path` (migration `2026_12_25_000000_add_banner_video_to_pages.php`), admin field "Banner video" shown only for the `videos` template; `partials/banner` renders `<video class="page-banner__video" autoplay muted loop playsinline>` (muted loop). Or `pages.banner_video_link` (migration `2026_12_26`, "Banner video: YouTube link", validated by `VideoLinkParser::parse`, YouTube/Vimeo via `heroEmbed`) renders `.page-banner__embedbox > iframe.page-banner__embed` sized to cover with container units; the link wins over the upload. The Films page has no banner image (field hidden for the `videos` template; `videos.blade.php` passes `image_url => null`). Old upload file is deleted when replaced/removed.
- Featured Films (client, Dec 2026; was "Featured Videos"): admin tab Films > Featured Films (`FeaturedVideoResource`, slug `featured-videos`) = every film with `is_featured` on, ordered by `featured_videos_sort` (Add films / drag / Move to first / Remove = Featured off). `Video::saving` puts a newly featured film last and keeps `in_featured_videos` = `is_featured`. Home "Featured Films" block (`videos`) shows this list in this order. The mosaic copy `featured_videos` ("Featured Films (mosaic layout)") shows the same list and is off by default (migration `2026_12_28` merged the lists and switched it off).
- Home hero: no dots; previous arrow on the left edge, next arrow on the right edge, vertically centred (`.hero__arrow--prev/--next`; on desktop the right one sits just left of the enquiry tab), only with 2+ slides; swipe left/right on touch (`main.js`).
- Blogs page: no categories at all (no filter buttons, no category in the card meta; `?category=` ignored); only the search box, right-aligned.
- Admin sidebar (client): groups in order Gallery, Films, Header & Menus, Enquiries, Homepage, Website, Administration (`AdminPanelProvider::navigationGroups`). The old "Videos" group/list is called "Films" (Categories, Films, Featured Films); labels "film" / "film category".
- Gallery (client, Dec 2026): `/gallery` shows no category boxes/names/filters and no layout switch, only photos in `.masonry.masonry--assorted` (dense CSS grid, 4/3/2 columns, a repeating 12-photo pattern of big 2×2, tall 1×2 and wide 2×1 tiles; load more continues the pattern). A photo opens its gallery `/gallery/{cat}?photo=ID` (that photo first in the lightbox; closing shows the gallery). Each gallery page uses the same assorted layout, crumbs Home / Gallery / name. `?category=` still filters on the server. "Discover Our Stories" stays only on the home page.
- Blogs page (client reference): `.blog-list` — search on the right, 3 rounded white cards with a soft shadow (2 ≤900px, 1 ≤600px), 5:2 photo, date in rose capitals, serif title, 2-line excerpt, "Read More →"; shorter banner (`.page-blog .page-banner`).
- Films banner on phones: fills the whole screen (100svh); YouTube iframe needs `max-width:none` (a global max-width:100% rule clamped it to the screen width = black bars) and is sized to cover with cq units (vw/vh fallbacks).
- Portfolio stories place (client): `gallery_events.location` is the admin field "Event location / Place" in the Story section; event type = the story's gallery category. Portfolio card meta = "Date / Place / Event type" (empty parts skipped, `cards()['place']`); story hero = date, place, event type on three lines, all `.story-hero__date` (same style), then the title.
- Home "Collaborators" logos (client): `Collaborator` model (name, logo_path, url, sort_order, is_published; files cleaned up), admin Homepage > Collaborators (`CollaboratorResource`, permission `manage homepage`; "Upload logos" bulk upload names each from its file, "Add one logo", edit/delete, drag order). Home block `partners` (`home/sections/partners.blade.php`, migration `2026_12_29_000000_create_collaborators.php`, placed right before `cta`, i.e. after Instagram): light warm-grey band, 6 logos per row (4 ≤900px, 3 ≤560px), each in the same box, optional link opens in a new tab; hidden when there are no logos.
- Home hero effect (client): the old golden bokeh/glitter and warm-brown top shade are gone; the hero uses exactly the Films banner effect (`fx.js` Particles = faint white twinkling motes, one mode for hero, `.page-banner`, `.quote`) and the same neutral shade `rgba(43,38,34,.35)` (`fx.css` `.hero__slide::before`, also on video slides).
- "Discover Our Stories" (home `recent`): "View Our Gallery" outline button right under the 6 photos → `/gallery` (label/address = the block's button fields in Home sections).
- Studio location (client): migration `2026_12_30_000000_set_studio_google_maps_location.php` sets the Magic Frames Google Maps place (pin 9.9909578,76.31729) as `contact.map_embed_url` (via `MapLink::parse`) and `google.maps_url` (resets `google.place_id`), only when the site already has contact details. About page "Studio Location": larger map (max 1100px, 320–460px tall, rounded, soft shadow), address line, "Get Directions" button.
- About page: only ~3rem (1.5rem + 1.5rem) between the last content block and "Studio Location" (`:has(+ .about-map)`).
- Google Reviews vs Testimonials (client): separate tables. `GoogleReview` (admin Homepage > Google Reviews, `manage testimonials`) feeds the home block `testimonials` (labelled "Google Reviews"; `SiteData` + `GoogleReviews` sync). `Testimonial` only feeds the `/testimonials` page. Migration `2026_12_31_000000_create_google_reviews.php` copies existing testimonials (incl. photos) once.
- Privacy Policy: footer link only (SiteData filters it from other menu locations; migration `2026_12_31_000200`). Admin Pages list has a "View" action (published pages, opens live URL in new tab).
- Blog: `images` JSON (file, description, alt) + videos with `description`; `blog-show` renders alternating `.post-entry` rows (image left/text right, then flipped). Migration `2026_12_31_000300`.
- Services: "Open Films" label; headings "{Service} Films"; photos/films in `.svc-grid` (`data-n`=min(count,3), 3 per row desktop, 2 ≤900px, 1 ≤560px, centred). Collaborators: `--pc-d/-t/-m` columns = min(count, 6/4/3), equal widths.
- Text Models removed completely (migration `2026_12_31_000100_remove_text_models.php` drops the table/page/menu items). Testimonials page (client reference image): per client one `.tm-item` row: quote mark, words (Title Case via CSS), name in serif bold on the left; photo (`feature_photo_path`, 4/5) on the right; taupe `#eeeae7` background; stacks photo-first on phones. Admin Website > Testimonials (name, words, photo); every new entry uses the same layout. Migration `2026_12_31_000400` adds 3 SAMPLE entries ("Sample: …", skipped in tests) to replace/delete.
