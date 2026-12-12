<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\PayoutStatus;
use App\Enums\ServiceRequestStatus;
use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\LedgerEntry;
use App\Models\Payout;
use App\Models\ProviderEarning;
use App\Models\ProviderProfile;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\PayoutDetailsChangedNotification;
use App\Notifications\PayoutProcessedNotification;
use App\Services\Provider\ProviderPayouts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Customers pay Grab A Hand; providers request their available balance; admins pay it manually.
 */
class ProviderPayoutsTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    private User $admin;

    private const BANK = [
        'method' => 'bank_account',
        'details' => ['account_holder' => 'Acme Repairs LLC', 'bank_name' => 'Chase', 'routing_number' => '021000021', 'account_number' => '123456789012'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->provider = User::factory()->create(['role' => UserRole::Provider]);
        ProviderProfile::create(['user_id' => $this->provider->id, 'company_name' => 'Acme Repairs', 'is_approved' => true]);
        $this->provider->refresh();
        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    }

    private function booking(string $requestNumber = 'SR-20261212-0001'): ServiceRequest
    {
        return ServiceRequest::create([
            'request_number' => $requestNumber,
            'customer_id' => User::factory()->create(['role' => UserRole::Customer])->id,
            'description' => 'Leaking tap',
            'address_line' => '1 Test St',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'preferred_date' => today()->toDateString(),
            'request_type' => 'broadcast',
            'status' => ServiceRequestStatus::Completed,
        ]);
    }

    /**
     * A paid job of this provider, with its earnings record.
     */
    private function earning(float $net, string $requestNumber = ''): ProviderEarning
    {
        $booking = $this->booking($requestNumber ?: 'SR-'.fake()->unique()->numberBetween(1000, 9999));
        $invoice = Invoice::create([
            'service_request_id' => $booking->id,
            'customer_id' => $booking->customer_id,
            'provider_id' => $this->provider->id,
            'invoice_number' => 'INV-'.$booking->id,
            'subtotal' => $net + 10,
            'tax' => 0,
            'discount' => 0,
            'tip_amount' => 0,
            'total' => $net + 10,
            'status' => InvoiceStatus::Paid,
        ]);

        return ProviderEarning::create([
            'service_request_id' => $booking->id,
            'invoice_id' => $invoice->id,
            'provider_id' => $this->provider->id,
            'gross_amount' => $net + 10,
            'platform_fee' => 10,
            'net_amount' => $net,
        ]);
    }

    private function withPayoutAccount(): void
    {
        $this->provider->providerProfile->update(['payout_method' => 'bank_account', 'payout_details' => self::BANK['details']]);
    }

    // Balance

    public function test_a_paid_job_is_held_seven_days_then_becomes_available(): void
    {
        $this->earning(90);

        $entry = LedgerEntry::sole();
        $this->assertSame($this->provider->id, $entry->payee_id);
        $this->assertSame('90.00', $entry->amount);

        $balance = app(ProviderPayouts::class)->balance($this->provider);
        $this->assertSame(90.0, $balance['pending']);
        $this->assertSame(0.0, $balance['available']);

        $this->travel(ProviderPayouts::HOLD_DAYS)->days();
        $this->travel(1)->minutes();

        $balance = app(ProviderPayouts::class)->balance($this->provider);
        $this->assertSame(0.0, $balance['pending']);
        $this->assertSame(90.0, $balance['available']);
    }

    public function test_correcting_an_earning_updates_its_entry_until_it_is_paid_out(): void
    {
        $earning = $this->earning(90);
        $earning->update(['net_amount' => 95]);
        $this->assertSame('95.00', LedgerEntry::sole()->amount);

        LedgerEntry::sole()->update(['payout_id' => Payout::factory()->create(['payee_id' => $this->provider->id])->id]);
        $earning->update(['net_amount' => 50]);
        $this->assertSame('95.00', LedgerEntry::sole()->amount);
    }

    // Requesting

    public function test_provider_requests_their_whole_available_balance(): void
    {
        $this->withPayoutAccount();
        LedgerEntry::factory()->create(['payee_id' => $this->provider->id, 'amount' => 60]);
        LedgerEntry::factory()->create(['payee_id' => $this->provider->id, 'amount' => -10, 'type' => 'adjustment']);
        LedgerEntry::factory()->pending()->create(['payee_id' => $this->provider->id, 'amount' => 40]);

        $this->actingAs($this->provider)->post(route('provider.payouts.store'))
            ->assertRedirect()->assertSessionHas('success', 'Payout of $50.00 requested. We will let you know when it is sent.');

        $payout = Payout::sole();
        $this->assertSame('50.00', $payout->amount);
        $this->assertSame(self::BANK['details'], $payout->destination);
        $this->assertSame(2, $payout->entries()->count());

        $balance = app(ProviderPayouts::class)->balance($this->provider);
        $this->assertSame(40.0, $balance['pending']);
        $this->assertSame(0.0, $balance['available']);
        $this->assertSame(50.0, $balance['requested']);
    }

    public function test_requests_are_refused_without_details_below_the_minimum_or_while_one_is_open(): void
    {
        LedgerEntry::factory()->create(['payee_id' => $this->provider->id, 'amount' => 20]);

        $this->actingAs($this->provider)->post(route('provider.payouts.store'))->assertSessionHas('error', 'Add your payout details first.');

        $this->withPayoutAccount();
        $this->actingAs($this->provider)->post(route('provider.payouts.store'))
            ->assertSessionHas('error', 'The minimum payout is $25.00. Your available balance is $20.00.');

        LedgerEntry::factory()->create(['payee_id' => $this->provider->id, 'amount' => 30]);
        $this->actingAs($this->provider)->post(route('provider.payouts.store'))->assertSessionHas('success');

        LedgerEntry::factory()->create(['payee_id' => $this->provider->id, 'amount' => 30]);
        $this->actingAs($this->provider, 'sanctum')->postJson('/api/v1/provider/payouts')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'You already have a payout request in progress.');

        $this->assertSame(1, Payout::count());
    }

    // Payout details

    public function test_changing_payout_details_pauses_requests_for_48_hours_and_emails_the_provider(): void
    {
        LedgerEntry::factory()->create(['payee_id' => $this->provider->id, 'amount' => 100]);

        // First time: no hold.
        $this->actingAs($this->provider)->put(route('provider.payouts.details'), self::BANK)->assertSessionHas('success');
        Notification::assertNothingSent();
        $this->assertTrue(app(ProviderPayouts::class)->balance($this->provider->fresh())['can_request']);

        // Saved encrypted.
        $this->assertStringNotContainsString('123456789012', DB::table('provider_profiles')->where('user_id', $this->provider->id)->value('payout_details'));

        $this->actingAs($this->provider)->put(route('provider.payouts.details'), ['method' => 'paypal', 'details' => ['email' => 'acme@example.com']]);
        Notification::assertSentTo($this->provider, PayoutDetailsChangedNotification::class);

        $this->actingAs($this->provider->fresh())->post(route('provider.payouts.store'))
            ->assertSessionHas('error', fn ($message) => str_starts_with($message, 'Your payout details changed recently.'));

        $this->travel(ProviderPayouts::DETAILS_HOLD_HOURS + 1)->hours();
        $this->actingAs($this->provider->fresh())->post(route('provider.payouts.store'))->assertSessionHas('success');
        $this->assertSame('paypal', Payout::sole()->method->value);
    }

    public function test_payout_details_are_validated_per_method(): void
    {
        $this->actingAs($this->provider, 'sanctum')->putJson('/api/v1/provider/payout-account', [
            'method' => 'bank_account',
            'details' => ['account_holder' => 'Acme', 'bank_name' => 'Chase', 'routing_number' => '123', 'account_number' => 'abc'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['details.routing_number', 'details.account_number']);

        $this->actingAs($this->provider, 'sanctum')->putJson('/api/v1/provider/payout-account', [
            'method' => 'zelle',
            'details' => ['account_holder' => 'Acme', 'email_or_phone' => '+1 555 010 2000'],
        ])->assertOk()
            ->assertJsonPath('data.payout_account.method', 'zelle')
            ->assertJsonPath('data.balance.blocked_reason', 'The minimum payout is $25.00. Your available balance is $0.00.');
    }

    // Admin

    public function test_admin_marks_a_payout_paid_and_the_provider_is_told(): void
    {
        $payout = $this->requestedPayout(80);

        $this->actingAs($this->admin)->get(route('admin.payouts.index'))->assertOk()->assertSee('#'.$payout->id);
        $this->actingAs($this->admin)->get(route('admin.payouts.show', $payout))->assertOk()->assertSee('123456789012');

        $this->actingAs($this->admin)->post(route('admin.payouts.paid', $payout), ['paid_on' => now()->toDateString(), 'reference' => 'ACH-7781'])
            ->assertSessionHas('success');

        $payout->refresh();
        $this->assertSame(PayoutStatus::Paid, $payout->status);
        $this->assertSame($this->admin->id, $payout->processed_by);
        Notification::assertSentTo($this->provider, PayoutProcessedNotification::class);
        $this->assertSame(80.0, app(ProviderPayouts::class)->balance($this->provider)['paid']);

        $this->actingAs($this->admin)->post(route('admin.payouts.reject', $payout), ['rejection_reason' => 'oops'])
            ->assertSessionHas('error', 'This payout was already paid.');
    }

    public function test_rejecting_returns_the_money_to_the_available_balance(): void
    {
        $payout = $this->requestedPayout(80);

        $this->actingAs($this->admin)->post(route('admin.payouts.reject', $payout), ['rejection_reason' => 'Account number is wrong.'])
            ->assertSessionHas('success');

        $this->assertSame(PayoutStatus::Rejected, $payout->fresh()->status);
        $balance = app(ProviderPayouts::class)->balance($this->provider);
        $this->assertSame(80.0, $balance['available']);
        $this->assertSame(0.0, $balance['requested']);
    }

    public function test_admin_adjustments_change_the_balance_and_show_in_the_history(): void
    {
        $this->withPayoutAccount();
        LedgerEntry::factory()->create(['payee_id' => $this->provider->id, 'amount' => 30]);

        $this->actingAs($this->admin)->post(route('admin.providers.adjustments.store', $this->provider->providerProfile->id), [
            'direction' => 'debit', 'amount' => 45, 'reason' => 'Refund for SR-1 damage claim',
        ])->assertSessionHas('success');

        $this->assertSame(-15.0, app(ProviderPayouts::class)->balance($this->provider)['available']);

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/payouts/history')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'adjustment')
            ->assertJsonPath('data.0.amount', -45)
            ->assertJsonPath('data.0.description', 'Refund for SR-1 damage claim');
    }

    public function test_only_admins_reach_the_payout_queue_and_providers_see_only_their_own_money(): void
    {
        $payout = $this->requestedPayout(80);
        $other = User::factory()->create(['role' => UserRole::Provider]);
        ProviderProfile::create(['user_id' => $other->id, 'company_name' => 'Other Co', 'is_approved' => true]);

        $this->actingAs($this->provider)->get(route('admin.payouts.show', $payout))->assertForbidden();
        $this->actingAs($this->provider)->post(route('admin.payouts.paid', $payout), ['paid_on' => now()->toDateString(), 'reference' => 'x'])->assertForbidden();

        $this->actingAs($other, 'sanctum')->getJson('/api/v1/provider/payouts')
            ->assertOk()
            ->assertJsonPath('data.balance.requested', 0)
            ->assertJsonCount(0, 'data.payouts');
    }

    public function test_provider_pages_show_the_balance_and_history(): void
    {
        $this->earning(100, 'SR-20261212-0001');

        $this->actingAs($this->provider)->get(route('provider.payouts.index'))
            ->assertOk()
            ->assertSee('Job payment · SR-20261212-0001')
            ->assertSee('Add payout account');

        $this->actingAs($this->provider, 'sanctum')->getJson('/api/v1/provider/payouts')
            ->assertOk()
            ->assertJsonPath('data.balance.pending', 100)
            ->assertJsonPath('data.balance.hold_days', 7)
            ->assertJsonPath('data.payout_account', null);
    }

    private function requestedPayout(float $amount): Payout
    {
        $this->withPayoutAccount();
        LedgerEntry::factory()->create(['payee_id' => $this->provider->id, 'amount' => $amount]);

        return app(ProviderPayouts::class)->requestPayout($this->provider->fresh());
    }
}
