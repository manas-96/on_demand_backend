<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Smoke test: every customer portal page renders with its preview data.
 */
class CustomerPortalViewsTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function pages(): array
    {
        return [
            'home' => ['/', 'Reliable help for every job around your home.'],
            'home signed in' => ['/?signed_in=1', 'Book a service'],
            'services' => ['/services', 'All services'],
            'services filtered' => ['/services?group=outdoor', 'Lawn &amp; garden'],
            'category' => ['/services/plumbing', 'Choose a service'],
            'booking form' => ['/book/leak-repair', 'Booking summary'],
            'deposit checkout' => ['/bookings/GAH-10482/deposit', 'Pay your booking deposit'],
            'request sent' => ['/bookings/GAH-10482/confirmed', 'finding your pro'],
            'login' => ['/login', 'Welcome back'],
            'signup' => ['/signup', 'Create your account'],
            'verify code' => ['/verify', 'Check your email'],
            'forgot password' => ['/forgot-password', 'Forgot your password?'],
            'reset password' => ['/reset-password', 'Set a new password'],
            'bookings' => ['/bookings', 'My bookings'],
            'bookings completed tab' => ['/bookings?tab=completed', 'Faucet replacement'],
            'bookings cancelled tab' => ['/bookings?tab=cancelled', 'Gutter cleaning'],
            'booking quote pending' => ['/bookings/GAH-10482', 'Approve quote'],
            'booking quote approved' => ['/bookings/GAH-10482?quote=approved', 'Quote approved.'],
            'booking quote rejected' => ['/bookings/GAH-10482?quote=rejected', 'Quote rejected.'],
            'booking balance due' => ['/bookings/GAH-10421', 'Pay the remaining balance'],
            'booking paid' => ['/bookings/GAH-10421?paid=1', 'received'],
            'invoice' => ['/bookings/GAH-10421/invoice', 'INV-2026-00482'],
            'chat' => ['/bookings/GAH-10482/chat', 'Type a message'],
            'notifications' => ['/notifications', 'Mark all as read'],
            'notifications unread' => ['/notifications?filter=unread', 'Your quote is ready'],
            'profile' => ['/account/profile', 'Notification preferences'],
            'addresses' => ['/account/addresses', 'Add a new address'],
            'support' => ['/help', 'Open a new ticket'],
            'support ticket' => ['/help/TKT-2208', 'Ticket details'],
        ];
    }

    #[DataProvider('pages')]
    public function test_customer_page_renders(string $uri, string $expectedText): void
    {
        $this->withoutVite();

        $this->get($uri)->assertOk()->assertSee($expectedText, false);
    }

    public function test_quote_approval_stub_returns_to_booking(): void
    {
        $this->post('/bookings/GAH-10482/quote/approve')
            ->assertRedirect('/bookings/GAH-10482?quote=approved');
    }

    public function test_partner_sign_in_moved_to_partners(): void
    {
        $this->get('/partners')->assertOk()->assertSee('Sign In to Portal');
    }
}
