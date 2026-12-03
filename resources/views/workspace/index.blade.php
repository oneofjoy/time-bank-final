@extends('layouts.workspace', ['title' => 'Overview'])

@section('content')
    <section class="ws-welcome" aria-labelledby="welcome-title">
        <div class="ws-welcome-copy">
            <h1 id="welcome-title">Welcome, {{ $member->name }}</h1>
            <p>Find something new to learn or share a skill you know with the TimeBank community.</p>
            <div class="ws-welcome-actions">
                <x-workspace.button :href="route('workspace.explore')">Explore Skills <x-workspace.icon name="arrow" /></x-workspace.button>
                <x-workspace.button :href="route('workspace.skills.create')" variant="secondary">Offer a Skill</x-workspace.button>
                <a class="ws-text-link" href="{{ route('workspace.schedule') }}">View My Schedule</a>
            </div>
        </div>
        <img class="ws-welcome-image" src="{{ asset('landing/Assets/Images/Illustrations/skill-sharing.jpg') }}" alt="" width="720" height="480" fetchpriority="high">
    </section>

    <div class="ws-module-grid">
        <x-workspace.stat label="Total time learned" :value="\App\Support\TimeCredits::duration($learnedMinutes)" icon="book">
            <a class="ws-text-link" href="{{ route('workspace.learning', ['status' => 'completed']) }}">Completed learning sessions</a>
        </x-workspace.stat>
        <x-workspace.stat label="Total time taught" :value="\App\Support\TimeCredits::duration($taughtMinutes)" icon="teaching">
            <a class="ws-text-link" href="{{ route('workspace.teaching', ['status' => 'completed']) }}">Completed teaching sessions</a>
        </x-workspace.stat>
    </div>

    <x-workspace.learning-activity :activity="$learningActivity" />

    <section aria-labelledby="snapshot-title">
        <div class="ws-section-heading">
            <h2 id="snapshot-title">At a glance</h2>
            <a class="ws-text-link" href="{{ route('workspace.wallet') }}">View Time Wallet <x-workspace.icon name="arrow" /></a>
        </div>
        <div class="ws-stats-grid">
            <x-workspace.stat label="Available Time Credits" :value="\App\Support\TimeCredits::format($wallet?->available_minutes)"
                icon="wallet" tone="warm" :detail="$wallet ? 'Ready to spend' : 'Wallet unavailable'" />
            <x-workspace.stat label="Reserved Time Credits" :value="\App\Support\TimeCredits::format($wallet?->reserved_minutes)"
                icon="clock" :detail="$wallet ? 'Held for bookings' : 'Wallet unavailable'" />
            <x-workspace.stat label="Upcoming sessions" :value="$upcomingCount" icon="calendar" detail="Learning and teaching" />
            <x-workspace.stat label="Completed sessions" :value="$completedLearning + $completedTeaching" icon="book"
                :detail="$completedLearning.' learned · '.$completedTeaching.' taught'" />
        </div>
    </section>

    <x-workspace.card title="Teaching and profile">
        <div class="ws-overview-teaching">
            <x-workspace.stat label="Your skill offerings" :value="$skillCount" icon="skills" :detail="$activeSkillCount.' active'">
                <a class="ws-text-link" href="{{ route('workspace.skills') }}">Manage My Skills <x-workspace.icon name="arrow" /></a>
            </x-workspace.stat>
            <x-workspace.stat label="Open teaching slots" :value="$openSlotCount" icon="clock" detail="Future slots without a booking conflict">
                <a class="ws-text-link" href="{{ route('workspace.availability') }}">Manage Availability <x-workspace.icon name="arrow" /></a>
            </x-workspace.stat>
            <div class="ws-stat">
                <div class="ws-stat-heading"><x-workspace.icon name="user" /><span>My Profile</span></div>
                <p class="ws-note">Update the name, picture, and bio other members see when you offer a skill.</p>
                <a class="ws-text-link" href="{{ route('workspace.profile') }}">Edit Profile <x-workspace.icon name="arrow" /></a>
            </div>
        </div>
    </x-workspace.card>

    <div class="ws-module-grid">
        <x-workspace.card title="Upcoming sessions" description="Your next learning and teaching appointments.">
            <x-slot:actions><a class="ws-text-link" href="{{ route('workspace.schedule') }}">Schedule <x-workspace.icon name="arrow" /></a></x-slot:actions>
            @if ($upcomingBookings->isNotEmpty())
                <ul class="ws-bookings">
                    @foreach ($upcomingBookings as $booking)
                        <li>
                            <span class="ws-list-icon"><x-workspace.icon name="calendar" /></span>
                            <div>
                                <a class="ws-text-link" href="{{ route('workspace.bookings.show', $booking) }}">{{ $booking->skill_title }}</a>
                                <time datetime="{{ $booking->starts_at->toIso8601String() }}">
                                    {{ $booking->starts_at->setTimezone(config('app.timezone'))->format('D, d M Y · H:i T') }}
                                </time>
                            </div>
                            <x-workspace.badge :tone="$booking->learner_id === $member->id ? 'neutral' : 'warm'">
                                {{ $booking->learner_id === $member->id ? 'Learning' : 'Teaching' }}
                            </x-workspace.badge>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-workspace.empty-state icon="calendar" title="No upcoming sessions" description="Your booked sessions will show up here." />
            @endif
        </x-workspace.card>
        <x-workspace.card title="Recent Time Credit activity" description="The latest changes to your Time Wallet.">
            <x-workspace.transactions :transactions="$transactions" />
        </x-workspace.card>
    </div>
@endsection
