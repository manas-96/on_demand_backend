<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\EmailOtp;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Notifications\ResetPasswordOtpNotification;
use App\Notifications\VerifyEmailOtpNotification;
use App\Services\CustomerSignupLimit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerWebAuthTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'jordan@example.com';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
    }

    private function account(UserRole $role, string $password = 'secret-pass', array $attributes = []): User
    {
        return User::factory()->create([
            'email' => self::EMAIL,
            'role' => $role,
            'password' => Hash::make($password),
        ] + $attributes);
    }

    private function bookableService(string $slug): ServiceCategory
    {
        $category = ServiceCategory::create(['name' => 'Plumbing', 'slug' => 'plumbing-category', 'is_active' => true, 'minimum_booking_charge' => 49]);

        return ServiceCategory::create(['parent_id' => $category->id, 'name' => 'Leak Repair', 'slug' => $slug, 'is_active' => true]);
    }

    private function codeFor(User $user): string
    {
        return EmailOtp::forUser($user)->value('otp');
    }

    // Sign-up

    public function test_signup_creates_an_unverified_customer_and_emails_a_code(): void
    {
        $this->post('/signup', [
            'name' => 'Jordan Lee',
            'email' => self::EMAIL,
            'phone' => '5550102030',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            'terms' => '1',
        ])->assertRedirect('/verify');

        $customer = User::where('email', self::EMAIL)->sole();
        $this->assertSame(UserRole::Customer, $customer->role);
        $this->assertNull($customer->email_verified_at);
        $this->assertGuest();
        Notification::assertSentTo($customer, VerifyEmailOtpNotification::class);

        $this->get('/verify')->assertOk()->assertSee('jo•••@example.com');

        $this->post('/verify', ['code' => $this->codeFor($customer)])
            ->assertRedirect('/')
            ->assertSessionHas('status', 'Welcome to Grab A Hand, Jordan! Your account is ready.');

        $this->assertAuthenticatedAs($customer);
        $this->assertNotNull($customer->fresh()->email_verified_at);
    }

    public function test_signup_is_allowed_when_the_email_already_has_a_provider_account(): void
    {
        $this->account(UserRole::Provider);

        $this->post('/signup', [
            'name' => 'Jordan Lee',
            'email' => self::EMAIL,
            'phone' => '5550102030',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            'terms' => '1',
        ])->assertRedirect('/verify');

        $this->assertSame(2, User::where('email', self::EMAIL)->count());
    }

    public function test_signup_rejects_an_email_that_already_has_a_customer_account(): void
    {
        $this->account(UserRole::Customer);

        $this->post('/signup', [
            'name' => 'Jordan Lee',
            'email' => self::EMAIL,
            'phone' => '5550102030',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            'terms' => '1',
        ])->assertSessionHasErrors(['email' => 'There is already a customer account with this email. Log in instead.']);
    }

    public function test_signup_requires_accepting_the_terms(): void
    {
        $this->post('/signup', [
            'name' => 'Jordan Lee',
            'email' => self::EMAIL,
            'phone' => '5550102030',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
        ])->assertSessionHasErrors('terms');

        $this->assertDatabaseCount('users', 0);
    }

    // Login

    public function test_customer_login_asks_for_an_emailed_code_before_signing_in(): void
    {
        $customer = $this->account(UserRole::Customer, attributes: ['remember_token' => null]);

        $this->post('/login', ['email' => self::EMAIL, 'password' => 'secret-pass', 'remember' => '1'])
            ->assertRedirect('/verify');
        $this->assertGuest();
        Notification::assertSentTo($customer, VerifyEmailOtpNotification::class);

        $this->post('/verify', ['code' => $this->codeFor($customer)])
            ->assertRedirect('/')
            ->assertSessionHas('status', 'Welcome back, '.strtok($customer->name, ' ').'!');

        $this->assertAuthenticatedAs($customer);
        $this->assertNotNull($customer->fresh()->getRememberToken());
    }

    public function test_wrong_code_is_rejected_and_counts_an_attempt(): void
    {
        $customer = $this->account(UserRole::Customer);
        $this->post('/login', ['email' => self::EMAIL, 'password' => 'secret-pass']);

        $wrongCode = $this->codeFor($customer) === '000000' ? '111111' : '000000';

        $this->from('/verify')->post('/verify', ['code' => $wrongCode])
            ->assertRedirect('/verify')
            ->assertSessionHasErrors(['code' => 'Invalid verification code. Please check and try again.']);

        $this->assertGuest();
        $this->assertSame(1, EmailOtp::forUser($customer)->value('attempts'));
    }

    public function test_verify_page_needs_a_login_in_progress(): void
    {
        $this->get('/verify')->assertRedirect('/login');
    }

    public function test_resending_a_code_waits_for_the_cooldown(): void
    {
        $this->account(UserRole::Customer);
        $this->post('/login', ['email' => self::EMAIL, 'password' => 'secret-pass']);

        $this->from('/verify')->post('/verify/resend')->assertSessionHasErrors('code');

        $this->travel(61)->seconds();

        $this->from('/verify')->post('/verify/resend')->assertSessionHas('status', 'We sent you a new code.');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->account(UserRole::Customer);

        $this->from('/login')->post('/login', ['email' => self::EMAIL, 'password' => 'wrong-pass'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'The provided credentials do not match our records.']);
    }

    public function test_deactivated_customer_cannot_log_in(): void
    {
        $this->account(UserRole::Customer, attributes: ['is_active' => false]);

        $this->post('/login', ['email' => self::EMAIL, 'password' => 'secret-pass'])
            ->assertSessionHasErrors(['email' => 'Your account has been deactivated. Please contact support.']);
    }

    public function test_technician_is_pointed_to_the_technician_app(): void
    {
        $this->account(UserRole::Technician);

        $this->post('/login', ['email' => self::EMAIL, 'password' => 'secret-pass'])
            ->assertSessionHasErrors(['email' => 'Technicians sign in with the Grab A Hand technician app.']);
    }

    // Customers only

    public function test_provider_is_pointed_to_the_provider_login(): void
    {
        $this->account(UserRole::Provider);

        $this->post('/login', ['email' => self::EMAIL, 'password' => 'secret-pass'])
            ->assertSessionHasErrors(['email' => 'This login is for customers. Service providers sign in on the provider login page.']);
        $this->assertGuest();
    }

    public function test_same_email_and_password_for_customer_and_provider_opens_only_the_customer_account(): void
    {
        $customer = $this->account(UserRole::Customer);
        $this->account(UserRole::Provider);

        $this->post('/login', ['email' => self::EMAIL, 'password' => 'secret-pass'])->assertRedirect('/verify');
        Notification::assertSentTo($customer, VerifyEmailOtpNotification::class);

        $this->post('/verify', ['code' => $this->codeFor($customer)]);
        $this->assertAuthenticatedAs($customer);
    }

    public function test_admins_cannot_sign_in_on_the_customer_login(): void
    {
        $this->account(UserRole::Admin);

        $this->post('/login', ['email' => self::EMAIL, 'password' => 'secret-pass'])
            ->assertSessionHasErrors(['email' => 'The provided credentials do not match our records.']);
        $this->assertGuest();
    }

    public function test_the_account_picker_is_gone(): void
    {
        $this->post('/login/account', ['role' => 'provider'])->assertNotFound();
    }

    // Sign-up limits

    public function test_mistakes_do_not_use_up_signups(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->post('/signup', ['name' => 'Jordan Lee', 'email' => self::EMAIL, 'password' => 'short'])->assertSessionHasErrors();
        }

        $this->post('/signup', $this->signupInput())->assertRedirect('/verify');
    }

    public function test_one_network_can_create_five_accounts_an_hour(): void
    {
        for ($i = 1; $i <= CustomerSignupLimit::MAX_ACCOUNTS; $i++) {
            $this->post('/signup', $this->signupInput(['email' => "person{$i}@example.com", 'phone' => "555000000{$i}"]))->assertRedirect('/verify');
            auth()->logout();
            session()->flush();
        }

        $this->post('/signup', $this->signupInput(['email' => 'one-more@example.com', 'phone' => '5559998888']))
            ->assertSessionHasErrors(['email' => 'Too many accounts were created from this network. Please try again in 60 minutes.']);
        $this->assertDatabaseMissing('users', ['email' => 'one-more@example.com']);

        // The app's sign-up shares the same allowance.
        $this->postJson('/api/v1/auth/register', $this->signupInput(['email' => 'app@example.com', 'phone' => '5557776666']))
            ->assertStatus(429)
            ->assertJsonPath('success', false);

        $this->travel(61)->minutes();
        $this->post('/signup', $this->signupInput(['email' => 'one-more@example.com', 'phone' => '5559998888']))->assertRedirect('/verify');
    }

    /**
     * @return array<string, string>
     */
    private function signupInput(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Jordan Lee',
            'email' => self::EMAIL,
            'phone' => '5550102030',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            'terms' => '1',
        ];
    }

    // Booking as a guest

    public function test_guest_opening_the_booking_form_logs_in_and_lands_on_it(): void
    {
        $this->bookableService('leak-repair');
        $customer = $this->account(UserRole::Customer);

        $this->get('/book/leak-repair')->assertRedirect('/login?intent=booking');
        $this->post('/login', ['email' => self::EMAIL, 'password' => 'secret-pass', 'intent' => 'booking'])->assertRedirect('/verify');
        $this->post('/verify', ['code' => $this->codeFor($customer)])->assertRedirect('/book/leak-repair');

        $this->get('/book/leak-repair')->assertOk()->assertSee('Continue to payment');
    }

    public function test_guest_booking_submit_saves_the_form_and_asks_to_log_in(): void
    {
        $this->post('/book/leak-repair', ['title' => 'Leak under the sink', 'description' => 'Dripping all night'])
            ->assertRedirect('/login?intent=booking');

        $this->get('/login?intent=booking')
            ->assertOk()
            ->assertSee('Log in to book a service')
            ->assertSee('name="intent" value="booking"', false);
    }

    public function test_after_logging_in_the_guest_returns_to_the_booking_form_with_their_answers(): void
    {
        $this->bookableService('leak-repair');
        $customer = $this->account(UserRole::Customer);
        $this->account(UserRole::Provider);

        $this->post('/book/leak-repair', ['title' => 'Leak under the sink', 'description' => 'Dripping all night']);

        // Logging in to book skips the account choice: only the customer account counts.
        $this->post('/login', ['email' => self::EMAIL, 'password' => 'secret-pass', 'intent' => 'booking'])
            ->assertRedirect('/verify');

        $this->post('/verify', ['code' => $this->codeFor($customer)])->assertRedirect('/book/leak-repair');

        $this->get('/book/leak-repair')
            ->assertOk()
            ->assertSee('Dripping all night');

        // The saved answers are used once.
        $this->get('/book/leak-repair')->assertDontSee('Dripping all night');
    }

    public function test_logging_in_to_book_without_a_customer_account_says_so(): void
    {
        $this->account(UserRole::Provider);

        $this->post('/login', ['email' => self::EMAIL, 'password' => 'secret-pass', 'intent' => 'booking'])
            ->assertSessionHasErrors(['email' => 'There is no customer account for this email yet. Create one to book a service.']);
        $this->assertGuest();
    }

    // Access

    public function test_guests_are_sent_to_login_for_account_pages(): void
    {
        $this->get('/bookings')->assertRedirect('/login');
        $this->get('/account/profile')->assertRedirect('/login');
    }

    public function test_provider_session_must_log_in_as_customer_for_customer_pages(): void
    {
        $this->actingAs($this->account(UserRole::Provider))
            ->get('/bookings')
            ->assertRedirect('/login')
            ->assertSessionHas('status', 'Log in with your customer account to continue.');

        $this->get('/login')->assertOk();
    }

    public function test_signed_in_customer_skips_the_login_page(): void
    {
        $this->actingAs($this->account(UserRole::Customer))->get('/login')->assertRedirect('/');
    }

    public function test_deactivated_customer_is_signed_out_of_account_pages(): void
    {
        $this->actingAs($this->account(UserRole::Customer, attributes: ['is_active' => false]))
            ->get('/bookings')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    // Forgot password

    public function test_forgot_password_resets_with_the_emailed_code(): void
    {
        $customer = $this->account(UserRole::Customer, 'old-pass');
        $customer->createToken('mobile_device_token');

        $this->post('/forgot-password', ['email' => self::EMAIL])->assertRedirect('/reset-password');
        Notification::assertSentTo($customer, ResetPasswordOtpNotification::class);

        $this->get('/reset-password')->assertOk()->assertSee('jo•••@example.com');

        $this->post('/reset-password', [
            'code' => $this->codeFor($customer),
            'password' => 'new-secret-pass',
            'password_confirmation' => 'new-secret-pass',
        ])->assertRedirect('/login')->assertSessionHas('status', 'Password updated. Log in with your new password.');

        $this->assertTrue(Hash::check('new-secret-pass', $customer->fresh()->password));
        $this->assertSame(0, $customer->tokens()->count());
    }

    public function test_forgot_password_only_resets_the_customer_account(): void
    {
        $customer = $this->account(UserRole::Customer, 'old-pass');
        $provider = $this->account(UserRole::Provider, 'provider-pass');

        $this->post('/forgot-password', ['email' => self::EMAIL]);
        $this->post('/reset-password', [
            'code' => $this->codeFor($customer),
            'password' => 'new-secret-pass',
            'password_confirmation' => 'new-secret-pass',
        ]);

        $this->assertTrue(Hash::check('provider-pass', $provider->fresh()->password));
    }

    public function test_forgot_password_for_an_unknown_email(): void
    {
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHasErrors(['email' => 'No customer account found with this email address.']);
    }

    public function test_reset_password_page_needs_a_reset_in_progress(): void
    {
        $this->get('/reset-password')->assertRedirect('/forgot-password');
    }

    // Profile

    public function test_customer_can_update_name_and_phone(): void
    {
        $customer = $this->account(UserRole::Customer);
        // The same phone on the person's provider account does not block it.
        $this->account(UserRole::Provider, attributes: ['phone' => '5559990000']);

        $this->actingAs($customer)->put('/account/profile', ['name' => 'Jordan Q Lee', 'phone' => '5559990000'])
            ->assertSessionHas('status', 'Profile saved.');

        $this->assertSame('Jordan Q Lee', $customer->fresh()->name);
        $this->assertSame('5559990000', $customer->fresh()->phone);
    }

    public function test_phone_used_by_another_customer_is_rejected(): void
    {
        User::factory()->create(['phone' => '5559990000']);

        $this->actingAs($this->account(UserRole::Customer))
            ->put('/account/profile', ['name' => 'Jordan', 'phone' => '5559990000'])
            ->assertSessionHasErrors('phone');
    }

    public function test_customer_can_upload_and_remove_a_photo(): void
    {
        Storage::fake('public');
        $customer = $this->account(UserRole::Customer);

        $this->actingAs($customer)->post('/account/avatar', ['avatar' => UploadedFile::fake()->image('me.jpg')])
            ->assertSessionHas('status', 'Photo updated.');

        $path = $customer->fresh()->avatar;
        Storage::disk('public')->assertExists($path);

        $this->get('/account/profile')->assertSee(Storage::disk('public')->url($path));

        $this->delete('/account/avatar')->assertSessionHas('status', 'Photo removed.');
        Storage::disk('public')->assertMissing($path);
        $this->assertNull($customer->fresh()->avatar);
    }

    public function test_changing_password_needs_the_current_one(): void
    {
        $customer = $this->account(UserRole::Customer, 'old-pass');

        $this->actingAs($customer)->put('/account/password', [
            'current_password' => 'wrong-pass',
            'password' => 'new-secret-pass',
            'password_confirmation' => 'new-secret-pass',
        ])->assertSessionHasErrors(['current_password' => 'Your current password is incorrect.']);

        $this->put('/account/password', [
            'current_password' => 'old-pass',
            'password' => 'new-secret-pass',
            'password_confirmation' => 'new-secret-pass',
        ])->assertSessionHas('status', 'Password updated.');

        $this->assertTrue(Hash::check('new-secret-pass', $customer->fresh()->password));
    }

    public function test_profile_shows_the_signed_in_customer(): void
    {
        $customer = $this->account(UserRole::Customer, attributes: ['name' => 'Priya Sharma', 'phone' => '5551234567']);

        $this->actingAs($customer)->get('/account/profile')
            ->assertOk()
            ->assertSee('Priya Sharma')
            ->assertSee('5551234567')
            ->assertSee(self::EMAIL);
    }

    // Logout

    public function test_customer_can_log_out(): void
    {
        $this->actingAs($this->account(UserRole::Customer))
            ->post('/account/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_log_out_everywhere_revokes_app_tokens_too(): void
    {
        $customer = $this->account(UserRole::Customer);
        $customer->createToken('mobile_device_token');

        $this->actingAs($customer)->post('/account/logout-everywhere')
            ->assertRedirect('/login')
            ->assertSessionHas('status', 'You have been logged out on all devices.');

        $this->assertGuest();
        $this->assertSame(0, $customer->tokens()->count());
    }
}
