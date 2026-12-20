<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\CreditTransaction;
use App\Models\SkillOffering;
use App\Models\User;
use App\Models\Wallet;
use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private const ROUTES = [
        'workspace' => ['/app', 'Overview'],
        'workspace.explore' => ['/app/explore', 'Explore Skills'],
        'workspace.learning' => ['/app/learning', 'My Learning'],
        'workspace.teaching' => ['/app/teaching', 'My Teaching'],
        'workspace.skills' => ['/app/skills', 'My Skills'],
        'workspace.availability' => ['/app/availability', 'Availability'],
        'workspace.schedule' => ['/app/schedule', 'My Schedule'],
        'workspace.wallet' => ['/app/wallet', 'Time Wallet'],
        'workspace.profile' => ['/app/profile', 'My Profile'],
        'workspace.settings' => ['/app/settings', 'Settings'],
    ];

    public function test_guest_access_to_each_workspace_page_requires_login(): void
    {
        foreach (self::ROUTES as [$path]) {
            $this->get($path)->assertRedirectToRoute('login');
        }
    }

    public function test_member_can_access_all_named_workspace_pages_with_active_sidebar_links(): void
    {
        $member = User::factory()->create(['name' => 'Dewi Member']);

        foreach (self::ROUTES as $name => [$path, $title]) {
            $this->assertSame($path, route($name, absolute: false));
            $response = $this->actingAs($member)->get($path)->assertOk()
                ->assertSee('data-workspace', false)
                ->assertSee('Account menu for Dewi Member');
            $document = new DOMDocument;
            $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $sidebar = new DOMXPath($document);
            $active = $sidebar->query('//aside[@id="workspace-sidebar"]//nav//a[@aria-current="page"]');
            $this->assertSame(1, $active->length);
            $this->assertSame($title, $active->item(0)->getAttribute('aria-label'));
            $this->assertSame(1, $sidebar->query('ancestor::details[@open][summary]', $active->item(0))->length);

            foreach (array_keys(self::ROUTES) as $sidebarRoute) {
                $this->assertSame(1, $sidebar->query('//aside[@id="workspace-sidebar"]//nav//a[@href="'.route($sidebarRoute).'"]')->length);
            }
        }
    }

    public function test_overview_counts_and_lists_only_the_members_bookings_and_credit_activity(): void
    {
        $member = User::factory()->create(['name' => 'Dewi Member']);
        $other = User::factory()->create(['name' => 'Private Other']);
        $wallet = Wallet::factory()->for($member)->create(['available_minutes' => 90, 'reserved_minutes' => 30]);
        $otherWallet = Wallet::factory()->for($other)->create(['available_minutes' => 6000]);
        CreditTransaction::factory()->for($wallet)->create(['available_delta_minutes' => 90]);
        CreditTransaction::factory()->for($otherWallet)->create(['available_delta_minutes' => 6000]);

        Booking::factory()->for($member, 'learner')->create(['skill_title' => 'Learning Preview']);
        $offering = SkillOffering::factory()->for($member, 'tutor')->create();
        Booking::factory()->for($offering, 'skillOffering')->create(['skill_title' => 'Teaching Preview']);
        Booking::factory()->for($member, 'learner')->create(['status' => BookingStatus::Completed]);
        $completedStart = now()->subDay()->startOfHour();
        $completedSlot = Availability::factory()->for($member, 'tutor')->create([
            'starts_at' => $completedStart,
            'ends_at' => $completedStart->copy()->addMinutes($offering->duration_minutes),
        ]);
        Booking::factory()->for($offering, 'skillOffering')->for($completedSlot)->create(['status' => BookingStatus::Completed]);
        Booking::factory()->for($other, 'learner')->create(['skill_title' => 'Private Other Booking']);
        Booking::factory()->for($member, 'learner')->create([
            'skill_title' => 'Past Scheduled Booking',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDays(2)->addHour(),
        ]);

        $this->actingAs($member)->get(route('workspace'))->assertOk()
            ->assertViewHas('wallet', fn (Wallet $shown) => $shown->is($wallet))
            ->assertViewHas('upcomingCount', 2)
            ->assertViewHas('completedLearning', 1)
            ->assertViewHas('completedTeaching', 1)
            ->assertSee('Learning Preview')->assertSee('Teaching Preview')
            ->assertDontSee('Past Scheduled Booking')->assertDontSee('Private Other Booking')
            ->assertSee('1.5')->assertSee('0.5')->assertSee('Starter Time Credit')->assertDontSee('+100');

        $this->get(route('workspace.wallet'))->assertOk()
            ->assertSee('1.5')->assertSee('0.5')->assertSee('Starter Time Credit')->assertDontSee('+100');
    }

    public function test_profiles_and_settings_show_only_the_signed_in_account(): void
    {
        $member = User::factory()->create(['name' => 'Dewi Member', 'email' => 'dewi@example.test', 'username' => 'dewi_member']);
        $member->profile()->create(['bio' => 'I teach digital drawing.']);
        $other = User::factory()->create();
        $other->profile()->create(['bio' => 'Private profile text.']);

        $this->actingAs($member)->get(route('workspace.profile'))->assertOk()
            ->assertSee($member->name)->assertSee($member->email)->assertSee($member->username)
            ->assertSee('I teach digital drawing.')->assertDontSee($other->email)->assertDontSee('Private profile text.');
        $this->get(route('workspace.settings'))->assertOk()
            ->assertSee($member->email)->assertSee($member->username)->assertDontSee($other->email);
    }

    public function test_overview_activity_counts_only_the_members_completed_learning_dates_in_the_last_year(): void
    {
        $today = CarbonImmutable::parse('2026-12-03 12:00:00', 'Asia/Jakarta');
        $this->travelTo($today);
        $member = User::factory()->create();
        $other = User::factory()->create();
        $record = function (User $learner, CarbonImmutable $startsAt, BookingStatus $status = BookingStatus::Completed, ?User $tutor = null): void {
            $tutor ??= User::factory()->create();
            $offering = SkillOffering::factory()->for($tutor, 'tutor')->create();
            $slot = Availability::factory()->for($tutor, 'tutor')->create([
                'starts_at' => $startsAt->utc(), 'ends_at' => $startsAt->addMinutes($offering->duration_minutes)->utc(),
            ]);
            Booking::factory()->for($learner, 'learner')->for($offering, 'skillOffering')->for($slot)
                ->create(['status' => $status]);
        };

        $record($member, $today->subDays(364)->startOfDay());
        $record($member, $today->subDays(365)->endOfDay());
        $record($member, $today->subDay());
        $record($member, $today->subDay()->addHour());
        $record($member, $today);
        $record($member, $today->startOfDay()->addDay());
        $record($member, $today->subDays(2), BookingStatus::Scheduled);
        $record($member, $today->subDays(2)->addHour(), BookingStatus::AwaitingConfirmation);
        $record($other, $today->subDays(2));
        $record($other, $today->subDays(2)->addHour(), tutor: $member);

        $response = $this->actingAs($member)->get(route('workspace'))->assertOk()
            ->assertSee('Learning activity')->assertDontSee('Your first completed lesson will appear here.');
        $activity = $response->viewData('learningActivity');
        $days = collect($activity['weeks'])->pluck('days')->collapse()->filter()->keyBy('date');
        $this->assertSame(365, $days->count());
        $this->assertSame('2025-12-04', $days->keys()->first());
        $this->assertSame('2026-12-03', $days->keys()->last());
        $this->assertSame(4, $activity['total']);
        $this->assertSame(3, $activity['activeDays']);
        $this->assertSame(2, $activity['longestStreak']);
        $this->assertSame(2, $days['2026-12-02']['count']);
        $this->assertSame(0, $days['2026-12-01']['count']);
        $this->get(route('workspace.learning'))->assertOk()->assertDontSee('data-learning-activity', false);
    }

    public function test_account_without_a_wallet_has_an_explicit_unavailable_state(): void
    {
        $this->actingAs(User::factory()->create())->get(route('workspace'))->assertOk()
            ->assertSee('Wallet unavailable')->assertSee('No upcoming sessions')->assertSee('No transactions yet')
            ->assertSee('Your first completed lesson will appear here.');
        $this->get(route('workspace.wallet'))->assertOk()->assertSee('A Time Wallet is unavailable');
    }
}
