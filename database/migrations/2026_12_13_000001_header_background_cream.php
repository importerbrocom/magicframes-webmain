<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Client request: the header uses the same cream as the page background instead of white. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('headers')->where('background_style', 'solid')->update(['background_style' => 'cream']);
        Schema::table('headers', function (Blueprint $table) {
            $table->string('background_style', 24)->default('cream')->change();
        });
    }

    public function down(): void
    {
        Schema::table('headers', function (Blueprint $table) {
            $table->string('background_style', 24)->default('solid')->change();
        });
    }
};
