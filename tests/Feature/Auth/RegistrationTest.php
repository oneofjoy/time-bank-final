<?php

namespace Tests\Feature\Auth;

use App\Enums\AccountRole;
use App\Enums\CreditMovement;
use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Sample registration passphrase';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_can_open_the_registered_account_form_with_a_csrf_token(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create your account')
            ->assertSee('name="_token"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_registration_is_atomic_and_creates_one_grant_using_the_configured_amount(): void
    {
        config(['timebank.starter_credit_minutes' => 90]);
        $this->withSession(['verification' => 'kept']);
        $sessionId = session()->getId();
        $response = $this->post(route('register.store'), $this->registration([
            'username' => 'Demo_Member',
            'email' => 'DEMO@timebank.example.test',
            'role' => 'admin',
            'available_minutes' => 9000,
        ]));

        $response->assertRedirectToRoute('workspace')->assertSessionHas('status', 'Your TimeBank account is ready.');
        $this->assertNotSame($sessionId, session()->getId());
        $member = User::firstOrFail();
        $this->assertAuthenticatedAs($member);
        $this->assertSame('demo_member', $member->username);
        $this->assertSame('demo@timebank.example.test', $member->email);
        $this->assertSame(AccountRole::Member, $member->role);
        $this->assertNotSame(self::PASSWORD, $member->password);
        $this->assertTrue(Hash::check(self::PASSWORD, $member->password));
        $this->assertSame($member->id, $member->profile->user_id);
        $this->assertSame(90, $member->wallet->available_minutes);
        $this->assertSame(0, $member->wallet->reserved_minutes);
        $entry = $member->wallet->transactions()->sole();
        $this->assertSame(CreditMovement::StarterGrant, $entry->type);
        $this->assertSame(90, $entry->available_delta_minutes);
        $this->assertSame(0, $entry->reserved_delta_minutes);
        $this->assertNull($entry->booking_id);

        $this->get(route('workspace'))->assertOk()->assertSee('Your TimeBank account is ready.')->assertSee('1.5');
        $this->expectException(QueryException::class);
        CreditTransaction::forceCreate([
            'wallet_id' => $member->wallet->id,
            'type' => CreditMovement::StarterGrant,
            'available_delta_minutes' => 90,
            'reserved_delta_minutes' => 0,
        ]);
    }

    public function test_existing_email_is_rejected_after_case_normalization(): void
    {
        User::factory()->create(['email' => 'demo@timebank.example.test']);

        $this->from(route('register'))->post(route('register.store'), $this->registration(['email' => 'DEMO@timebank.example.test']))
            ->assertRedirectToRoute('register')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('credit_transactions', 0);
    }

    public function test_registration_hashes_password_even_when_it_looks_like_a_bcrypt_hash(): void
    {
        $password = Hash::make(self::PASSWORD);
        $this->post(route('register.store'), $this->registration([
            'password' => $password, 'password_confirmation' => $password,
        ]))->assertRedirectToRoute('workspace');

        $stored = User::sole()->getAuthPassword();
        $this->assertNotSame($password, $stored);
        $this->assertTrue(Hash::check($password, $stored));
        $this->assertFalse(Hash::check(self::PASSWORD, $stored));
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson(route('register.store'))->assertUnprocessable();
        }
        $this->postJson(route('register.store'), $this->registration())->assertTooManyRequests();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_existing_username_is_rejected_after_case_normalization(): void
    {
        User::factory()->create(['username' => 'demo_member']);

        $this->from(route('register'))->post(route('register.store'), $this->registration(['username' => 'DEMO_MEMBER']))
            ->assertRedirectToRoute('register')->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('credit_transactions', 0);
    }

    public function test_invalid_fields_and_passwords_are_rejected_without_creating_records(): void
    {
        $this->post(route('register.store'), $this->registration([
            'name' => '',
            'username' => 'not allowed!',
            'email' => 'invalid',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]))->assertSessionHasErrors(['name', 'username', 'email', 'password']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_confirmation_is_checked_and_password_fields_stay_empty(): void
    {
        $this->from(route('register'))->post(route('register.store'), $this->registration([
            'password_confirmation' => 'Different temporary password',
            'role' => 'admin',
        ]))->assertRedirectToRoute('register')
            ->assertSessionHasErrors('password')
            ->assertSessionHas('_old_input.name', 'Demo Member')
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation')
            ->assertSessionMissing('_old_input.role');

        $this->get(route('register'))
            ->assertOk()->assertSee('value="demo_member"', false)
            ->assertDontSee(self::PASSWORD)
            ->assertDontSee('Different temporary password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_bcrypt_byte_limit_is_validated_for_multibyte_passwords(): void
    {
        $password = str_repeat('é', 37);
        $this->post(route('register.store'), $this->registration([
            'password' => $password,
            'password_confirmation' => $password,
        ]))->assertSessionHasErrors(['password' => 'The password must be no longer than 72 bytes.']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_ledger_failure_rolls_back_account_profile_and_wallet_creation(): void
    {
        DB::unprepared("CREATE TRIGGER test_reject_starter_grant BEFORE INSERT ON credit_transactions
            BEGIN SELECT RAISE(ABORT, 'Test ledger failure'); END");

        $this->from(route('register'))->post(route('register.store'), $this->registration())
            ->assertRedirectToRoute('register')
            ->assertSessionHasErrors('registration')
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest();
        foreach (['users', 'user_profiles', 'wallets', 'credit_transactions'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    private function registration(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Demo Member',
            'username' => 'demo_member',
            'email' => 'demo@timebank.example.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ];
    }
}
