<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Provider payouts: every provider has a balance made of ledger entries. They request the available balance
 * as a payout; an admin sends the money outside the app and marks it paid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payee_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('requested')->index();
            $table->string('method', 20);
            // The payout details at request time, so a later change can't redirect this payout.
            $table->text('destination');
            $table->timestamp('requested_at');
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->date('paid_on')->nullable();
            $table->string('reference', 120)->nullable();
            $table->text('note')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['payee_id', 'status']);
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payee_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 30);
            // Signed: credits are positive, debits negative.
            $table->decimal('amount', 12, 2);
            $table->string('description', 255);
            $table->foreignId('service_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('provider_earning_id')->nullable()->unique()->constrained()->nullOnDelete();
            // Earnings are held (pending) until this time; adjustments are available at once.
            $table->timestamp('available_at');
            $table->foreignId('payout_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['payee_id', 'payout_id', 'available_at']);
        });

        Schema::table('provider_profiles', function (Blueprint $table) {
            $table->string('payout_method', 20)->nullable()->after('commission');
            $table->text('payout_details')->nullable()->after('payout_method');
            $table->timestamp('payout_details_changed_at')->nullable()->after('payout_details');
        });

        // Earnings recorded before the ledger existed become job entries (held 7 days from when they were earned).
        DB::table('provider_earnings')->orderBy('id')->each(function (object $earning): void {
            $requestNumber = DB::table('service_requests')->where('id', $earning->service_request_id)->value('request_number');

            DB::table('ledger_entries')->insert([
                'payee_id' => $earning->provider_id,
                'type' => 'job_earning',
                'amount' => $earning->net_amount,
                'description' => 'Job payment'.($requestNumber ? ' · '.$requestNumber : ''),
                'service_request_id' => $earning->service_request_id,
                'provider_earning_id' => $earning->id,
                'available_at' => Carbon\Carbon::parse($earning->created_at)->addDays(7),
                'created_at' => $earning->created_at,
                'updated_at' => $earning->created_at,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('provider_profiles', function (Blueprint $table) {
            $table->dropColumn(['payout_method', 'payout_details', 'payout_details_changed_at']);
        });
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('payouts');
    }
};
