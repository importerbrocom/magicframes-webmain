<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Client request: the admin can choose which part of a service's background picture shows on its card (0 = left/top, 100 = right/bottom). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('services')) {
            return;
        }
        Schema::table('services', function (Blueprint $table) {
            if (! Schema::hasColumn('services', 'background_x')) {
                $table->unsignedTinyInteger('background_x')->default(50);
            }
            if (! Schema::hasColumn('services', 'background_y')) {
                $table->unsignedTinyInteger('background_y')->default(50);
            }
        });
        \App\Services\ContentCache::bump();
    }

    public function down(): void {}
};
