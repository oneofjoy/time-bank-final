<?php

namespace Tests\Feature;

use App\Enums\AccountRole;
use App\Enums\BookingStatus;
use App\Enums\CreditMovement;
use App\Enums\SkillLevel;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\CreditTransaction;
use App\Models\LearningSession;
use App\Models\SessionMaterial;
use App\Models\SkillOffering;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\Wallet;
use Closure;
use Database\Seeders\TimeBankDemoSeeder;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DomainDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_install_domain_and_framework_tables(): void
    {
        foreach ([
            'users', 'user_profiles', 'skill_categories', 'skill_offerings', 'availabilities', 'bookings',
            'learning_sessions', 'wallets', 'credit_transactions', 'session_materials',
            'migrations', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs',
            'job_batches', 'failed_jobs',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing {$table}");
        }
        $this->assertFalse(Schema::hasTable('reviews'));
    }

    public function test_user_profile_and_wallet_keys_and_account_protection(): void
    {
        $user = User::factory()->create();
        $profile = UserProfile::factory()->for($user)->create();
        $wallet = Wallet::factory()->for($user)->create();

        $this->assertTrue($user->profile->is($profile));
        $this->assertTrue($user->wallet->is($wallet));
        $this->assertTrue($profile->user->is($user));
        $this->assertTrue($wallet->user->is($user));
        $this->assertSame(AccountRole::Member, $user->role);
        $this->assertFalse($user->isFillable('role'));
        $this->assertFalse($wallet->isFillable('available_minutes'));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());

        $this->rejects(fn () => User::factory()->create(['username' => strtoupper($user->username)]));
        $this->rejects(fn () => User::factory()->create(['email' => strtoupper($user->email)]));
        $this->rejects(fn () => UserProfile::factory()->for($user)->create());
        $this->rejects(fn () => Wallet::factory()->for($user)->create());
        $this->rejects(fn () => UserProfile::factory()->create(['user_id' => 999999]));
        $this->rejects(fn () => DB::table('wallets')->where('id', $wallet->id)->update(['available_minutes' => -1]));

        $profileOnly = UserProfile::factory()->create();
        $profileOnly->user->delete();
        $this->assertDatabaseMissing('user_profiles', ['id' => $profileOnly->id]);
    }

    public function test_factories_link_offerings_bookings_sessions_and_the_ledger(): void
    {
        $session = LearningSession::factory()->create(['meeting_url' => 'https://meeting.example.test/demo']);
        $booking = $session->booking;
        $entry = CreditTransaction::factory()->create();

        $this->assertSame(BookingStatus::Scheduled, $booking->status);
        $this->assertTrue($booking->learningSession->is($session));
        $this->assertTrue($booking->skillOffering->tutor->is($booking->tutor));
        $this->assertTrue($booking->availability->tutor->is($booking->tutor));
        $this->assertTrue($booking->learner->learningBookings()->firstOrFail()->is($booking));
        $this->assertTrue($booking->tutor->teachingBookings()->firstOrFail()->is($booking));
        $this->assertTrue($booking->tutor->availabilities()->firstOrFail()->is($booking->availability));
        $this->assertTrue($booking->skillOffering->category->offerings()->firstOrFail()->is($booking->skillOffering));
        $this->assertSame(SkillLevel::Beginner, $booking->skillOffering->level);
        $this->assertSame($booking->skillOffering->title, $booking->skill_title);
        $this->assertSame($booking->duration_minutes, (int) $booking->starts_at->diffInMinutes($booking->ends_at));
        $this->assertSame(CreditMovement::StarterGrant, $entry->type);
        $this->assertSame($entry->available_delta_minutes, $entry->wallet->available_minutes);
        $this->assertNull($entry->booking);
        $this->assertArrayNotHasKey('meeting_url', $session->toArray());
    }

    public function test_slot_cannot_be_double_booked_and_can_be_reused_after_cancellation(): void
    {
        $booking = Booking::factory()->create();
        $anotherLearner = User::factory()->create();
        $replacement = $booking->replicate();
        $replacement->learner()->associate($anotherLearner);

        $this->rejects(fn () => $replacement->save());
        $this->rejects(fn () => $this->bookingRow($booking)->update(['status' => 'cancelled']));
        $this->rejects(fn () => $this->bookingRow($booking)->update([
            'status' => 'cancelled',
            'cancelled_by' => $anotherLearner->id,
            'cancelled_at' => $booking->starts_at->subHour(),
        ]));
        $this->rejects(fn () => $this->bookingRow($booking)->update([
            'status' => 'cancelled',
            'cancelled_by' => $booking->learner_id,
            'cancelled_at' => $booking->starts_at,
        ]));

        $booking->forceFill([
            'status' => BookingStatus::Cancelled,
            'cancelled_by' => $booking->learner_id,
            'cancelled_at' => $booking->starts_at->subHour(),
        ])->save();
        $replacement->save();

        $this->assertSame(2, $booking->availability->bookings()->count());
        $this->assertTrue($booking->cancelledBy->is($booking->learner));
        $this->assertNull($booking->refresh()->active_availability_id);
        $this->assertEquals($booking->availability_id, $replacement->refresh()->active_availability_id);
    }

    public function test_booking_foreign_keys_match_tutor_and_validate_intervals_and_duration(): void
    {
        $booking = Booking::factory()->create();
        $otherOffering = SkillOffering::factory()->create();
        $otherSlot = Availability::factory()->create();

        $this->rejects(fn () => $this->bookingRow($booking)->update(['learner_id' => $booking->tutor_id]));
        $this->rejects(fn () => $this->bookingRow($booking)->update(['skill_offering_id' => $otherOffering->id]));
        $this->rejects(fn () => $this->bookingRow($booking)->update(['availability_id' => $otherSlot->id]));
        $this->rejects(fn () => $this->bookingRow($booking)->update(['duration_minutes' => 14]));
        $this->rejects(fn () => $this->bookingRow($booking)->update(['ends_at' => $booking->starts_at]));
        $this->rejects(fn () => $otherOffering->update(['duration_minutes' => 121]));
        $this->rejects(fn () => $otherSlot->update(['ends_at' => $otherSlot->starts_at]));
        $this->rejects(fn () => Availability::factory()->for($booking->tutor, 'tutor')->create([
            'starts_at' => $booking->starts_at,
            'ends_at' => $booking->ends_at,
        ]));

        $this->rejects(fn () => LearningSession::factory()->for($booking)->create(['ended_at' => $booking->ends_at]));
        LearningSession::factory()->for($booking)->create();
        $this->rejects(fn () => LearningSession::factory()->for($booking)->create());
    }

    public function test_category_and_demo_seeders_are_repeatable_and_wallets_reconcile(): void
    {
        config(['timebank.starter_credit_minutes' => 60]);
        $this->seed();
        $this->seed();
        $this->seed(TimeBankDemoSeeder::class);
        $this->seed(TimeBankDemoSeeder::class);

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('user_profiles', 2);
        $this->assertDatabaseCount('skill_categories', 4);
        $this->assertDatabaseCount('skill_offerings', 2);
        $this->assertDatabaseCount('availabilities', 4);
        $this->assertDatabaseCount('bookings', 4);
        $this->assertDatabaseCount('learning_sessions', 4);
        $this->assertDatabaseCount('wallets', 2);
        $this->assertDatabaseCount('credit_transactions', 9);

        $ari = User::where('username', 'timebank_demo_ari')->firstOrFail();
        $nora = User::where('username', 'timebank_demo_nora')->firstOrFail();
        $this->assertSame([30, 0], [$ari->wallet->available_minutes, $ari->wallet->reserved_minutes]);
        $this->assertSame([30, 60], [$nora->wallet->available_minutes, $nora->wallet->reserved_minutes]);
        $this->assertSame(1, $ari->skillOfferings()->count());
        $this->assertSame(2, $ari->teachingBookings()->count());
        $this->assertSame(2, $ari->learningBookings()->count());

        $expectedMovements = [
            'scheduled' => ['reserve'],
            'awaiting_confirmation' => ['reserve'],
            'completed' => ['reserve', 'settlement_credit', 'settlement_debit'],
            'cancelled' => ['refund', 'reserve'],
        ];
        foreach (Booking::with(['creditTransactions', 'learningSession'])->get() as $booking) {
            $this->assertSame($expectedMovements[$booking->status->value], $booking->creditTransactions
                ->pluck('type')->map->value->sort()->values()->all());
            $session = $booking->learningSession;
            $this->assertSame(in_array($booking->status, [BookingStatus::Completed, BookingStatus::AwaitingConfirmation], true),
                $session->started_at !== null && $session->ended_at !== null);
            $this->assertSame($booking->status === BookingStatus::Completed, $session->confirmed_at !== null);
            if ($booking->status === BookingStatus::Cancelled) {
                $this->assertNull($session->meeting_url);
            } else {
                $this->assertNotNull($session->meeting_url);
            }
        }
        $this->assertLedgerBalances(60);
    }

    public function test_demo_starter_grants_respect_configuration(): void
    {
        config(['timebank.starter_credit_minutes' => 30]);
        $this->seed(TimeBankDemoSeeder::class);

        $this->assertLedgerBalances(30);
    }

    public function test_ledger_enforces_idempotency_and_refund_excludes_settlement(): void
    {
        $this->seed(TimeBankDemoSeeder::class);
        $completed = Booking::where('status', BookingStatus::Completed->value)->firstOrFail();
        $cancelled = Booking::where('status', BookingStatus::Cancelled->value)->firstOrFail();
        $learnerWallet = $completed->learner->wallet;
        $tutorWallet = $completed->tutor->wallet;

        $this->rejects(fn () => $this->credit($learnerWallet, CreditMovement::StarterGrant, 60, 0));
        $this->rejects(fn () => $this->credit($learnerWallet, CreditMovement::Reserve, -30, 30, $completed));
        $this->rejects(fn () => $this->credit($learnerWallet, CreditMovement::SettlementDebit, 0, -30, $completed));
        $this->rejects(fn () => $this->credit($tutorWallet, CreditMovement::SettlementCredit, 30, 0, $completed));
        $this->rejects(fn () => $this->credit($learnerWallet, CreditMovement::Refund, 30, -30, $completed));
        $this->rejects(fn () => $this->credit($learnerWallet, CreditMovement::Refund, 30, -30, $cancelled));
        $this->rejects(fn () => $this->credit($learnerWallet, CreditMovement::SettlementDebit, 0, -30, $cancelled));
        $this->rejects(fn () => $this->credit($tutorWallet, CreditMovement::SettlementCredit, 30, 0, $cancelled));

        $scheduled = Booking::where('status', BookingStatus::Scheduled->value)->firstOrFail();
        $this->rejects(fn () => $this->credit($scheduled->learner->wallet, CreditMovement::Refund, 30, 0, $scheduled));
        $this->rejects(fn () => $this->credit($scheduled->learner->wallet, CreditMovement::Refund, 30, -30));
        $this->assertDatabaseCount('credit_transactions', 9);
    }

    public function test_catalog_changes_preserve_history_and_foreign_keys_restrict_deletion(): void
    {
        $this->seed(TimeBankDemoSeeder::class);
        $booking = Booking::where('status', BookingStatus::Cancelled->value)->firstOrFail();
        $offering = $booking->skillOffering;
        $original = $booking->skill_title;

        $offering->update(['title' => 'Updated offering', 'duration_minutes' => 60, 'is_active' => false]);
        $booking->refresh();
        $this->assertSame($original, $booking->skill_title);
        $this->assertSame(30, $booking->duration_minutes);
        $this->assertFalse($booking->skillOffering->is_active);

        $this->rejects(fn () => $offering->delete());
        $this->rejects(fn () => $offering->category->delete());
        $this->rejects(fn () => $booking->availability->delete());
        $this->rejects(fn () => $booking->learner->delete());
        $this->rejects(fn () => $booking->learner->wallet->delete());
        $this->rejects(fn () => $booking->delete());

        $unused = SkillOffering::factory()->create();
        $this->assertTrue($unused->delete());
        $this->assertDatabaseMissing('skill_offerings', ['id' => $unused->id]);
    }

    public function test_material_metadata_is_linked_and_storage_path_is_private(): void
    {
        $session = LearningSession::factory()->create();
        $tutor = $session->booking->tutor;
        $metadata = [
            'learning_session_id' => $session->id,
            'uploaded_by' => $tutor->id,
            'original_name' => 'example.pdf',
            'storage_path' => 'materials/example-private.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 432,
        ];
        $material = SessionMaterial::forceCreate($metadata);

        $this->assertTrue($material->learningSession->is($session));
        $this->assertTrue($material->uploadedBy->is($tutor));
        $this->assertTrue($session->materials()->firstOrFail()->is($material));
        $this->assertTrue($tutor->uploadedMaterials()->firstOrFail()->is($material));
        $this->assertArrayNotHasKey('storage_path', $material->toArray());
        $this->rejects(fn () => SessionMaterial::forceCreate($metadata));
        $this->rejects(fn () => $material->forceFill(['size_bytes' => 0])->save());
        $this->rejects(fn () => $session->delete());
    }

    private function assertLedgerBalances(int $starter): void
    {
        foreach (Wallet::all() as $wallet) {
            $available = 0;
            $reserved = 0;
            $transactionHistory = $wallet->transactions()->orderBy('created_at')->orderBy('id')->get();
            $this->assertSame($starter, $transactionHistory->first()->available_delta_minutes);

            foreach ($transactionHistory as $entry) {
                $available += $entry->available_delta_minutes;
                $reserved += $entry->reserved_delta_minutes;
                $this->assertGreaterThanOrEqual(0, $available);
                $this->assertGreaterThanOrEqual(0, $reserved);
            }
            $this->assertSame($available, $wallet->available_minutes);
            $this->assertSame($reserved, $wallet->reserved_minutes);
        }
        $this->assertEquals(2 * $starter, Wallet::sum('available_minutes') + Wallet::sum('reserved_minutes'));
    }

    private function bookingRow(Booking $booking): Builder
    {
        return DB::table('bookings')->where('id', $booking->id);
    }

    private function credit(Wallet $wallet, CreditMovement $type, int $available, int $reserved, ?Booking $booking = null): void
    {
        CreditTransaction::forceCreate([
            'wallet_id' => $wallet->id,
            'booking_id' => $booking?->id,
            'type' => $type,
            'available_delta_minutes' => $available,
            'reserved_delta_minutes' => $reserved,
        ]);
    }

    private function rejects(Closure $operation): void
    {
        try {
            $operation();
        } catch (QueryException $exception) {
            $this->assertContains((string) $exception->getCode(), ['23000', '22003']);

            return;
        }
        $this->fail('The database accepted an invalid write.');
    }
}
