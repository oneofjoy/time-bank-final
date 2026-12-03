<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const CURRENT = 'Current password 123';

    private const CHANGED = 'Changed password 456';

    public function test_account_changes_require_current_password_for_sensitive_fields_and_are_normalized(): void
    {
        $member = $this->member();
        $data = ['name' => 'Updated Name', 'username' => 'NEW_USER', 'email' => 'NEW@EXAMPLE.TEST'];
        $this->actingAs($member)->from(route('workspace.settings'))
            ->patch(route('workspace.settings.update'), $data)
            ->assertSessionHasErrorsIn('account', 'current_password')
            ->assertSessionHasInput('username', 'NEW_USER');
        $this->assertNotSame('new_user', $member->fresh()->username);

        $this->patch(route('workspace.settings.update'), $data + ['current_password' => self::CURRENT])
            ->assertRedirectToRoute('workspace.settings')->assertSessionHas('status');
        $this->assertDatabaseHas('users', ['id' => $member->id, 'name' => 'Updated Name', 'username' => 'new_user', 'email' => 'new@example.test']);
        $this->assertNull($member->fresh()->email_verified_at);
        $this->post(route('logout'))->assertRedirectToRoute('home');
        $this->post(route('login.store'), ['identifier' => 'NEW_USER', 'password' => self::CURRENT])->assertRedirectToRoute('workspace');
    }

    public function test_account_duplicate_identifiers_and_privilege_changes_are_rejected(): void
    {
        $member = $this->member();
        $other = User::factory()->create();
        $this->actingAs($member)->patch(route('workspace.settings.update'), [
            'name' => $member->name,
            'username' => strtoupper($other->username),
            'email' => strtoupper($other->email),
            'current_password' => self::CURRENT,
            'role' => 'admin',
        ])->assertSessionHasErrorsIn('account', ['username', 'email', 'role']);
        $this->assertSame('member', $member->fresh()->role->value);

        $this->patch(route('workspace.settings.update'), ['name' => 'Name only', 'username' => $member->username, 'email' => $member->email])
            ->assertRedirectToRoute('workspace.settings')->assertSessionHasNoErrors();
        $this->assertSame('Name only', $member->fresh()->name);
    }

    public function test_password_change_validates_hashes_rotates_session_and_preserves_sign_in(): void
    {
        $member = $this->member();
        $this->actingAs($member)->from(route('workspace.settings'))->get(route('workspace.settings'))->assertOk();
        $oldId = session()->getId();
        $oldHash = $member->password;
        $oldStamp = session('password_hash_web');
        $data = ['password' => self::CHANGED, 'password_confirmation' => self::CHANGED];
        $response = $this->put(route('workspace.settings.password'), $data + ['current_password' => 'Wrong password']);
        $response->assertSessionHasErrorsIn('password', 'current_password')
            ->assertSessionMissing('_old_input.current_password')->assertSessionMissing('_old_input.password');
        $this->assertSame($oldHash, $member->fresh()->password);

        $this->put(route('workspace.settings.password'), $data + ['current_password' => self::CURRENT])
            ->assertRedirectToRoute('workspace.settings')->assertSessionHas('status');
        $this->assertTrue(Hash::check(self::CHANGED, $member->refresh()->password));
        $this->assertNotSame(self::CHANGED, $member->password);
        $this->assertNotSame($oldId, session()->getId());
        $this->assertNotSame($oldStamp, session('password_hash_web'));
        $this->get(route('workspace.settings'))->assertOk()->assertDontSee($member->password);

        $this->withSession(['password_hash_web' => $oldStamp])->get(route('workspace'))->assertRedirectToRoute('login');
    }

    private function member(): User
    {
        return User::factory()->create(['password' => Hash::make(self::CURRENT)]);
    }
}
