<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_view_and_update_their_profile(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->get(route('workspace.profile'))->assertOk()->assertSee($member->username);

        $this->patch(route('workspace.profile.update'), ['name' => 'New Display Name', 'bio' => 'I teach drawing.'])
            ->assertRedirectToRoute('workspace.profile')->assertSessionHas('status');
        $this->assertSame('New Display Name', $member->refresh()->name);
        $this->assertDatabaseHas('user_profiles', ['user_id' => $member->id, 'bio' => 'I teach drawing.']);
    }

    public function test_profile_validation_preserves_safe_input_and_rejects_changed_ownership(): void
    {
        $member = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($member)->from(route('workspace.profile'))
            ->patch(route('workspace.profile.update'), [
                'name' => 'Valid Name', 'bio' => str_repeat('a', 1501), 'user_id' => $other->id,
            ])->assertSessionHasErrors(['bio', 'user_id'])->assertSessionHasInput('name', 'Valid Name');
        $this->assertDatabaseCount('user_profiles', 0);
        $this->assertSame($other->name, $other->fresh()->name);
        $this->patch(route('workspace.profile.update'), ['name' => ['unexpected'], 'bio' => ['unexpected']])
            ->assertSessionHasErrors(['name', 'bio']);
        $this->get(route('workspace.profile'))->assertOk()->assertSee($member->name);
        $this->app['auth']->forgetGuards();
        $this->flushSession()->patch(route('workspace.profile.update'), ['name' => 'Other'])->assertRedirectToRoute('login');
    }

    public function test_avatar_upload_replace_remove_and_authenticated_access(): void
    {
        Storage::fake('local');
        $member = User::factory()->create();
        $this->actingAs($member);
        $this->patch(route('workspace.profile.update'), ['name' => $member->name, 'avatar' => $this->picture()])
            ->assertRedirectToRoute('workspace.profile')->assertSessionHasNoErrors();
        $first = $member->profile()->value('avatar_path');
        Storage::disk('local')->assertExists($first);
        $this->get(route('workspace.media.avatar', $member))->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('workspace.profile'))->assertSee(route('workspace.media.avatar', $member));

        $this->patch(route('workspace.profile.update'), ['name' => $member->name, 'avatar' => $this->picture()])
            ->assertRedirectToRoute('workspace.profile')->assertSessionHasNoErrors();
        $second = $member->profile()->value('avatar_path');
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first)->assertExists($second);
        $this->actingAs(User::factory()->create())->get(route('workspace.media.avatar', $member))->assertNotFound();

        $this->actingAs($member)->patch(route('workspace.profile.update'), ['name' => $member->name, 'remove_avatar' => '1'])
            ->assertRedirectToRoute('workspace.profile')->assertSessionHasNoErrors();
        $this->assertNull($member->profile()->value('avatar_path'));
        Storage::disk('local')->assertMissing($second);
    }

    public function test_avatar_rejects_non_images_disguised_as_png_and_wrong_extensions(): void
    {
        Storage::fake('local');
        $member = User::factory()->create();
        $this->actingAs($member)->patch(route('workspace.profile.update'), [
            'name' => $member->name, 'avatar' => UploadedFile::fake()->createWithContent('avatar.png', 'Plain text'),
        ])->assertSessionHasErrors('avatar');
        $this->patch(route('workspace.profile.update'), ['name' => $member->name, 'avatar' => $this->picture('avatar.php')])
            ->assertSessionHasErrors('avatar');
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    private function picture(string $filename = 'avatar.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($filename, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR1sAAAAASUVORK5CYII=',
            true
        ));
    }
}
