<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The script that removes a field's error once it is edited is on every web layout, only after a failed submit.
 */
class ClearErrorsOnInputTest extends TestCase
{
    use RefreshDatabase;

    private const SCRIPT = 'const pending =';

    /**
     * @return array<string, array{string, string}>
     */
    public static function guestForms(): array
    {
        return [
            'customer portal' => ['/login', '/login'],
            'partner login' => ['/partners/login', '/partners/login'],
            'admin login' => ['/admin/login', '/admin/login'],
            'provider signup' => ['/register/provider', '/register/provider'],
        ];
    }

    #[DataProvider('guestForms')]
    public function test_guest_forms_get_the_script_only_with_errors(string $page, string $action): void
    {
        $this->withoutVite();

        $this->get($page)->assertOk()->assertDontSee(self::SCRIPT, false);

        $this->from($page)->followingRedirects()->post($action, [])->assertOk()->assertSee(self::SCRIPT, false);
    }

    public function test_admin_panel_forms_get_the_script_and_a_removable_summary(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->from('/admin/customers/create')->followingRedirects()->post('/admin/customers', [])
            ->assertOk()
            ->assertSee(self::SCRIPT, false)
            ->assertSee('data-error-summary', false);
    }
}
