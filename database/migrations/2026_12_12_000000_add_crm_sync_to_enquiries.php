<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Each enquiry is sent to the Magic Frames CRM as a lead; these record whether that worked. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->unsignedBigInteger('crm_lead_id')->nullable()->after('status');
            $table->timestamp('crm_synced_at')->nullable()->after('crm_lead_id');
            $table->string('crm_error', 255)->nullable()->after('crm_synced_at');
            $table->unsignedSmallInteger('crm_attempts')->default(0)->after('crm_error');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropColumn(['crm_lead_id', 'crm_synced_at', 'crm_error', 'crm_attempts']);
        });
    }
};
