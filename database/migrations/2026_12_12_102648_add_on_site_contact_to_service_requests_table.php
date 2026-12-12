<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The person the technician meets on site. The booker (customer_id) still owns, approves and pays;
     * these are a snapshot so later profile edits do not change a booking in progress.
     */
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->boolean('is_for_other')->default(false)->after('longitude');
            $table->string('contact_name', 120)->nullable()->after('is_for_other');
            $table->string('contact_phone', 30)->nullable()->after('contact_name');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn(['is_for_other', 'contact_name', 'contact_phone']);
        });
    }
};
