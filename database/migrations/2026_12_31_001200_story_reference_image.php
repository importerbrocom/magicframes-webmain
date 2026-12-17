<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Client request: an admin-only reference picture for the Portfolio story design (not shown on the website). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gallery_events') && ! Schema::hasColumn('gallery_events', 'reference_path')) {
            Schema::table('gallery_events', function (Blueprint $table) {
                $table->string('reference_path')->nullable();
            });
        }
    }

    public function down(): void {}
};
