<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Partner offers: a company offers one of its jobs to independent pros for a fixed fee.
 * Offers sent together share a slot; the first pro to accept fills it and is assigned automatically.
 * The company stays the customer's provider; the platform pays the pro's fee from the company's earnings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_partner_offers', function (Blueprint $table) {
            $table->id();
            $table->uuid('slot');
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('pro_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 10);
            $table->decimal('fee', 10, 2);
            $table->decimal('callout_fee', 10, 2)->default(0);
            $table->string('message', 500)->nullable();
            $table->string('status', 20)->default('sent');
            $table->timestamp('expires_at');
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['service_request_id', 'status']);
            $table->index(['pro_id', 'status']);
            $table->index('slot');
        });

        Schema::table('job_assignments', function (Blueprint $table) {
            $table->foreignId('partner_offer_id')->nullable()->after('is_primary')->constrained('job_partner_offers')->nullOnDelete();
        });

        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->foreignId('partner_offer_id')->nullable()->after('provider_earning_id')->constrained('job_partner_offers')->nullOnDelete();
            $table->unique(['partner_offer_id', 'payee_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::table('ledger_entries', function (Blueprint $table) {
            $table->dropUnique(['partner_offer_id', 'payee_id', 'type']);
            $table->dropConstrainedForeignId('partner_offer_id');
        });

        Schema::table('job_assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('partner_offer_id');
        });

        Schema::dropIfExists('job_partner_offers');
    }
};
