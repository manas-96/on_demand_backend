<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Firebase custom tokens: signed by the service account, for the signed-in user, in the format
 * Firebase Authentication accepts. A throwaway key pair stands in for the real service account.
 */
class FirebaseTokenTest extends TestCase
{
    use RefreshDatabase;

    private const SERVICE_EMAIL = 'firebase-adminsdk@test-project.iam.gserviceaccount.com';

    private string $publicKey;

    private string $credentialsPath;

    protected function setUp(): void
    {
        parent::setUp();

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $privateKey);
        $this->publicKey = openssl_pkey_get_details($key)['key'];

        $this->credentialsPath = tempnam(sys_get_temp_dir(), 'firebase-sa-');
        file_put_contents($this->credentialsPath, json_encode([
            'type' => 'service_account', 'project_id' => 'test-project',
            'private_key' => $privateKey, 'client_email' => self::SERVICE_EMAIL,
        ]));

        config(['services.firebase.credentials' => $this->credentialsPath, 'services.firebase.project_id' => 'test-project']);
    }

    protected function tearDown(): void
    {
        @unlink($this->credentialsPath);

        parent::tearDown();
    }

    /**
     * Verify the JWT signature with the test public key and return its claims.
     *
     * @return array<string, mixed>
     */
    private function verifiedClaims(TestResponse $response): array
    {
        [$header, $payload, $signature] = explode('.', $response->json('data.token'));
        $decode = fn (string $part): string => base64_decode(strtr($part, '-_', '+/'));

        $this->assertSame(1, openssl_verify($header.'.'.$payload, $decode($signature), $this->publicKey, OPENSSL_ALGO_SHA256), 'Token signature does not verify.');
        $this->assertSame(['alg' => 'RS256', 'typ' => 'JWT'], json_decode($decode($header), true));

        return json_decode($decode($payload), true);
    }

    public function test_app_user_gets_a_custom_token_for_their_own_account(): void
    {
        $this->freezeTime();
        $customer = User::factory()->create(['role' => UserRole::Customer]);

        $response = $this->actingAs($customer, 'sanctum')->postJson('/api/v1/firebase/token')
            ->assertOk()
            ->assertJsonPath('data.uid', (string) $customer->id)
            ->assertJsonPath('data.role', 'customer')
            ->assertJsonPath('data.project_id', 'test-project')
            ->assertJsonPath('data.expires_in', 3600);

        $claims = $this->verifiedClaims($response);

        $this->assertSame(self::SERVICE_EMAIL, $claims['iss']);
        $this->assertSame(self::SERVICE_EMAIL, $claims['sub']);
        $this->assertSame('https://identitytoolkit.googleapis.com/google.identity.identitytoolkit.v1.IdentityToolkit', $claims['aud']);
        $this->assertSame((string) $customer->id, $claims['uid']);
        $this->assertSame(['role' => 'customer', 'user_id' => $customer->id], $claims['claims']);
        $this->assertSame(now()->getTimestamp(), $claims['iat']);
        $this->assertSame(3600, $claims['exp'] - $claims['iat']);
    }

    public function test_each_role_account_signs_in_as_itself(): void
    {
        // Same email, two accounts: each gets its own Firebase uid and role.
        $customer = User::factory()->create(['email' => 'sam@example.com', 'role' => UserRole::Customer]);
        $technician = User::factory()->create(['email' => 'sam@example.com', 'role' => UserRole::Technician]);

        $claims = $this->verifiedClaims($this->actingAs($technician, 'sanctum')->postJson('/api/v1/firebase/token')->assertOk());

        $this->assertSame((string) $technician->id, $claims['uid']);
        $this->assertNotSame((string) $customer->id, $claims['uid']);
        $this->assertSame('technician', $claims['claims']['role']);
    }

    public function test_app_request_without_a_login_is_refused(): void
    {
        $this->postJson('/api/v1/firebase/token')->assertUnauthorized();
    }

    public function test_deactivated_accounts_get_no_token(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/firebase/token')
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account is deactivated.')
            ->assertJsonMissingPath('data.token');
    }

    public function test_web_panel_session_gets_a_token(): void
    {
        $provider = User::factory()->create(['role' => UserRole::Provider]);

        $claims = $this->verifiedClaims($this->actingAs($provider)->postJson('/firebase/token')->assertOk());

        $this->assertSame((string) $provider->id, $claims['uid']);
        $this->assertSame('provider', $claims['claims']['role']);
    }

    public function test_web_request_without_a_session_is_refused(): void
    {
        $this->postJson('/firebase/token')->assertUnauthorized();
    }

    public function test_missing_service_account_is_reported_without_a_token(): void
    {
        config(['services.firebase.credentials' => '/nonexistent/firebase.json']);

        $this->actingAs(User::factory()->create(), 'sanctum')->postJson('/api/v1/firebase/token')
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'Firebase sign-in is not available right now.')
            ->assertJsonMissingPath('data.token');
    }
}
