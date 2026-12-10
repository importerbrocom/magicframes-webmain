<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contact form: e-mail is no longer asked for (phone is required instead), and a visitor can list
 * several events, each with its own type (predefined or typed by the visitor), date and place.
 * Existing enquiries keep their data; event_type / event_date keep holding the first event.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('email', 190)->nullable()->change();
            $table->json('events')->nullable()->after('event_date');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropColumn('events');
        });
    }
};
