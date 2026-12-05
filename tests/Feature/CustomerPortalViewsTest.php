<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Smoke test: every customer portal page renders with its preview data.
 */
class CustomerPortalViewsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pages anyone can open.
     *
     * @return array<string, array{string, string}>
     */
    public static function guestPages(): array
    {
        return [
            'home' => ['/', 'Reliable help for every job around your home.'],
            'services' => ['/services', 'All services'],
            'login' => ['/login', 'Welcome back'],
            'signup' => ['/signup', 'Create your account'],
            'forgot password' => ['/forgot-password', 'Forgot your password?'],
        ];
    }

    /**
     * Pages that need a signed-in customer.
     *
     * @return array<string, array{string, string}>
     */
    public static function customerPages(): array
    {
        return [
            'home signed in' => ['/', 'Book a service'],
            'bookings' => ['/bookings', 'My bookings'],
            'chat' => ['/bookings/GAH-10482/chat', 'Type a message'],
            'notifications' => ['/notifications', 'No notifications yet'],
            'profile' => ['/account/profile', 'Notification preferences'],
            'addresses' => ['/account/addresses', 'Add a new address'],
        ];
    }

    #[DataProvider('guestPages')]
    public function test_guest_page_renders(string $uri, string $expectedText): void
    {
        $this->withoutVite();

        $this->get($uri)->assertOk()->assertSee($expectedText, false);
    }

    #[DataProvider('customerPages')]
    public function test_customer_page_renders(string $uri, string $expectedText): void
    {
        $this->withoutVite();

        $this->actingAs(User::factory()->create())->get($uri)->assertOk()->assertSee($expectedText, false);
    }

    public function test_partner_sign_in_moved_to_partners(): void
    {
        $this->get('/partners')->assertOk()->assertSee('Sign In to Portal');
    }
}
