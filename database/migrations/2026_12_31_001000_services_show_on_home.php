<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Client request: "Portrait Photography" is removed from the list above the home page's "Our Story" block (the service itself stays). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('services')) {
            return;
        }
        if (! Schema::hasColumn('services', 'show_on_home')) {
            Schema::table('services', function (Blueprint $table) {
                $table->boolean('show_on_home')->default(true);
            });
        }
        DB::table('services')->where('title', 'Portrait Photography')->update(['show_on_home' => false]);
        \App\Services\ContentCache::bump();
    }

    public function down(): void {}
};
