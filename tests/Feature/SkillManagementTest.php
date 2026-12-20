<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\SkillCategory;
use App\Models\SkillOffering;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SkillManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_skill_crud_and_visibility_are_owned_and_cover_uses_authenticated_storage(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $foreign = SkillOffering::factory()->for($other, 'tutor')->create(['title' => 'Another Private Skill']);
        $data = $this->fields();

        $this->actingAs($owner)->get(route('workspace.skills.create'))->assertOk()
            ->assertSee(SkillCategory::findOrFail($data['skill_category_id'])->name)->assertSee('aria-current="page"', false);
        $this->post(route('workspace.skills.store'), $data + [
            'is_active' => '1',
            'cover' => UploadedFile::fake()->createWithContent('cover.png', base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR1sAAAAASUVORK5CYII=',
                true
            )),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $skill = $owner->skillOfferings()->sole();
        $this->assertTrue($skill->is_active);
        $this->get(route('workspace.skills'))->assertOk()->assertSee($skill->title)->assertDontSee($foreign->title);
        $this->get(route('workspace.skills.show', $skill))->assertOk()->assertSee($data['description']);
        $this->get(route('workspace.skills.edit', $skill))->assertOk()->assertSee('Edit skill');
        $this->get(route('workspace.media.skill', $skill))->assertOk()->assertHeader('Content-Type', 'image/png');
        Storage::disk('local')->assertExists($skill->cover_image_path);

        $this->patch(route('workspace.skills.update', $skill), ['title' => 'Edited Drawing Workshop'] + $data)
            ->assertRedirectToRoute('workspace.skills.show', $skill)->assertSessionHasNoErrors();
        $this->assertSame('Edited Drawing Workshop', $skill->refresh()->title);

        $this->patch(route('workspace.skills.status', $skill), ['is_active' => '0'])->assertRedirectToRoute('workspace.skills.show', $skill);
        $this->assertFalse($skill->refresh()->is_active);
        $this->actingAs($other)->get(route('workspace.media.skill', $skill))->assertNotFound();
        $this->actingAs($owner)->patch(route('workspace.skills.status', $skill), ['is_active' => '1'])->assertRedirectToRoute('workspace.skills.show', $skill);
        $this->assertTrue($skill->refresh()->is_active);

        $this->delete(route('workspace.skills.destroy', $skill))->assertSessionHasErrors('confirm');
        $this->delete(route('workspace.skills.destroy', $skill), ['confirm' => '1'])->assertRedirectToRoute('workspace.skills')->assertSessionHasNoErrors();
        $this->assertModelMissing($skill);
        Storage::disk('local')->assertMissing($skill->cover_image_path);
    }

    public function test_skill_validation_rejects_invalid_data_and_other_members_cannot_manage_it(): void
    {
        $skill = SkillOffering::factory()->create();
        $member = User::factory()->create();
        $data = ['title' => 'Safe Title', 'description' => 'Example description', 'skill_category_id' => 9999, 'level' => 'expert', 'duration_minutes' => 14, 'is_active' => 0, 'tutor_id' => $skill->tutor_id];
        $this->actingAs($member)->post(route('workspace.skills.store'), $data)
            ->assertSessionHasErrors(['skill_category_id', 'duration_minutes', 'level', 'tutor_id']);
        $this->get(route('workspace.skills.show', $skill))->assertForbidden();
        $this->get(route('workspace.skills.edit', $skill))->assertForbidden();
        $this->patch(route('workspace.skills.update', $skill), $data)->assertForbidden();
        $this->patch(route('workspace.skills.status', $skill), ['is_active' => '0'])->assertForbidden();
        $this->delete(route('workspace.skills.destroy', $skill), ['confirm' => '1'])->assertForbidden();
        $this->assertDatabaseCount('skill_offerings', 1);
    }

    public function test_skill_durations_accept_whole_minutes_within_the_booking_range(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member);
        $fields = $this->fields() + ['is_active' => true];
        foreach ([15, 17, 120] as $minutes) {
            $this->post(route('workspace.skills.store'), ['duration_minutes' => $minutes] + $fields)->assertSessionHasNoErrors();
            $this->assertDatabaseHas('skill_offerings', ['tutor_id' => $member->id, 'duration_minutes' => $minutes]);
        }
        foreach ([14, 17.5, 121] as $minutes) {
            $this->postJson(route('workspace.skills.store'), ['duration_minutes' => $minutes] + $fields)->assertJsonValidationErrors('duration_minutes');
        }
    }

    public function test_historical_booking_blocks_deletion_and_keeps_original_terms_after_edit(): void
    {
        $skill = SkillOffering::factory()->create(['duration_minutes' => 30, 'is_active' => true]);
        $booking = Booking::factory()->for($skill, 'skillOffering')->create();
        $originalTitle = $booking->skill_title;
        $this->actingAs($skill->tutor)->delete(route('workspace.skills.destroy', $skill), ['confirm' => '1'])
            ->assertSessionHasErrors('confirm');
        $this->patch(route('workspace.skills.update', $skill), ['duration_minutes' => 120] + $this->fields())
            ->assertRedirectToRoute('workspace.skills.show', $skill);
        $this->patch(route('workspace.skills.status', $skill), ['is_active' => '0'])->assertSessionHasNoErrors();
        $this->assertSame(30, $booking->refresh()->duration_minutes);
        $this->assertSame($originalTitle, $booking->skill_title);
        $this->assertDatabaseHas('skill_offerings', ['id' => $skill->id, 'duration_minutes' => 120, 'is_active' => false]);
    }

    private function fields(): array
    {
        return ['title' => 'Watercolor Basics', 'description' => 'Learn watercolor techniques.', 'skill_category_id' => SkillCategory::factory()->create()->id, 'level' => 'beginner', 'duration_minutes' => 60];
    }
}
