<?php

use Database\Migrations\Support\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/Support/CheckedTable.php';

return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('availabilities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tutor_id')->constrained('users');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamps();

            $table->unique(['id', 'tutor_id']);
            $table->unique(['tutor_id', 'starts_at']);
        }, [
            'availabilities_valid_interval' => 'ends_at > starts_at',
        ]);

        CheckedTable::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learner_id')->constrained('users');
            $table->foreignId('tutor_id')->constrained('users');
            $table->foreignId('skill_offering_id');
            $table->foreignId('availability_id');
            $table->string('skill_title', 150);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('duration_minutes');
            $table->enum('status', ['scheduled', 'in_progress', 'awaiting_confirmation', 'completed', 'cancelled'])
                ->default('scheduled');
            $table->unsignedBigInteger('active_availability_id')
                ->nullable()->storedAs("case when status <> 'cancelled' then availability_id end")->unique();
            $table->foreignId('cancelled_by')->nullable()->constrained('users');
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            $table->foreign(['skill_offering_id', 'tutor_id'], 'bookings_offering_tutor_fk')
                ->references(['id', 'tutor_id'])->on('skill_offerings');
            $table->foreign(['availability_id', 'tutor_id'], 'bookings_slot_tutor_fk')
                ->references(['id', 'tutor_id'])->on('availabilities');
            $table->index(['skill_offering_id', 'tutor_id'], 'bookings_offering_tutor_index');
            $table->index(['availability_id', 'tutor_id'], 'bookings_slot_tutor_index');
            $table->index(['learner_id', 'starts_at', 'status'], 'bookings_learner_schedule_index');
            $table->index(['tutor_id', 'starts_at', 'status'], 'bookings_tutor_schedule_index');
            $table->index('cancelled_by');
        }, [
            'bookings_distinct_participants' => 'learner_id <> tutor_id',
            'bookings_valid_interval' => 'ends_at > starts_at',
            'bookings_supported_duration' => 'duration_minutes in (30, 60, 90, 120)',
            'bookings_cancellation_fields' => <<<'SQL'
                (status = 'cancelled' and cancelled_at is not null and cancelled_by is not null
                    and cancelled_by in (learner_id, tutor_id) and cancelled_at < starts_at)
                or (status <> 'cancelled' and cancelled_at is null and cancelled_by is null)
                SQL,
        ]);

        CheckedTable::create('learning_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained();
            $table->string('meeting_url', 2048)->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->timestamps();
        }, [
            'learning_sessions_valid_end' => 'ended_at is null or (started_at is not null and ended_at >= started_at)',
            'learning_sessions_valid_confirmation' => 'confirmed_at is null or (ended_at is not null and confirmed_at >= ended_at)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_sessions');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('availabilities');
    }
};
