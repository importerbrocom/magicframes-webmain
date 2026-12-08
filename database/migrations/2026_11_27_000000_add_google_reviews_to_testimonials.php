<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->string('source', 16)->default('manual')->after('id');   // manual | google
            $table->string('external_id')->nullable()->unique()->after('source');   // Google review resource name
            $table->string('author_url', 500)->nullable();
            $table->string('author_photo_url', 500)->nullable();
            $table->string('review_url', 500)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
        });

        // The studio's Google Maps listing (public link they supplied); the API key is added in Site settings.
        if (! DB::table('website_settings')->where('key', 'google.maps_url')->whereNotNull('value')->exists()) {
            DB::table('website_settings')->updateOrInsert(['key' => 'google.maps_url'], [
                'value' => 'https://www.google.com/maps/place/Magic+Frames/@9.9909578,76.3147151,17z/data=!4m8!3m7!1s0x3b07e695c8e9a7f5:0xf97c2aaf84257985!8m2!3d9.9909578!4d76.31729!9m1!1b1!16s%2Fg%2F11c31tyk_f',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            $table->dropUnique(['external_id']);
            $table->dropColumn(['source', 'external_id', 'author_url', 'author_photo_url', 'review_url', 'reviewed_at', 'last_seen_at']);
        });
    }
};
