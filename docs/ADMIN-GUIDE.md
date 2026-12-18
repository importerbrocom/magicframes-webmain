# Admin guide — for the studio team

Sign in at **`/admin`**. Everything visitors see is controlled from here; changes appear on the website within seconds.

## First 30 minutes
1. **Change your password**: click your name (top right) → *Profile*.
2. **Site settings** (Website → Site settings): studio name, footer text, phone, WhatsApp, e-mail (enquiry alerts go here), address, opening hours, Google Maps link, Instagram / Facebook / YouTube / Pinterest links, default SEO description.
3. **Header settings** (Header & Menus): logo, sticky on/off, background (white / cream / transparent over banner), call-to-action button text and link, floating enquiry button.
4. **Homepage → Hero slides**: upload large landscape photos (1900 px wide or more) with a headline.
5. **Homepage → Home sections**: edit each block (About, Quote, Portfolio…), turn blocks on/off, drag to reorder. Empty blocks never show.
6. **Gallery → Categories**, then **Gallery → Images** (select many photos at once). Mark favourites as *Featured* to show them on the home page.
7. **Videos**: paste a YouTube/Vimeo link or upload a file (add a thumbnail for uploads). Mark *Featured* for the home page.
8. **Website → Pages**: write the *Privacy Policy* and *Terms and Conditions*, then switch *Published* on.
9. **Services**, **Testimonials**, **Statistics**: add only real, accurate information.
10. Send a test enquiry from the Contact page and check **Enquiries**.

