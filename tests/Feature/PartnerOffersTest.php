<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\JobAssignmentStatus;
use App\Enums\LedgerEntryType;
use App\Enums\PartnerOfferStatus;
use App\Enums\ProviderJobRequestStatus;
use App\Enums\ServiceRequestStatus;
use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\JobAssignment;
use App\Models\JobPartnerOffer;
use App\Models\LedgerEntry;
use App\Models\ProviderEarning;
use App\Models\ProviderJobRequest;
use App\Models\ProviderProfile;
use App\Models\ServiceRequest;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Services\Provider\ProviderPayouts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Companies offer jobs to independent pros for a fixed fee; the first to accept joins as a helper; the platform pays them.
 */
class PartnerOffersTest extends TestCase
{
    use RefreshDatabase;

    private User $company;

    private User $customer;

    private User $ana;

    private User $raj;

    private User $lead;

    private ServiceRequest $booking;

    private ProviderJobRequest $invitation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = User::factory()->create(['role' => UserRole::Provider, 'name' => 'Acme Owner']);
        ProviderProfile::create(['user_id' => $this->company->id, 'company_name' => 'Acme Repairs', 'provider_type' => 'company', 'is_approved' => true]);
        $this->customer = User::factory()->create(['role' => UserRole::Customer]);
        $this->ana = $this->makePro('Ana Pro');
        $this->raj = $this->makePro('Raj Pro');

        $this->booking = ServiceRequest::create([
            'request_number' => 'SR-PART-0001',
            'customer_id' => $this->customer->id,
            'description' => 'Install a ceiling fan',
            'address_line' => '9 Secret Lane',
            'latitude' => 12.9716,
            'longitude' => 77.5946,
            'preferred_date' => today()->toDateString(),
            'request_type' => 'broadcast',
            'status' => ServiceRequestStatus::Awarded,
        ]);
        $this->invitation = ProviderJobRequest::create([
            'service_request_id' => $this->booking->id,
            'provider_id' => $this->company->id,
            'provider_profile_id' => $this->company->providerProfile->id,
            'status' => ProviderJobRequestStatus::Selected,
            'sent_at' => now(),
        ]);

