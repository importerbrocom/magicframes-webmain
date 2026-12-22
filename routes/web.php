<?php

use App\Http\Controllers\Web\BlogController;
use App\Http\Controllers\Web\GalleryController;
use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\SeoController;
use App\Http\Controllers\Web\ServiceController;
use App\Http\Controllers\Web\VideoController;
use Illuminate\Support\Facades\Route;

$slug = '[a-z0-9]+(?:-[a-z0-9]+)*';

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
// Scheduled jobs for hosts without crontab: opened by an external pinger with ?key=CRON_KEY
Route::get('/cron/run', [\App\Http\Controllers\Web\CronController::class, 'run'])->middleware('throttle:30,1');
Route::get('/robots.txt', [SeoController::class, 'robots']);

// Built-in sections (their banner/SEO/slug are still managed as Pages in the admin)
// Portfolio: every function with its weddings / events -> one event's own photo page
Route::get('/portfolio', [\App\Http\Controllers\Web\StoryController::class, 'index'])->name('portfolio');
// every story has its own page; old /portfolio/{category} and /portfolio/{category}/{story} addresses redirect
Route::get('/portfolio/{story}', [\App\Http\Controllers\Web\StoryController::class, 'show'])->where('story', '[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*')->name('portfolio.show');
Route::get('/portfolio/{category}/{story}', [\App\Http\Controllers\Web\StoryController::class, 'legacy'])->where(['category' => '[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*', 'story' => '[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*']);
Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery');
// Capital letters allowed: old links like /gallery/Engagement-photography?photo=160 are sent to the lower-case address.
Route::get('/gallery/{slug}', [GalleryController::class, 'show'])->where('slug', '[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*')->name('gallery.show');
Route::get('/services/{slug}', [ServiceController::class, 'show'])->where('slug', $slug)->name('services.show');
Route::get('/videos', [VideoController::class, 'index'])->name('videos');
// "Films" in the menu: the same videos page
Route::get('/films', [VideoController::class, 'index'])->name('films');
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->where('slug', $slug)->name('blog.show');

// Admin: database backup download (admins who can manage site settings only)
Route::middleware(['web', 'auth'])->get('/admin/backup/download', [\App\Http\Controllers\Admin\BackupController::class, 'download'])->name('admin.backup.download');

// Admin: "Continue with Google" (existing admins only)
Route::get('/admin/google/redirect', [\App\Http\Controllers\Admin\GoogleLoginController::class, 'redirect'])->name('admin.google.redirect');
Route::get('/admin/google/callback', [\App\Http\Controllers\Admin\GoogleLoginController::class, 'callback'])->name('admin.google.callback');

// Every other admin-managed page: /about, /contact, /services, /shop, /privacy-policy, custom pages…
Route::get('/{slug}', [PageController::class, 'show'])->where('slug', $slug)->name('page');
