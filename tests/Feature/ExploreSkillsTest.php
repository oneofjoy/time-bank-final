<?php

namespace Tests\Feature;

use App\Models\Availability;
use App\Models\Booking;
use App\Models\SkillCategory;
use App\Models\SkillOffering;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExploreSkillsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_other_members_active_offerings_are_visible_and_search_matches_skill_and_tutor_fields(): void
    {
        $member = User::factory()->create();
        $tutor = User::factory()->create(['name' => 'Diah Watercolor Tutor']);
        $skill = SkillOffering::factory()->for($tutor, 'tutor')->create(['title' => 'Brushwork Basics', 'description' => 'Learn wet-on-wet blending.', 'is_active' => true]);
        $inactive = SkillOffering::factory()->for($tutor, 'tutor')->create(['title' => 'Inactive Example', 'is_active' => false]);
        $own = SkillOffering::factory()->for($member, 'tutor')->create(['title' => 'Own Example', 'is_active' => true]);

        $this->actingAs($member)->get(route('workspace.explore'))->assertOk()->assertSee($skill->title)
            ->assertDontSee($inactive->title)->assertDontSee($own->title)->assertDontSee($tutor->email);
        foreach (['Brushwork', 'wet-on-wet', 'Watercolor Tutor'] as $term) {
            $this->get(route('workspace.explore', ['q' => $term]))->assertOk()->assertSee($skill->title);
        }
        $this->get(route('workspace.explore', ['q' => '%_']))->assertOk()->assertSee('No matching skills')->assertDontSee($skill->title);
        $this->get(route('workspace.explore.show', $inactive))->assertNotFound();
        $this->get(route('workspace.explore.show', $own))->assertNotFound();
    }

    public function test_explore_categories_filters_sort_and_pagination_parameters(): void
    {
        $member = User::factory()->create();
        $category = SkillCategory::factory()->create();
        $otherCategory = SkillCategory::factory()->create();
        $filtered = ['skill_category_id' => $category->id, 'level' => 'beginner', 'duration_minutes' => 30, 'is_active' => true];
        foreach (range(1, 10) as $i) {
            SkillOffering::factory()->create(['title' => 'Studio '.str_pad((string) $i, 2, '0', STR_PAD_LEFT)] + $filtered);
        }
        SkillOffering::factory()->create(['title' => 'Studio Wrong Category', 'skill_category_id' => $otherCategory->id] + $filtered);
        SkillOffering::factory()->create(['title' => 'Studio Wrong Level', 'level' => 'advanced'] + $filtered);
        SkillOffering::factory()->create(['title' => 'Studio Wrong Duration', 'duration_minutes' => 120] + $filtered);

        $this->actingAs($member);
        foreach (['category' => $category->id, 'level' => 'beginner', 'duration' => 30] as $field => $value) {
            $this->get(route('workspace.explore', [$field => $value]))->assertOk()
                ->assertViewHas('skills', fn ($page) => $page->total() === 12);
        }
        $filters = ['q' => 'Studio', 'category' => $category->id, 'level' => 'beginner', 'duration' => 30, 'sort' => 'title'];
        $this->get(route('workspace.explore', $filters))->assertOk()->assertSee($category->name)
            ->assertSeeInOrder(['Studio 01', 'Studio 02'])
            ->assertViewHas('skills', function ($page) use ($filters): bool {
                parse_str(parse_url($page->nextPageUrl(), PHP_URL_QUERY), $query);

                return $page->total() === 10 && (int) $query['page'] === 2
                    && array_intersect_assoc($query, $filters) == $filters;
            });
        $this->get(route('workspace.explore', $filters + ['page' => 2]))->assertOk()->assertSee('Studio 10')
            ->assertDontSee('Studio Wrong Category')->assertDontSee('Studio Wrong Level')->assertDontSee('Studio Wrong Duration');
        $this->get(route('workspace.explore', ['level' => 'expert']))->assertRedirectToRoute('workspace.explore')->assertSessionHasErrors('level');
    }

    public function test_details_show_public_tutor_information_credit_cost_and_only_eligible_future_slots(): void
    {
        $member = User::factory()->create();
        $tutor = User::factory()->create(['name' => 'Tutor Public Name', 'username' => 'private_tutor_code']);
        $tutor->profile()->create(['bio' => 'I teach music.']);
        $skill = SkillOffering::factory()->for($tutor, 'tutor')->create(['title' => 'Music Basics', 'duration_minutes' => 60, 'is_active' => true]);
        $taken = Booking::factory()->for($skill, 'skillOffering')->create();
        $learnerBooking = Booking::factory()->for($tutor, 'learner')->create();
        $next = CarbonImmutable::now()->addDays(5)->startOfHour();
        $open = Availability::factory()->for($tutor, 'tutor')->create(['starts_at' => $next, 'ends_at' => $next->addHour()]);
        Availability::factory()->for($tutor, 'tutor')->create(['starts_at' => $next->addHours(2), 'ends_at' => $next->addHours(2)->addMinutes(30)]);
        Availability::factory()->for($tutor, 'tutor')->create(['starts_at' => $next->subDays(8), 'ends_at' => $next->subDays(8)->addHour()]);
        Availability::factory()->for($tutor, 'tutor')->create(['starts_at' => $learnerBooking->starts_at->subMinutes(15), 'ends_at' => $learnerBooking->starts_at->addMinutes(45)]);

        $this->get(route('workspace.explore.show', $skill))->assertRedirectToRoute('login');
        $this->actingAs($member)->get(route('workspace.explore.show', $skill))->assertOk()
            ->assertSee($skill->title)->assertSee($tutor->name)->assertSee('I teach music.')
            ->assertSee('60 minutes')->assertSee('Time Credits')->assertSee('Book session')
            ->assertDontSee($tutor->email)->assertDontSee($tutor->username)->assertDontSee($tutor->password)
            ->assertViewHas('slots', fn ($page) => $page->getCollection()->modelKeys() === [$open->id]);
        $this->assertModelExists($taken);
    }
}