        // The company's own technician leads the job; pros can only help.
        $this->lead = User::factory()->create(['role' => UserRole::Technician, 'name' => 'Company Lead']);
        TechnicianProfile::create(['user_id' => $this->lead->id, 'provider_id' => $this->company->id, 'provider_profile_id' => $this->company->providerProfile->id, 'is_active' => true, 'is_approved' => true]);
        JobAssignment::create([
            'service_request_id' => $this->booking->id,
            'provider_id' => $this->company->id,
            'technician_id' => $this->lead->id,
            'is_primary' => true,
            'assigned_at' => now(),
            'status' => JobAssignmentStatus::Assigned,
        ]);
    }

    /**
     * A pro who leads the job on an offer accepted before pros were limited to helping.
     */
    private function makeLeadFromOldOffer(User $pro): JobPartnerOffer
    {
        $offer = JobPartnerOffer::factory()->create([
            'service_request_id' => $this->booking->id,
            'company_id' => $this->company->id,
            'pro_id' => $pro->id,
            'role' => JobPartnerOffer::ROLE_PRIMARY,
            'fee' => 120,
            'status' => PartnerOfferStatus::Accepted,
        ]);
        JobAssignment::primary()->sole()->update(['technician_id' => $pro->id, 'partner_offer_id' => $offer->id]);

        return $offer;
    }

    private function assignmentOf(User $pro): JobAssignment
    {
        return JobAssignment::where('technician_id', $pro->id)->sole();
    }

    /**
     * An approved independent pro who does jobs themselves.
     */
    private function makePro(string $name, bool $doesJobs = true): User
    {
        $pro = User::factory()->create(['role' => UserRole::Provider, 'name' => $name]);
        $profile = ProviderProfile::create(['user_id' => $pro->id, 'company_name' => $name, 'provider_type' => 'individual', 'is_approved' => true]);

        if ($doesJobs) {
            TechnicianProfile::create([
                'user_id' => $pro->id,
                'provider_id' => $pro->id,
                'provider_profile_id' => $profile->id,
                'is_active' => true,
                'is_approved' => true,
            ]);
        }

        return $pro;
    }

    /**
     * @param  list<User>  $pros
     */
    private function offer(array $pros): void
    {
        $this->actingAs($this->company, 'sanctum')->postJson("/api/v1/provider/requests/{$this->booking->id}/partner-offers", [
            'pro_ids' => array_map(fn (User $pro) => $pro->id, $pros),
            'fee' => 120,
            'callout_fee' => 40,
            'expires_in_hours' => 12,
        ])->assertCreated();
    }

    private function offerFor(User $pro): JobPartnerOffer
    {
        return JobPartnerOffer::where('pro_id', $pro->id)->latest('id')->firstOrFail();
    }

    private function pay(float $tip = 0): void
    {
        $invoice = Invoice::create([
            'service_request_id' => $this->booking->id,
            'customer_id' => $this->customer->id,
            'provider_id' => $this->company->id,
            'invoice_number' => 'INV-PART-1',
            'subtotal' => 300,
            'tax' => 0,
            'discount' => 0,
            'tip_amount' => $tip,
            'total' => 300 + $tip,
            'status' => InvoiceStatus::Paid,
        ]);
        ProviderEarning::create([
            'provider_id' => $this->company->id,
            'service_request_id' => $this->booking->id,
            'invoice_id' => $invoice->id,
            'gross_amount' => 300 + $tip,
            'platform_fee' => 30,
            'net_amount' => 270 + $tip,
        ]);
    }

    private function ledger(User $payee, LedgerEntryType $type): ?string
    {
        return LedgerEntry::where('payee_id', $payee->id)->where('type', $type)->value('amount');
    }

    public function test_company_finds_pros_and_offers_the_job(): void
    {
        $this->makePro('Lazy Pro', doesJobs: false);

        $this->actingAs($this->company, 'sanctum')->getJson("/api/v1/provider/requests/{$this->booking->id}/partner-candidates")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Ana Pro');

        $this->offer([$this->ana, $this->raj]);

        $this->actingAs($this->company, 'sanctum')->getJson("/api/v1/provider/requests/{$this->booking->id}")
            ->assertJsonCount(2, 'data.partner_offers')
            ->assertJsonPath('data.partner_offers.0.status', 'sent')
            ->assertJsonPath('data.can_offer_partners', true);

        // Until they accept, the pro sees the job but not the address.
        $this->actingAs($this->ana, 'sanctum')->getJson('/api/v1/provider/job-offers')
            ->assertOk()
            ->assertJsonPath('meta.open_count', 1)
            ->assertJsonPath('data.0.fee', 120)
            ->assertJsonPath('data.0.company.name', 'Acme Repairs')
            ->assertJsonPath('data.0.job.address_line', null)
            ->assertJsonPath('data.0.can_respond', true);

        // Already offered: they drop out of the candidates.
        $this->actingAs($this->company, 'sanctum')->getJson("/api/v1/provider/requests/{$this->booking->id}/partner-candidates")
            ->assertJsonCount(0, 'data');
    }

    public function test_the_first_pro_to_accept_joins_as_a_helper(): void
    {
        $this->offer([$this->ana, $this->raj]);

        $this->actingAs($this->ana, 'sanctum')->postJson("/api/v1/provider/job-offers/{$this->offerFor($this->ana)->id}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted')
            ->assertJsonPath('data.job.address_line', '9 Secret Lane');

        $this->actingAs($this->raj, 'sanctum')->postJson("/api/v1/provider/job-offers/{$this->offerFor($this->raj)->id}/accept")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Another pro already accepted this job.');

        $assignment = $this->assignmentOf($this->ana);
        $this->assertFalse($assignment->is_primary);
        $this->assertSame($this->lead->id, $this->booking->fresh()->jobAssignment->technician_id);
        $this->assertSame($this->company->id, $assignment->provider_id);
        $this->assertSame(PartnerOfferStatus::Superseded, $this->offerFor($this->raj)->status);

        // The pro works it through the technician job API, like their own jobs.
        $this->actingAs($this->ana, 'sanctum')->getJson("/api/v1/technician/jobs/{$assignment->id}")
            ->assertOk()
            ->assertJsonPath('data.is_primary', false);
        $this->actingAs($this->ana, 'sanctum')->postJson("/api/v1/technician/jobs/{$assignment->id}/complete")
            ->assertForbidden()
            ->assertJsonPath('code', 'crew_helper');
    }

    public function test_a_pro_can_never_be_the_primary_technician(): void
    {
        // An older app asks for a lead.
        $this->actingAs($this->company, 'sanctum')->postJson("/api/v1/provider/requests/{$this->booking->id}/partner-offers", [
            'pro_ids' => [$this->ana->id], 'role' => 'primary', 'fee' => 50, 'expires_in_hours' => 2,
        ])->assertUnprocessable()->assertJsonPath('message', 'Independent pros can only be hired as helpers. Assign one of your own technicians as primary.');
        $this->assertSame(0, JobPartnerOffer::count());

        // A lead offer sent before the rule changed.
        $old = JobPartnerOffer::factory()->create([
            'service_request_id' => $this->booking->id, 'company_id' => $this->company->id, 'pro_id' => $this->ana->id, 'role' => JobPartnerOffer::ROLE_PRIMARY,
        ]);
        $this->actingAs($this->ana, 'sanctum')->postJson("/api/v1/provider/job-offers/{$old->id}/accept")->assertUnprocessable();

        // A hired helper cannot be promoted, in either way of assigning.
        $this->offer([$this->raj]);
        $this->actingAs($this->raj, 'sanctum')->postJson("/api/v1/provider/job-offers/{$this->offerFor($this->raj)->id}/accept")->assertOk();
        $this->actingAs($this->company, 'sanctum')->putJson("/api/v1/provider/requests/{$this->booking->id}/crew", ['primary_id' => $this->raj->id])->assertUnprocessable();
        $this->actingAs($this->company, 'sanctum')->postJson("/api/v1/provider/requests/{$this->booking->id}/assign-technician", ['technician_id' => $this->raj->id])->assertUnprocessable();

        $this->assertSame($this->lead->id, JobAssignment::primary()->sole()->technician_id);
    }

    public function test_offers_are_refused_when_they_should_be(): void
    {
        // Independent pros cannot hire other pros, even on a job of their own.
        ProviderJobRequest::create([
            'service_request_id' => $this->booking->id,
            'provider_id' => $this->ana->id,
            'provider_profile_id' => $this->ana->providerProfile->id,
            'status' => ProviderJobRequestStatus::Sent,
            'sent_at' => now(),
        ]);
        $this->actingAs($this->ana, 'sanctum')->postJson("/api/v1/provider/requests/{$this->booking->id}/partner-offers", [
            'pro_ids' => [$this->raj->id], 'fee' => 50, 'expires_in_hours' => 2,
        ])->assertForbidden();

        // The call-out fee cannot exceed the fee.
        $this->actingAs($this->company, 'sanctum')->postJson("/api/v1/provider/requests/{$this->booking->id}/partner-offers", [
            'pro_ids' => [$this->ana->id], 'fee' => 50, 'callout_fee' => 60, 'expires_in_hours' => 2,
        ])->assertUnprocessable()->assertJsonValidationErrors('callout_fee');

        // Expired offers cannot be accepted.
        $this->offer([$this->ana]);
        $this->travel(13)->hours();
        $this->actingAs($this->ana, 'sanctum')->postJson("/api/v1/provider/job-offers/{$this->offerFor($this->ana)->id}/accept")
            ->assertUnprocessable()->assertJsonPath('message', 'This offer has expired.');

        // Another pro's offer is not yours.
        $this->actingAs($this->raj, 'sanctum')->postJson("/api/v1/provider/job-offers/{$this->offerFor($this->ana)->id}/decline")->assertNotFound();

        // The company needs its own primary technician first.
        JobAssignment::query()->delete();
        $this->actingAs($this->company, 'sanctum')->postJson("/api/v1/provider/requests/{$this->booking->id}/partner-offers", [
            'pro_ids' => [$this->ana->id], 'fee' => 50, 'expires_in_hours' => 2,
        ])->assertUnprocessable()->assertJsonPath('message', 'Assign one of your own technicians as primary before hiring a helper.');
    }

    public function test_a_pro_who_does_not_do_jobs_cannot_accept(): void
    {
        $lazy = $this->makePro('Lazy Pro', doesJobs: false);
        JobPartnerOffer::factory()->create(['service_request_id' => $this->booking->id, 'company_id' => $this->company->id, 'pro_id' => $lazy->id]);

        $this->actingAs($lazy, 'sanctum')->postJson("/api/v1/provider/job-offers/{$this->offerFor($lazy)->id}/accept")
            ->assertUnprocessable()
            ->assertJsonPath('code', 'self_technician_required');
    }

    public function test_company_withdraws_and_pro_declines(): void
    {
        $this->offer([$this->ana, $this->raj]);

        $this->actingAs($this->company, 'sanctum')->postJson("/api/v1/provider/partner-offers/{$this->offerFor($this->ana)->id}/withdraw")->assertOk();
        $this->actingAs($this->raj, 'sanctum')->postJson("/api/v1/provider/job-offers/{$this->offerFor($this->raj)->id}/decline")->assertOk();

        $this->assertSame(PartnerOfferStatus::Withdrawn, $this->offerFor($this->ana)->status);
        $this->assertSame(PartnerOfferStatus::Declined, $this->offerFor($this->raj)->status);
        $this->assertSame($this->lead->id, JobAssignment::sole()->technician_id);
    }

    public function test_when_the_customer_pays_the_pro_gets_the_fee_from_the_company(): void
    {
        $this->offer([$this->ana]);
        $this->actingAs($this->ana, 'sanctum')->postJson("/api/v1/provider/job-offers/{$this->offerFor($this->ana)->id}/accept")->assertOk();

        $this->pay(tip: 15);
        ProviderEarning::sole()->touch(); // saving again does not pay twice

        $this->assertSame('120.00', $this->ledger($this->ana, LedgerEntryType::PartnerFee));
        $this->assertSame('-120.00', $this->ledger($this->company, LedgerEntryType::PartnerFee));
        $this->assertSame(2, LedgerEntry::whereNotNull('partner_offer_id')->count(), 'the tip stays with the company');

        $this->assertSame(120.0, app(ProviderPayouts::class)->balance($this->ana)['pending']);
        $this->assertSame(285.0 - 120.0, app(ProviderPayouts::class)->balance($this->company)['pending']);
    }

    public function test_a_pro_still_leading_from_an_old_offer_gets_the_fee_and_tip(): void
    {
        $this->makeLeadFromOldOffer($this->ana);

        $this->pay(tip: 15);

        $this->assertSame('120.00', $this->ledger($this->ana, LedgerEntryType::PartnerFee));
        $this->assertSame('15.00', $this->ledger($this->ana, LedgerEntryType::PartnerTip));
        $this->assertSame('-15.00', $this->ledger($this->company, LedgerEntryType::PartnerTip));
    }

    public function test_a_helper_removed_after_arriving_gets_the_call_out_fee(): void
    {
        $this->offer([$this->ana, $this->raj]);
        $this->actingAs($this->ana, 'sanctum')->postJson("/api/v1/provider/job-offers/{$this->offerFor($this->ana)->id}/accept")->assertOk();

        $helper = JobAssignment::where('technician_id', $this->ana->id)->sole();
        $this->assertFalse($helper->is_primary);
        $this->actingAs($this->ana, 'sanctum')->postJson("/api/v1/technician/jobs/{$helper->id}/arrive")->assertOk();

        $this->actingAs($this->company, 'sanctum')->deleteJson("/api/v1/provider/requests/{$this->booking->id}/crew/{$this->ana->id}")->assertOk();

        $this->assertSame(PartnerOfferStatus::Released, $this->offerFor($this->ana)->status);
        $this->assertSame('40.00', $this->ledger($this->ana, LedgerEntryType::CalloutFee));
        $this->assertSame('-40.00', $this->ledger($this->company, LedgerEntryType::CalloutFee));

        // Released pros are not paid the job fee later.
        $this->pay();
        $this->assertNull($this->ledger($this->ana, LedgerEntryType::PartnerFee));
    }

    public function test_replacing_a_pro_who_leads_from_an_old_offer_before_they_arrive_costs_nothing(): void
    {
        $offer = $this->makeLeadFromOldOffer($this->ana);

        $this->actingAs($this->company, 'sanctum')->putJson("/api/v1/provider/requests/{$this->booking->id}/crew", ['primary_id' => $this->lead->id])->assertOk();

        $this->assertSame(PartnerOfferStatus::Released, $offer->fresh()->status);
        $this->assertSame($this->lead->id, JobAssignment::sole()->technician_id);
        $this->assertSame(0, LedgerEntry::count());
    }

    public function test_cancelling_releases_partner_pros_and_closes_open_offers(): void
    {
        $this->offer([$this->ana]);
        $this->actingAs($this->ana, 'sanctum')->postJson("/api/v1/provider/job-offers/{$this->offerFor($this->ana)->id}/accept")->assertOk();
        $assignment = $this->assignmentOf($this->ana);
        $this->actingAs($this->ana, 'sanctum')->postJson("/api/v1/technician/jobs/{$assignment->id}/arrive")->assertOk();
        $this->offer([$this->raj]);

        $this->actingAs($this->customer, 'sanctum')->postJson("/api/v1/customer/requests/{$this->booking->id}/cancel", ['reason' => 'Changed my mind'])->assertOk();

        $this->assertSame(PartnerOfferStatus::Released, $this->offerFor($this->ana)->status);
        $this->assertSame(PartnerOfferStatus::Withdrawn, $this->offerFor($this->raj)->status);
        $this->assertSame('40.00', $this->ledger($this->ana, LedgerEntryType::CalloutFee));
        $this->assertSame(JobAssignmentStatus::Declined, $assignment->fresh()->status);
    }

    public function test_web_panels_send_and_answer_offers(): void
    {
        $this->actingAs($this->company)->get(route('provider.requests.show', $this->invitation->id))
            ->assertOk()
            ->assertSee('Hire an independent pro')
            ->assertSee('Ana Pro');

        $this->actingAs($this->company)->post(route('provider.requests.partner-offers.store', $this->invitation->id), [
            'pro_ids' => [$this->ana->id], 'fee' => 99, 'callout_fee' => 20, 'expires_in_hours' => 6,
        ])->assertSessionHas('success', 'Offer sent.');

        $this->actingAs($this->ana)->get(route('provider.job-offers.index'))
            ->assertOk()
            ->assertSee('Acme Repairs')
            ->assertSee('$99.00')
            ->assertDontSee('9 Secret Lane');

        $this->actingAs($this->ana)->post(route('provider.job-offers.accept', $this->offerFor($this->ana)->id))
            ->assertSessionHas('success');

        $this->assertFalse($this->assignmentOf($this->ana)->is_primary);
    }
}
