<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Portfolio entries: bride's and groom's names (the title is built from them when left empty). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_events', function (Blueprint $table) {
            $table->string('bride_name', 120)->nullable()->after('title');
            $table->string('groom_name', 120)->nullable()->after('bride_name');
        });
    }

    public function down(): void
    {
        Schema::table('gallery_events', function (Blueprint $table) {
            $table->dropColumn(['bride_name', 'groom_name']);
        });
    }
};
