<?php

namespace Tests\Feature;

use App\Enums\ProviderDocumentType;
use App\Enums\ProviderType;
use App\Enums\UserRole;
use App\Mail\ProviderRegisteredAdminMail;
use App\Models\EmailOtp;
use App\Models\ProviderDocument;
use App\Models\ProviderProfile;
use App\Models\ServiceCategory;
use App\Models\TechnicianProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Companies (with technicians) and independent pros (one person doing the jobs): registration with
 * documents, approval, team rules, upgrading, and how customers see them.
 */
class ProviderTypesTest extends TestCase
{
    use RefreshDatabase;

    private ServiceCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Notification::fake();
        Storage::fake('local');

        $this->category = ServiceCategory::create(['name' => 'Plumbing', 'slug' => 'plumbing', 'is_active' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function individualInput(array $overrides = []): array
    {
        return $overrides + [
            'provider_type' => 'individual',
            'address' => '9 Elm St, Springfield',
            'latitude' => 39.79,
            'longitude' => -89.64,
            'service_radius_km' => 15,
            'name' => 'Sam Rivera',
            'email' => 'sam@example.com',
            'phone' => '+1 555 010 2000',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'categories' => [$this->category->id],
            'documents_government_id' => UploadedFile::fake()->create('license.pdf', 300, 'application/pdf'),
            'documents_photo' => UploadedFile::fake()->image('me.jpg'),
        ];
    }

    private function approvedProvider(ProviderType $type, string $name = 'Acme Repairs'): User
    {
        $user = User::factory()->create(['role' => UserRole::Provider, 'name' => $name]);
        ProviderProfile::create(['user_id' => $user->id, 'provider_type' => $type, 'company_name' => $name, 'is_approved' => true]);

        return $user->fresh();
    }

    // Added by an admin

    public function test_admin_adds_an_individual_who_is_verified_approved_and_their_own_technician(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->post(route('admin.providers.store'), $this->individualInput(['company_name' => 'Ignored Inc', 'commission' => 8.5]))
            ->assertRedirect(route('admin.providers.index'));

        $profile = ProviderProfile::sole();
        $this->assertSame(ProviderType::Individual, $profile->provider_type);
        $this->assertSame('Sam Rivera', $profile->company_name);
        $this->assertTrue($profile->is_approved);
        $this->assertEquals(8.5, (float) $profile->commission);
        $this->assertTrue($profile->user->hasVerifiedEmail());
        $this->assertTrue(TechnicianProfile::where('user_id', $profile->user_id)->where('provider_id', $profile->user_id)->exists());
        $this->assertEqualsCanonicalizing(
            [ProviderDocumentType::GovernmentId, ProviderDocumentType::Photo],
            $profile->documents->pluck('type')->all()
        );
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_must_give_what_each_provider_type_needs(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->post(route('admin.providers.store'), $this->individualInput(['phone' => null, 'documents_photo' => null, 'latitude' => null, 'categories' => []]))
            ->assertSessionHasErrors(['phone', 'documents_photo', 'latitude', 'categories'])
            ->assertSessionDoesntHaveErrors(['company_name', 'documents_liability_insurance']);

        $this->actingAs($admin)
            ->post(route('admin.providers.store'), $this->individualInput(['provider_type' => 'company']))
            ->assertSessionHasErrors(['company_name', 'documents_liability_insurance', 'documents_business_registration'])
            ->assertSessionDoesntHaveErrors(['documents_photo']);

        $this->assertDatabaseCount('provider_profiles', 0);
    }

    public function test_admin_cannot_add_a_company_technician_as_an_individual(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $company = $this->approvedProvider(ProviderType::Company);
        $technician = User::factory()->create(['role' => UserRole::Technician, 'email' => 'sam@example.com']);
        TechnicianProfile::create(['user_id' => $technician->id, 'provider_id' => $company->id, 'provider_profile_id' => $company->providerProfile->id]);

        $this->actingAs($admin)
            ->post(route('admin.providers.store'), $this->individualInput())
            ->assertSessionHasErrors('email');
    }

    public function test_admin_editing_an_individual_keeps_the_listing_name_in_step_and_needs_a_phone(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $provider = $this->approvedProvider(ProviderType::Individual, 'Sam Rivera');
        $url = route('admin.providers.update', $provider->providerProfile->id);
        $input = [
            'name' => 'Samuel Rivera',
            'email' => $provider->email,
            'phone' => '+1 555 010 2000',
            'address' => '9 Elm St, Springfield',
            'service_radius_km' => 15,
        ];

        $this->actingAs($admin)->get(route('admin.providers.edit', $provider->providerProfile->id))
            ->assertOk()
            ->assertSee('Independent pro')
            ->assertDontSee('name="company_name"', false);

        $this->actingAs($admin)->put($url, ['phone' => null] + $input)->assertSessionHasErrors('phone');

        $this->actingAs($admin)->put($url, ['company_name' => 'Ignored Inc'] + $input)->assertRedirect(route('admin.providers.index'));
        $this->assertSame('Samuel Rivera', $provider->providerProfile->fresh()->company_name);
        $this->assertSame('Samuel Rivera', $provider->fresh()->name);
    }

    public function test_admin_editing_a_company_still_needs_a_company_name(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $provider = $this->approvedProvider(ProviderType::Company);

        $this->actingAs($admin)->get(route('admin.providers.edit', $provider->providerProfile->id))
            ->assertOk()
            ->assertSee('name="company_name"', false);

        $this->actingAs($admin)
            ->put(route('admin.providers.update', $provider->providerProfile->id), ['name' => 'Pat', 'email' => $provider->email, 'address' => '1 Main St', 'service_radius_km' => 15])
            ->assertSessionHasErrors('company_name');
    }

    public function test_admin_cannot_give_an_individual_a_company_technicians_email(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $company = $this->approvedProvider(ProviderType::Company);
        $individual = $this->approvedProvider(ProviderType::Individual, 'Sam Rivera');
        $technician = User::factory()->create(['role' => UserRole::Technician, 'email' => 'tech@example.com']);
        TechnicianProfile::create(['user_id' => $technician->id, 'provider_id' => $company->id, 'provider_profile_id' => $company->providerProfile->id]);

        $this->actingAs($admin)
            ->put(route('admin.providers.update', $individual->providerProfile->id), [
                'name' => 'Sam Rivera', 'email' => 'tech@example.com', 'phone' => '+1 555 010 2000', 'address' => '9 Elm St', 'service_radius_km' => 15,
            ])
            ->assertSessionHasErrors('email');
    }

    // Registration

    public function test_individual_registers_with_photo_id_and_photo_under_their_own_name(): void
    {
        $this->post('/register/provider', $this->individualInput())->assertRedirect(route('provider.onboarding.verify-email'));

        $profile = ProviderProfile::sole();
        $this->assertSame(ProviderType::Individual, $profile->provider_type);
        $this->assertSame('Sam Rivera', $profile->company_name);
        $this->assertFalse($profile->is_approved);
        $this->assertEqualsCanonicalizing(
            [ProviderDocumentType::GovernmentId, ProviderDocumentType::Photo],
            $profile->documents->pluck('type')->all(),
        );
        $profile->documents->each(fn (ProviderDocument $document) => Storage::disk('local')->assertExists($document->file_path));
    }

    public function test_individual_needs_a_phone_photo_id_and_photo_but_no_company_documents(): void
    {
        $this->post('/register/provider', $this->individualInput(['phone' => null, 'documents_government_id' => null, 'documents_photo' => null]))
            ->assertSessionHasErrors(['phone', 'documents_government_id', 'documents_photo'])
            ->assertSessionDoesntHaveErrors(['company_name', 'documents_liability_insurance', 'documents_business_registration']);

        $this->assertDatabaseCount('provider_profiles', 0);
    }

    public function test_company_needs_photo_id_insurance_and_business_registration(): void
    {
        $this->post('/register/provider', $this->individualInput(['provider_type' => 'company']))
            ->assertSessionHasErrors(['company_name', 'documents_liability_insurance', 'documents_business_registration']);
    }

    public function test_photo_must_be_an_image(): void
    {
        $this->post('/register/provider', $this->individualInput(['documents_photo' => UploadedFile::fake()->create('me.pdf', 100, 'application/pdf')]))
            ->assertSessionHasErrors(['documents_photo']);
    }

    public function test_a_company_technician_cannot_register_as_an_independent_pro(): void
    {
        $company = $this->approvedProvider(ProviderType::Company);
        $technician = User::factory()->create(['role' => UserRole::Technician, 'email' => 'sam@example.com']);
        TechnicianProfile::create(['user_id' => $technician->id, 'provider_id' => $company->id, 'provider_profile_id' => $company->providerProfile->id, 'is_active' => true, 'is_approved' => true]);

        $this->post('/register/provider', $this->individualInput())->assertSessionHasErrors(['email']);

        $this->assertDatabaseMissing('users', ['email' => 'sam@example.com', 'role' => UserRole::Provider->value]);
    }

    public function test_app_registration_then_email_code_notifies_admins_and_waits_for_approval(): void
    {
        User::factory()->create(['role' => UserRole::Admin]);

        $this->post('/api/v1/provider/register', $this->individualInput(), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.provider_type', 'individual')
            ->assertJsonPath('data.requires_verification', true);

        $code = EmailOtp::where('email', 'sam@example.com')->value('otp');
        $token = $this->postJson('/api/v1/auth/verify-email-otp', ['email' => 'sam@example.com', 'role' => 'provider', 'otp' => $code])
            ->assertOk()
            ->assertJsonPath('data.user.provider.provider_type', 'individual')
            ->json('data.token');

        Mail::assertSent(ProviderRegisteredAdminMail::class);

        $this->withToken($token)->getJson('/api/v1/provider/dashboard')
            ->assertForbidden()
            ->assertJsonPath('code', 'provider_pending_approval');
    }

    public function test_app_registration_reports_missing_documents(): void
    {
        $this->post('/api/v1/provider/register', $this->individualInput(['documents_photo' => null]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['documents_photo']);
    }

    // Approval and team rules

    public function test_approving_an_independent_pro_lets_them_work_jobs_themselves(): void
    {
        $this->post('/register/provider', $this->individualInput());
        $profile = ProviderProfile::sole();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->post(route('admin.providers.toggle-approval', $profile->id))->assertRedirect();

        $this->assertTrue($profile->fresh()->is_approved);
        $this->assertTrue($profile->user->fresh()->canWorkJobs());
    }

    public function test_independent_pro_cannot_add_technicians_or_stop_doing_jobs(): void
    {
        $pro = $this->approvedProvider(ProviderType::Individual, 'Sam Rivera');

        $this->actingAs($pro, 'sanctum')->postJson('/api/v1/provider/technicians', [
            'name' => 'Helper', 'email' => 'helper@example.com', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertForbidden()->assertJsonPath('code', 'individual_provider');

        $this->actingAs($pro, 'sanctum')->putJson('/api/v1/provider/self-technician', ['enabled' => false])
            ->assertForbidden()->assertJsonPath('code', 'individual_provider');

        $this->actingAs($pro)->get(route('provider.technicians.index'))->assertRedirect(route('provider.profile.show'));

        $this->actingAs($pro, 'sanctum')->getJson('/api/v1/provider/profile')
            ->assertOk()
            ->assertJsonPath('data.provider_type', 'individual')
            ->assertJsonPath('data.can_manage_team', false);
    }

    public function test_a_company_cannot_hire_an_independent_pro(): void
    {
        $this->approvedProvider(ProviderType::Individual, 'Sam Rivera')->update(['email' => 'sam@example.com']);
        $company = $this->approvedProvider(ProviderType::Company);

        $this->actingAs($company, 'sanctum')->postJson('/api/v1/provider/technicians', [
            'name' => 'Sam', 'email' => 'sam@example.com', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertUnprocessable();

        $this->assertDatabaseMissing('users', ['email' => 'sam@example.com', 'role' => UserRole::Technician->value]);
    }

    public function test_independent_pro_can_switch_to_a_company_and_then_hire(): void
    {
        $pro = $this->approvedProvider(ProviderType::Individual, 'Sam Rivera');

        $this->actingAs($pro)->post(route('provider.profile.upgrade-to-company'), [
            'company_name' => 'Rivera Plumbing LLC',
            'business_registration' => 'EIN 12-3456789',
            'documents_liability_insurance' => UploadedFile::fake()->create('coi.pdf', 100, 'application/pdf'),
            'documents_business_registration' => UploadedFile::fake()->create('ein.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('provider.technicians.index'));

        $profile = $pro->providerProfile->fresh();
        $this->assertSame(ProviderType::Company, $profile->provider_type);
        $this->assertSame('Rivera Plumbing LLC', $profile->company_name);
        $this->assertCount(2, $profile->documents);

        $this->actingAs($pro, 'sanctum')->postJson('/api/v1/provider/technicians', [
            'name' => 'Helper', 'email' => 'helper@example.com', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertCreated();
    }

    public function test_app_can_switch_an_independent_pro_to_a_company(): void
    {
        $pro = $this->approvedProvider(ProviderType::Individual, 'Sam Rivera');

        $this->actingAs($pro, 'sanctum')->post('/api/v1/provider/profile/upgrade-to-company', [
            'company_name' => 'Rivera Plumbing LLC',
            'documents_liability_insurance' => UploadedFile::fake()->create('coi.pdf', 100, 'application/pdf'),
            'documents_business_registration' => UploadedFile::fake()->create('ein.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.provider_type', 'company')
            ->assertJsonPath('data.can_manage_team', true);

        // Already a company: nothing to switch.
        $this->actingAs($pro->fresh(), 'sanctum')->postJson('/api/v1/provider/profile/upgrade-to-company', ['company_name' => 'X'])
            ->assertForbidden();
    }

    // Documents are private

    public function test_only_admins_can_open_provider_documents(): void
    {
        $this->post('/register/provider', $this->individualInput());
        $document = ProviderDocument::where('type', 'government_id')->sole();
        $url = route('admin.providers.documents.show', [$document->provider_profile_id, $document->id]);
        auth()->logout();

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))->get($url)->assertOk();
        $this->actingAs($this->approvedProvider(ProviderType::Company))->get($url)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->get(route('admin.providers.documents.show', [$document->provider_profile_id + 99, $document->id]))
            ->assertNotFound();
    }

    public function test_admin_sees_the_type_and_the_documents_to_review(): void
    {
        $this->post('/register/provider', $this->individualInput());
        $profile = ProviderProfile::sole();
        auth()->logout();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->get(route('admin.providers.show', $profile->id))
            ->assertOk()
            ->assertSee('Independent pro')
            ->assertSee('Government-issued photo ID')
            ->assertSee('license.pdf')
            ->assertSee('Approve Independent Pro');

        $this->assertCount(0, $this->actingAs($admin)->get(route('admin.providers.index', ['type' => 'company']))->assertOk()->viewData('providers'));
        $this->assertCount(1, $this->actingAs($admin)->get(route('admin.providers.index', ['type' => 'individual']))->assertOk()->viewData('providers'));
    }
}