## Everyday tasks
| I want to… | Go to |
|---|---|
| Add photos | Gallery → Images → *New* → choose category → select files → *Create* |
| Reorder photos / categories / services | open the list and drag the rows (⋮⋮ handle) |
| Hide something without deleting | switch **Published** off |
| Replace a photo | open it → remove the file → upload the new one → Save |
| Write a blog post | Website → Blog posts → *New* (use *Publish date* to schedule) |
| Change the menu | Header & Menus → Menu items (left / right / mobile only / footer) |
| Add a new page | Website → Pages → *New* (title, banner, content, optional blocks, SEO tab) |
| See what a visitor asked for | Enquiries → open: name, phone (always filled in; e-mail is no longer asked), and every event they listed with its type, date and place. Visitors can add several events and type their own event name with *Customize*. The list shows the first event and "+N more". |
| Check an enquiry reached the CRM | Enquiries: the **CRM** column shows *In CRM* (it is in the CRM's Leads), *Waiting* or *Not sent* (hover for the reason; it retries every 10 minutes). To send older enquiries: tick them → *Bulk actions* → **Send to CRM (Leads)**. |
| Add videos to a blog post | Website → Blog posts → open the post → **Videos in the article** → *Add video*: upload a file (MP4 best) or paste a YouTube / Vimeo / Google Drive link. The cover image is the post's only picture. |
| Upload many photos at once | Gallery → Images → *New*: drop up to 200 photos, drag them into order, choose *Featured photos* (none / the first / all) and optionally *Use the first photo as the category cover image* → *Create* |
| Change the order of photos | Gallery → Images: filter a category, then drag the rows or tick photos → *Move to first position*. Featured photos: Gallery → **Featured photos** (drag, or *Move to first*) |
| Shuffle photos / videos | Website → Site settings → *Order of photos and videos*: shuffle automatically (changes every hour) or keep your own order |
| See and manage all photos of a gallery | Gallery → Categories → *Edit* the category → **Photos** (below the form; the number shows how many): every photo as a grid. Drag to reorder (*Reorder records*), click the pencil to edit one photo, the bin to delete one, or tick several → *Bulk actions* → delete / feature / hide. *Upload more photos* adds new ones. |
| Change the dropdown menu | Header & Menus → Menu items: set *Show inside the dropdown of* (e.g. Discover) on a link to put it in that dropdown |
| Team on the About page | Website → Pages → About → Content blocks → Our team: name, position, photo (landscape looks best) and *About this person* |
| Learn More page | Website → Pages → Learn More → Content blocks: each "Full-width photo with text" block is one band (photo, heading, text, optional link) |
| Photo on the Testimonials page | Website → Testimonials → open one → *Photo for the Testimonials page* |
| Answer an enquiry | Enquiries → open → set status (New → Contacted → In Progress → Completed), add notes; *Export CSV* for a spreadsheet |
| Add a team member | Administration → Users (roles: *super-admin* everything, *editor* all content, *enquiry-handler* enquiries only) |

## Motion effects
The website has gentle motion: golden sparkles on the home banner, photos that reveal as you scroll, viewfinder corners and a "View" cursor on photos, a scrolling band of your gallery names under the banner, cards that tilt under the mouse, and a thin progress line at the top. It is on by default.
* Switch it **Off** under *Website > Site settings > Decorative motion effects* if you want the simplest, fastest pages. The pages then look exactly as before.
* Visitors who set "reduce motion" on their phone or computer never see any of it, and phones get a lighter version automatically.
* The gallery band shows every gallery that has at least one published photo (needs two or more).

## Good practice
* Photos: JPG/PNG/WebP up to 20 MB each — upload the best quality; the site creates small fast versions automatically.
* Always fill **alt text** (describe the photo) — it helps accessibility and Google.
* Page **SEO tab**: a unique title (under 60 characters) and description (120–160 characters) per page.
* Videos: for long films prefer a YouTube/Vimeo link.
* Never publish testimonials, awards or numbers that are not genuine.
* Enquiries contain personal data — delete old ones you no longer need and mention this in your Privacy Policy.

## Hero video and upload size limits

- **Hero slides can play a video.** In Admin > Homepage > Hero slides, open a slide and add a *Background video* (MP4 with H.264 video + AAC audio, or WebM, max 100 MB; H.265/HEVC phone videos will not play in most browsers). It starts by itself, muted and looping, behind the headline. Keep it short (10-30 seconds) and compressed. Keep a Hero image on the slide too (it is used if the video cannot play). Only the slide that is showing plays its video.
- **Every upload box shows its maximum file size** (top right of the box): hero image 15 MB, hero video 100 MB, gallery photos 20 MB, gallery category cover 10 MB, services 10 MB, home sections / page banners / blog covers 15 MB, social sharing images 5 MB, testimonial photos 5 MB, logo 2 MB, videos 500 MB (thumbnails 20 MB).
- Your hosting must allow at least as much: `upload_max_filesize` and `post_max_size` in PHP (see DEPLOYMENT.md). After deploying run `php artisan migrate --force` (adds the hero video column).
- **Video by link.** Instead of uploading, paste a YouTube, Vimeo or Google Drive link in *…or a video link* on the hero slide (an uploaded file wins if both are set). YouTube and Vimeo play automatically, muted and looping. Google Drive: share the file as "Anyone with the link"; Drive shows its own player, so autoplay is not guaranteed there.
- **Video as the first slide, with sound controls.** Put the video slide first (drag to reorder in Hero slides). When a slide has a video, only the video shows (no picture behind it). A round sound button and a volume slider appear at the bottom-left of the home banner. Browsers do not allow a page to start with sound before the visitor interacts, so the video starts playing at once and the sound switches on at the visitor's first click, tap or key press (or immediately where the browser allows it). Visitors can mute, unmute and change the volume at any time. On phones only the round button shows (they use the phone's volume keys). With several slides, a video plays once to its end and then the next slide appears (a YouTube / Vimeo video too; Google Drive videos stay for 30 seconds). Over a video slide the golden sparkles are shown at half strength (fewer, with a lighter tint) so the video stays clear. Google Drive videos use Drive's own player, so the sound controls are not shown for them.


## Films page banner video

Pages → **Video Gallery** → Banner. The Films page banner shows a video only (there is no banner image box for this page).

