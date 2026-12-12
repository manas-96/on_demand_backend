<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Js;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Web panel pages that use Firestore in the browser sign in to Firebase (custom token from
 * /firebase/token) before they start reading, so Firestore rules can be locked to signed-in users.
 */
class WebPanelFirebaseSignInTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function pages(): array
    {
        return [
            'admin support tickets' => ['admin', '/admin/support'],
            'admin support chat' => ['admin', '/admin/support/chat/TICKET1'],
            'provider support tickets' => ['provider', '/provider/support'],
            'provider support chat' => ['provider', '/provider/support/TICKET1'],
        ];
    }

    #[DataProvider('pages')]
    public function test_page_signs_in_to_firebase_before_using_firestore(string $role, string $uri): void
    {
        $user = User::factory()->create(['role' => UserRole::from($role)]);

        if ($role === 'provider') {
            ProviderProfile::create(['user_id' => $user->id, 'company_name' => 'Acme Repairs', 'is_approved' => true]);
        }

        $html = $this->actingAs($user)->get($uri)->assertOk()->getContent();

        // The SDK (including Auth) is loaded once, from the shared component.
        $this->assertSame(1, substr_count($html, 'firebase-auth-compat.js'));
        $this->assertSame(1, substr_count($html, 'firebase-firestore-compat.js'));
        $this->assertStringContainsString((string) Js::from(route('firebase.token')), $html);
        $this->assertStringContainsString('signInWithCustomToken', $html);
        $this->assertStringContainsString("const expectedUid = '{$user->id}'", $html);

        // The page's Firestore listeners are started only once sign-in has finished.
        $this->assertMatchesRegularExpression('/await window\.firebaseSignedIn;\s*(initTicketsSubscription|subscribeToTicket)\(\)/', $html);
    }
}
