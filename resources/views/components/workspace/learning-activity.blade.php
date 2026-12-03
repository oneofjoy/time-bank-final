@props(['activity'])

<x-workspace.card title="Learning activity" description="Your completed learning sessions over the last year."
    class="ws-learning-activity" data-learning-activity aria-label="Learning activity">
    <x-slot:actions>
        <div class="ws-activity-views" role="group" aria-label="Activity chart view" hidden>
            <button type="button" data-activity-view="calendar" aria-pressed="true">Calendar</button>
            <button type="button" data-activity-view="skyline" aria-pressed="false">3D skyline</button>
        </div>
    </x-slot:actions>

    <dl class="ws-activity-stats">
        <div><dt>Completed lessons</dt><dd>{{ number_format($activity['total']) }}</dd></div>
        <div><dt>Learning days</dt><dd>{{ number_format($activity['activeDays']) }}</dd></div>
    </dl>

    <div class="ws-activity-scroll" data-activity-scroll>
        <div class="ws-activity-stage" data-activity-stage hidden>
            <canvas tabindex="0" role="img" aria-label="Learning activity by date. Use the arrow keys to inspect dates."
                aria-describedby="learning-activity-navigation"></canvas>
            <span class="ws-activity-tooltip" data-activity-tooltip aria-hidden="true" hidden></span>
        </div>
        <div class="ws-activity-calendar" data-activity-calendar style="--activity-weeks: {{ count($activity['weeks']) }}">
            <div class="ws-activity-months" aria-hidden="true">
                @foreach ($activity['weeks'] as $week)
                    <span>{{ $week['month'] }}</span>
                @endforeach
            </div>
            <div class="ws-activity-weekdays" aria-hidden="true">
                <span>Mon</span><span>Wed</span><span>Fri</span>
            </div>
            <div class="ws-activity-scene" role="group" aria-label="Completed lessons by date">
                @foreach ($activity['weeks'] as $week)
                    <div class="ws-activity-week" data-activity-week>
                        @foreach ($week['days'] as $day)
                            @if ($day)
                                @php($details = $day['label'].' · '.$day['count'].' '.Str::plural('lesson', $day['count']))
                                <span class="ws-activity-day" data-activity-date="{{ $day['date'] }}" data-activity-count="{{ $day['count'] }}"
                                    data-activity-level="{{ min($day['count'], 4) }}" aria-label="{{ $details }}" title="{{ $details }}"></span>
                            @else
                                <span aria-hidden="true"></span>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="ws-activity-navigation" id="learning-activity-navigation" hidden>
        <span data-activity-calendar-hint>Choose a day or use the arrow keys.</span>
        <span data-activity-skyline-hint>Drag to rotate · Double-click to reset</span>
        <button type="button" class="ws-text-link" data-activity-reset>Reset view</button>
        <button type="button" class="ws-text-link" aria-pressed="false" data-activity-sound hidden>Sound off</button>
    </div>

    <div class="ws-activity-key">
        <p data-activity-range><time datetime="{{ $activity['start']->toDateString() }}">{{ $activity['start']->format('d M Y') }}</time>
            – <time datetime="{{ $activity['today']->toDateString() }}">{{ $activity['today']->format('d M Y') }}</time></p>
        <ul aria-label="Lessons completed per day">
            @foreach (['0', '1', '2', '3', '4+'] as $level => $label)
                <li><span data-activity-level="{{ $level }}" aria-hidden="true"></span>{{ $label }}</li>
            @endforeach
        </ul>
    </div>

    <div class="ws-activity-highlights" role="group" aria-label="Highlight learning activity" hidden>
        <button type="button" aria-pressed="false" data-activity-highlight="current">Current streak <strong></strong></button>
        <button type="button" aria-pressed="false" data-activity-highlight="longest">Longest streak <strong></strong></button>
        <button type="button" aria-pressed="false" data-activity-highlight="busiest">Busiest day <strong></strong></button>
    </div>
    <noscript><p class="ws-note">Longest streak: {{ $activity['longestStreak'] }} {{ Str::plural('day', $activity['longestStreak']) }}</p></noscript>

    <div class="ws-activity-inspect" hidden>
        <label for="learning-activity-date">Find a day</label>
        <input type="date" id="learning-activity-date" value="{{ $activity['today']->toDateString() }}"
            min="{{ $activity['start']->toDateString() }}" max="{{ $activity['today']->toDateString() }}">
        <output for="learning-activity-date" data-activity-detail></output>
    </div>

    @if ($activity['total'] === 0)
        <p class="ws-note">Your first completed lesson will appear here.</p>
    @endif
</x-workspace.card>