- **Banner video**: upload an MP4. Best: a short MP4 (H.264), 10–30 seconds, 1920×1080, under 20 MB.
- **Banner video: YouTube link**: or paste a YouTube (or Vimeo) link. When a link is filled in, it is used instead of the uploaded video; clear it to use the uploaded video again.

Either one plays by itself, without sound, on a loop. With neither, the banner is dark with the text on it.

## Featured Films (home page)

Admin menu → Films → **Featured Films** lists every film whose **Featured** switch is on. Press **Add films** to add more (this switches Featured on), drag the rows or use **Move to first** to set the order, and **Remove** to switch Featured off (the film stays on the Films page). Switching **Featured** on a film under Films also adds it here, at the end. The home page **Featured Films** block shows these films in this order.

## Collaborators (partner logos on the home page)

Admin menu → Homepage → **Collaborators**. **Upload logos** adds many at once (each file becomes one logo, named after the file); **Add one logo** adds a single one. Edit a logo to change its name (used as the picture description), add a link, or hide it; delete removes it and its file. Drag the rows to set the order. The logos show on the home page right before the "Get in Touch" band, six per row (three on phones). PNG with a transparent background looks best.

## Instagram feed (latest posts on the home page)

The "On Instagram" block can show your latest posts as a picture grid (each picture opens the post on Instagram) above the Follow button. Instagram only allows this with an access token from **your own** account:

1. The Instagram account must be a **Professional** account (Business or Creator). Switch in the Instagram app: Settings > Account type and tools. It is free.
2. Go to https://developers.facebook.com, log in and create an app (type: Business). Add the product **Instagram** > **API setup with Instagram login**.
3. Under *Generate access tokens* add your Instagram account (you will be asked to log in to it) and click **Generate token**. Copy the long token.
4. In the admin open **Website > Site settings > Instagram feed**, paste the token, choose how many posts to show and click **Save**. You get a message saying whether Instagram accepted it.

How it behaves: new posts appear automatically about every hour (the site keeps its own copy of the pictures, so the page stays fast, and the last posts stay visible if Instagram is down). The token is renewed automatically before it expires. It is stored encrypted and never shown again. To stop the feed, tick *Disconnect Instagram* and save. If the token ever stops working, the Site settings box tells you; generate a new token and paste it. For the hourly refresh without visitors, the server cron job (`schedule:run`) should be set up; without it the feed still refreshes when visitors open the home page.

## WhatsApp button

A round green WhatsApp button floats at the bottom-right of every page. At the top of the page it sits in the corner; once you scroll and the "back to top" arrow appears, it moves up to sit just above the arrow. It opens a WhatsApp chat with the number set in **Website > Site settings > Contact details > WhatsApp number** (with a ready "Hello… I would like to know more about your photography services" message). If that field is empty the button is not shown. Enter the number with the country code, e.g. +91 98765 43210 (a plain 10-digit Indian number gets +91 added automatically).

## Adding gallery images with a title

Website > Gallery > Images > New: after choosing the category and the pictures you can fill in **Title** (caption in the lightbox), **Alt text** (for Google / screen readers; the title is used if left empty) and **Description**. With several pictures at once the same details are applied to all of them; tick *Number the titles* to get "Title 1, Title 2…". You can open any picture later to give it its own title.

## A page for every service

Every published service now has its own page at `/services/<name>` (the service cards on the home page and the Services page link to it). Edit it in **Website > Services > Edit**, tab by tab:

- **Basics**: title, card text, main image (also the banner of the service page), order, published.
- **Details**: the full writing (rich text) and a short tick list "What is included".
- **Photos**: add photos one by one, each with a title (caption) and alt text; drag to reorder. Visitors open them in the photo viewer.
- **Videos**: add YouTube / Vimeo links or upload video files (with an optional thumbnail). Visitors press play to watch.
- **Extra**: questions and answers (FAQ) shown as an open-and-close list (also helps Google).
- **SEO**: the page address (slug) and the Google title / description.

