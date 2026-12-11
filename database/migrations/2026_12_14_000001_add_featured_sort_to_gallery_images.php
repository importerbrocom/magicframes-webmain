<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Featured photos get their own order (Gallery > Featured photos, drag to rearrange), separate from the order
 * inside their gallery. Existing featured photos keep their current order.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_images', function (Blueprint $table) {
            $table->unsignedInteger('featured_sort')->default(0)->after('is_featured');
        });
        $i = 0;
        foreach (DB::table('gallery_images')->where('is_featured', true)->orderBy('sort_order')->orderByDesc('id')->pluck('id') as $id) {
            DB::table('gallery_images')->where('id', $id)->update(['featured_sort' => ++$i]);
        }
    }

    public function down(): void
    {
        Schema::table('gallery_images', function (Blueprint $table) {
            $table->dropColumn('featured_sort');
        });
    }
};
