<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Crews: a booking has one primary technician (leads the job) and any number of helpers.
 * Every existing assignment is a single-technician job, so it becomes the primary.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_assignments', function (Blueprint $table) {
            $table->boolean('is_primary')->default(true)->after('technician_id');
            $table->index(['service_request_id', 'is_primary']);
        });
    }

    public function down(): void
    {
        Schema::table('job_assignments', function (Blueprint $table) {
            $table->dropIndex(['service_request_id', 'is_primary']);
            $table->dropColumn('is_primary');
        });
    }
};