Each page ends with an "Enquire now" button that opens the Contact page with the service already mentioned in the message, and shows the other services. Unpublished services have no page. After deploying run `php artisan migrate --force`.

## HD photos and videos

- **Photos** are shown in HD: gallery photos get web versions up to 2560 px wide at high quality, and the photo viewer shows the 2560 px version (or your full original if it is smaller). Banners and hero slides use 2560 px on computers and 1280 px on phones. Nothing is ever enlarged beyond your original, so upload the original camera/export files (long side 2500 px or more) rather than WhatsApp or screenshot copies.
- **After updating, run once:** `php artisan images:hd` — it rebuilds the HD versions of photos uploaded before. Your originals are never changed.
- **Videos** play exactly as uploaded (the server does not re-compress them), so upload 1080p (Full HD) MP4 files with H.264 video. Hero background videos may now be up to 100 MB. YouTube / Vimeo choose the quality from the viewer's internet speed and the player size; the video player is now larger so they can show 1080p, and YouTube thumbnails use the HD picture when the video has one.

## "Our team" block (About page or any page)

Website > Pages > About > Edit > tab **Content blocks** > **Add content block** > type **Our team**. Fill in the heading (default "Our Team"), an optional small label and intro text, then **Add team member** for each person: name, position and an optional photo (square photos look best; without a photo the initials are shown). Add as many people as you like and drag to change the order. To place the block after "Our Approach", use the ▲ / ▼ arrow buttons at the top right of each block (or drag the ↑↓ handle) until it sits between "Our Approach" and the next block, then click **Save changes**. Blocks open folded so the order is easy to see; click a block's title to open it. Members are shown 4 per row on computers and 2 per row on phones. After deploying run `php artisan migrate --force`.

## Deleting a home page block

Homepage > Home sections: each block has a red **Delete** button. It asks for confirmation and then removes the block with its text and pictures. To only hide a block for a while, switch **Visible** off instead (nothing is lost). A deleted block can be brought back with **Restore deleted sections** (top right); it returns empty and switched off at the end of the list.

## Google reviews (replaces the hand-written testimonials slider)

The testimonials slider on the home page can show your **Google reviews automatically**. Google only gives reviews to websites through its official Places API, which needs a free key:

1. Go to https://console.cloud.google.com, log in with the studio's Google account and create a project (name: Magic Frames Website).
2. **Billing:** Google requires a billing account on the project (a card is needed). Normal use of this feature stays inside Google's free monthly credit; to be safe set a budget alert of a few dollars.
3. **APIs & Services > Library:** search **Places API (New)** and click **Enable**.
4. **APIs & Services > Credentials > Create credentials > API key.** Click the new key > **API restrictions** > Restrict key > tick **Places API (New)** > Save. Copy the key (starts with `AIza`).
5. In the admin open **Website > Site settings > Google reviews**, paste the key and click **Save changes**. You will see "Google reviews connected" with the number loaded.

