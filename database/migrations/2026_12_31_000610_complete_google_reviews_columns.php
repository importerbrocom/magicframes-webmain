<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * google_reviews may have been created by an earlier version of the migration without every column.
 * Add any column that is missing, so the review list and the demo reviews work on every server.
 */
return new class extends Migration
{
    /** column => definition */
    private const COLUMNS = [
        'source' => ['string', 20, 'manual'],
        'external_id' => ['string', 255, null],
        'client_role' => ['string', 120, null],
        'platform' => ['string', 60, 'Google'],
        'photo_path' => ['string', 255, null],
        'rating' => ['unsignedTinyInteger', null, 5],
        'author_url' => ['string', 1000, null],
        'author_photo_url' => ['string', 1000, null],
        'review_url' => ['string', 1000, null],
        'reviewed_at' => ['timestamp', null, null],
        'last_seen_at' => ['timestamp', null, null],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('google_reviews')) {
            return;
        }
        $missing = array_filter(array_keys(self::COLUMNS), fn ($c) => ! Schema::hasColumn('google_reviews', $c));
        if (! $missing) {
            return;
        }
        Schema::table('google_reviews', function (Blueprint $table) use ($missing) {
            foreach ($missing as $column) {
                [$type, $length, $default] = self::COLUMNS[$column];
                $col = $length ? $table->{$type}($column, $length) : $table->{$type}($column);
                $col->nullable()->default($default);
            }
        });
    }

    public function down(): void {}
};
