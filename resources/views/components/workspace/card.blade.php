@props(['title' => null, 'description' => null])
<section {{ $attributes->class('ws-card') }}>
    @if ($title)
        <header class="ws-card-header">
            <div>
                <h2>{{ $title }}</h2>
                @if ($description)<p>{{ $description }}</p>@endif
            </div>
            {{ $actions ?? '' }}
        </header>
    @endif
    {{ $slot }}
</section>