How it behaves:
- New reviews are fetched **automatically once a day** (needs the server cron job `schedule:run`). **Website > Google Reviews > Get new Google reviews now** fetches them immediately.
- **Google returns at most 5 reviews per request** (the ones it considers most relevant). Every day new ones are added to the list, so the list grows over time. Reviews Google no longer returns for 30 days are removed (Google's rule).
- The slider moves automatically; each review shows the reviewer's name (linked to their Google profile), stars, text, photo and "Google review · 2 months ago". Above it shows your average rating and the number of Google reviews, and below it a "Read all reviews on Google" button. Google's logo and links must stay (Google's terms).
- **Order and choice:** in **Website > Testimonials** use the **▲ ▼** arrows (or "Change order" and drag) to decide which review is first, second, third… The first one is shown first in the slider. Switch **Published** off to hide a review. Reviews with fewer stars than "Show new reviews automatically from" (default 4 stars and up) arrive switched off for you to decide.
- Hand-written testimonials stay in the list but are hidden while Google reviews are connected, unless you switch on "Also show testimonials added by hand".
- To stop: tick **Disconnect Google reviews** and save (this removes the Google reviews from your site).
After deploying run `php artisan migrate --force`.

## Portfolio: stories

**Event location / Place** (in the Story section) is shown with the date: "Date / Place / Event type" on the Portfolio page, and on the story page the place sits under the date, then the event type. The event type is the story's Gallery category (e.g. Corporate Events).


The Portfolio page shows a photo slideshow on the left and all your stories (each wedding, engagement, birthday… is one story) on the right as tall cover photos with their titles. Clicking a story opens its own page: the cover photo fills the whole screen, then your text and all the story's photos.

1. **New story:** Gallery > Portfolio stories > New. Fill in **Story title**, **Story date**, **Groom name**, **Bride name** and the **Story cover image** (a wide photo looks best full screen). Leave the title empty to use "Bride & Groom".
2. Drop all the photos into **Photos of this story**, drag them into order, and save.
3. **More details** (optional): the Gallery category (only used on the Gallery page), location, web address and a text about the story.
4. **Later:** open the story to edit any field, **Upload more photos**, drag photos into a new order or delete them. **View** opens the page on the website; the bin icon deletes the story (its photos stay in the gallery).
5. Drag the rows in Portfolio stories to change the order on the Portfolio page. Switch **Published** off to hide a story.

There is no limit on the number of stories or photos.
After deploying run `php artisan migrate --force`.

## Testimonials page (Dec 2026)
Each testimonial in **Website > Testimonials** is one section: the client's words and name on the left, the **Client photograph** on the right. New entries use the same layout automatically. Three sample entries ("Sample: …") are included; edit or delete them.

## Google Reviews and Testimonials (separate lists)
- **Website > Google Reviews**: the reviews in the home page "Google Reviews" slider. Each has a client name, photo, review description and a **review source / platform** (for example Google). Google reviews are updated automatically; you can change the photo, platform, position and whether each is shown.
- **Website > Testimonials**: the client testimonials on the Testimonials page. Each one has a client name, a testimonial description and a client photograph, and each appears as a section with text on the left and photo on the right.
- The two lists are managed separately. Changing one never changes the other.

## Blog posts: pictures and films with descriptions
- **Images in the article**: add as many pictures as you need. Each picture has its own description.
- **Videos in the article**: add as many films as you need (upload or YouTube / Vimeo / Google Drive link). Each has its own description.
- In the article, pictures come first, then films. The picture and its description swap sides with every entry.
- **Services**: the button "Open Videos" now reads "Open Films". The link is unchanged.
- **Gallery page**: the photos use the full screen width with only a small margin at each side.

## Slides and service backgrounds (Dec 2026)
- **Website > Slides**: add pictures for the slideshows. Choose **Home page** (the block appears just above "Our Story") or **Services page** (the bottom of the Services page). Pictures fade into each other. Drag to change the order, switch a picture off to hide it, or delete it.
- **Services > (edit a service) > Background picture**: the picture behind the text on that service's own page. Each service can have its own picture. The text sits on a light box so it stays readable.
- **Films**: the YouTube player opens on a black screen. The video starts playing when you click the card.
- **Blog, About, Testimonials and Portfolio story pages**: smaller side spacing and gaps; the Portfolio story shows the title and text on the left and the photos on the right (stacked on phones).

## Blog posts: content in any order (Dec 2026)
- **Pictures, films and text** is one list. Add a picture, a film or a text block, and drag a block by its handle to move it. You can put blocks in any order, and several pictures or films can follow each other.
- **Website order:** the title, then the first picture (under the title), then the article text, then the blocks in the order you set.
- Existing posts were moved into this list in their old order (pictures, then films). Nothing was deleted.
