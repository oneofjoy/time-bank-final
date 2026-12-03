<?php

namespace Tests\Feature\Auth;

use App\Enums\AccountRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Sample login passphrase';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_can_open_login_and_protected_endpoints_require_authentication(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('name="_token"', false);
        $this->get(route('workspace'))->assertRedirectToRoute('login');
        $this->post(route('logout'))->assertRedirectToRoute('login');
        $this->get(route('logout'))->assertMethodNotAllowed();
    }

    public static function loginIdentifiers(): array
    {
        return ['email' => ['EMAIL@timebank.example.test'], 'username' => ['LOGIN_MEMBER']];
    }

    #[DataProvider('loginIdentifiers')]
    public function test_can_log_in_with_email_or_username(string $identifier): void
    {
        $member = $this->member();
        $this->withSession(['active' => true]);
        $sessionId = session()->getId();
        $this->post(route('login.store'), ['identifier' => $identifier, 'password' => self::PASSWORD])
            ->assertRedirectToRoute('workspace')->assertSessionHas('status');

        $this->assertNotSame($sessionId, session()->getId());
        $this->assertAuthenticatedAs($member);
    }

    public function test_invalid_credentials_use_generic_feedback_and_only_keep_the_identifier(): void
    {
        $this->member();
        $message = 'The email or username and password do not match.';

        foreach (['login_member', 'unknown_member'] as $identifier) {
            $this->from(route('login'))->post(route('login.store'), ['identifier' => $identifier, 'password' => 'Wrong passphrase'])
                ->assertRedirectToRoute('login')
                ->assertSessionHasErrors(['identifier' => $message])
                ->assertSessionHas('_old_input.identifier', $identifier)
                ->assertSessionMissing('_old_input.password');
            $this->assertGuest();
        }

        $this->get(route('login'))->assertOk()->assertSee($message)->assertDontSee('Wrong passphrase');
    }

    public function test_login_is_rate_limited_by_normalized_identifier_and_ip(): void
    {
        $this->freezeTime();
        $member = $this->member();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))->post(route('login.store'), ['identifier' => 'LOGIN_MEMBER', 'password' => 'Wrong passphrase'])
                ->assertSessionHasErrors(['identifier' => 'The email or username and password do not match.']);
        }

        $this->from(route('login'))->post(route('login.store'), ['identifier' => 'login_member', 'password' => self::PASSWORD])
            ->assertSessionHasErrors(['identifier' => 'Too many sign-in attempts. Try again in 60 seconds.']);
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post(route('login.store'), ['identifier' => 'login_member', 'password' => self::PASSWORD])
            ->assertRedirectToRoute('workspace');
        $this->assertAuthenticatedAs($member);
    }

    public function test_login_preserves_a_same_origin_intended_destination(): void
    {
        $this->member();
        $this->get('/app?tab=credits')->assertRedirectToRoute('login');

        $this->post(route('login.store'), ['identifier' => 'login_member', 'password' => self::PASSWORD])
            ->assertRedirect()->assertHeader('Location', '/app?tab=credits')
            ->assertSessionMissing('url.intended');
    }

    public static function externalDestinations(): array
    {
        return [
            'external URL' => ['https://other.example.test/app'],
            'protocol-relative URL' => ['//other.example.test/app'],
            'mixed slashes' => ['/\\other.example.test/app'],
            'header control characters' => ["/app\r\nLocation: https://other.example.test"],
        ];
    }

    #[DataProvider('externalDestinations')]
    public function test_login_discards_unsafe_intended_destinations(string $destination): void
    {
        $this->member();

        $this->withSession(['url.intended' => $destination])
            ->post(route('login.store'), ['identifier' => 'login_member', 'password' => self::PASSWORD])
            ->assertRedirectToRoute('workspace')->assertSessionMissing('url.intended');
    }

    public function test_authenticated_users_access_workspace_and_skip_guest_forms(): void
    {
        $member = $this->member();
        $member->wallet()->forceCreate(['available_minutes' => 60]);

        $this->actingAs($member)->get(route('workspace'))
            ->assertOk()->assertSee($member->name)->assertSee('aria-label="1 available Time Credit"', false)->assertSee('Available Time Credits');
        $this->get(route('login'))->assertRedirectToRoute('workspace');
        $this->get(route('register'))->assertRedirectToRoute('workspace');
        $this->post(route('register.store'))->assertRedirectToRoute('workspace');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_logout_invalidates_authentication_and_rotates_the_csrf_token(): void
    {
        $this->actingAs($this->member())->withSession(['verification' => 'remove']);
        $token = session()->token();
        $sessionId = session()->getId();

        $this->post(route('logout'))->assertRedirectToRoute('home')->assertSessionMissing('verification');

        $this->assertGuest();
        $this->assertNotSame($token, session()->token());
        $this->assertNotSame($sessionId, session()->getId());
        $this->get(route('workspace'))->assertRedirectToRoute('login');
    }

    public function test_only_administrators_can_pass_the_admin_gate(): void
    {
        Route::middleware(['web', 'auth', 'can:access-admin'])
            ->get('/__test-admin', fn () => 'Authorized');

        $this->get('/__test-admin')->assertRedirectToRoute('login');
        $this->actingAs($this->member())->get('/__test-admin')->assertForbidden();
        $admin = User::factory()->create(['role' => AccountRole::Admin]);
        $this->actingAs($admin)->get('/__test-admin')->assertOk()->assertSee('Authorized');
    }

    private function member(): User
    {
        return User::factory()->create([
            'username' => 'login_member',
            'email' => 'email@timebank.example.test',
            'password' => self::PASSWORD,
        ]);
    }
}
