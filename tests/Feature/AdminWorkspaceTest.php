<?php

namespace Tests\Feature;

use App\Enums\AccountRole;
use App\Models\SkillCategory;
use App\Models\SkillOffering;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Admin\StorageAudit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_endpoints_require_an_admin_session(): void
    {
        $paths = ['/admin', '/admin/users', '/admin/categories', '/admin/categories/create',
            '/admin/offerings', '/admin/bookings', '/admin/credits', '/admin/credits/integrity', '/admin/storage'];
        foreach ($paths as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
        $this->actingAs(User::factory()->create());
        foreach ($paths as $path) {
            $this->get($path)->assertForbidden()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }
        $category = SkillCategory::factory()->create();
        $offering = SkillOffering::factory()->for($category, 'category')->create();
        $this->post(route('admin.categories.store'), [])->assertForbidden();
        $this->patch(route('admin.categories.update', $category), [])->assertForbidden();
        $this->delete(route('admin.categories.destroy', $category), ['confirm' => true])->assertForbidden();
        $this->patch(route('admin.offerings.deactivate', $offering), ['confirm' => true])->assertForbidden();
        $this->get(route('workspace'))->assertOk()->assertDontSee('Administration');
    }

    public function test_admin_login_and_private_response_headers(): void
    {
        $admin = User::factory()->create(['role' => AccountRole::Admin, 'password' => Hash::make('PhaseEightTestPassword!')]);
        $this->get(route('login'))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->post(route('login.store'), ['identifier' => $admin->username, 'password' => 'PhaseEightTestPassword!'])
            ->assertRedirect(route('admin.overview'));
        $this->get(route('admin.overview'))->assertOk()->assertSee('Administration')
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('login'))->assertRedirect(route('admin.overview'));
        $this->post(route('logout'))->assertRedirect();
        $this->assertGuest();
    }

    public function test_admin_category_crud_and_offering_moderation_preserve_catalog_references(): void
    {
        $this->actingAs(User::factory()->create(['role' => AccountRole::Admin]));
        $this->get(route('admin.categories.create'))->assertOk();
        $this->post(route('admin.categories.store'), ['name' => 'Phase 8 Crafts'])->assertRedirect();
        $category = SkillCategory::where('slug', 'phase-8-crafts')->sole();
        $this->post(route('admin.categories.store'), ['name' => 'Phase 8 Crafts'])->assertSessionHasErrors(['name', 'slug']);
        $this->get(route('admin.categories.edit', $category))->assertOk()->assertSee($category->name);
        $this->patch(route('admin.categories.update', $category), ['name' => 'Phase 8 Studio', 'slug' => 'phase-8-studio'])
            ->assertRedirect(route('admin.categories.show', $category));
        $this->get(route('admin.categories.index', ['q' => 'Studio']))->assertOk()->assertSee('Phase 8 Studio');
        $this->get(route('admin.categories.show', $category))->assertOk()->assertSee('Phase 8 Studio');

        $offering = SkillOffering::factory()->for($category, 'category')->create(['is_active' => true]);
        $this->get(route('admin.offerings.index', ['category' => $category->id, 'filter' => 'active']))
            ->assertOk()->assertSee($offering->title);
        $this->get(route('admin.offerings.show', $offering))->assertOk()->assertSee($offering->title);
        $this->patch(route('admin.offerings.deactivate', $offering))->assertSessionHasErrors('confirm');
        $this->assertTrue($offering->fresh()->is_active);
        $this->patch(route('admin.offerings.deactivate', $offering), ['confirm' => true])
            ->assertRedirect(route('admin.offerings.show', $offering));
        $this->assertFalse($offering->fresh()->is_active);

        $this->delete(route('admin.categories.destroy', $category), ['confirm' => true])->assertSessionHasErrors('category');
        $unused = SkillCategory::factory()->create();
        $this->delete(route('admin.categories.destroy', $unused))->assertSessionHasErrors('confirm');
        $this->delete(route('admin.categories.destroy', $unused), ['confirm' => true])->assertRedirect(route('admin.categories.index'));
        $this->assertModelExists($category);
        $this->assertModelMissing($unused);
    }

    public function test_admin_can_detect_wallet_and_storage_drift_without_exposing_secrets(): void
    {
        Storage::fake('local');
        $member = User::factory()->create(['name' => 'Audit Fixture']);
        Wallet::factory()->for($member)->create(['available_minutes' => 60, 'reserved_minutes' => 0]);
        $member->profile()->create(['avatar_path' => 'avatars/'.str_repeat('A', 40).'.png']);
        $orphan = 'avatars/'.str_repeat('B', 40).'.png';
        Storage::disk('local')->put($orphan, 'test');
        $this->actingAs(User::factory()->create(['role' => AccountRole::Admin]));

        $this->get(route('admin.users.index', ['q' => 'Audit Fixture']))->assertOk()->assertSee('Audit Fixture');
        $this->get(route('admin.users.show', $member))->assertOk()->assertSee($member->email)
            ->assertDontSee($member->getAuthPassword())->assertDontSee($member->profile->avatar_path);
        $this->get(route('admin.bookings.index'))->assertOk();
        $this->get(route('admin.credits.index'))->assertOk();
        $this->get(route('admin.credits.integrity'))->assertOk()
            ->assertViewHas('findings', fn (array $findings) => $findings['Wallet balances differ from ledger (wallet IDs)']['count'] === 1);
        $this->get(route('admin.storage.index'))->assertOk()->assertSee('Profile avatars')->assertDontSee($orphan);
        $avatars = app(StorageAudit::class)->run()['Profile avatars'];
        $this->assertSame([1, 4, 1, 1], [$avatars['files'], $avatars['bytes'], $avatars['missing'], $avatars['orphaned']]);
        Storage::disk('local')->assertExists($orphan);
    }

    public function test_create_admin_command_hashes_password_and_rejects_existing_account(): void
    {
        $password = 'PhaseEightTestPassword!';
        $this->artisan('timebank:create-admin auditor audit@example.test --name="Audit Administrator"')
            ->expectsQuestion('Administrator password (at least 16 characters)', $password)
            ->expectsQuestion('Confirm password', $password)->assertSuccessful();

        $admin = User::where('username', 'auditor')->sole();
        $this->assertSame(AccountRole::Admin, $admin->role);
        $this->assertTrue(Hash::check($password, $admin->getAuthPassword()));
        $this->artisan('timebank:create-admin auditor duplicate@example.test')->assertExitCode(2);
        $this->assertDatabaseCount('users', 1);
    }
}
