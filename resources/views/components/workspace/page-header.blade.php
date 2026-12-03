@props(['title', 'description' => null])
<header {{ $attributes->class('ws-page-header') }}>
    <div>
        <h1>{{ $title }}</h1>
        @if ($description)<p>{{ $description }}</p>@endif
    </div>
    @if (isset($actions))
        <div class="ws-page-actions">{{ $actions }}</div>
    @endif
</header>
