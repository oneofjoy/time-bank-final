@props(['id', 'title', 'action', 'description', 'variant' => 'primary', 'method' => 'POST', 'confirm' => false])
<x-workspace.button :variant="$variant" data-js-only data-dialog-open="{{ $id }}" aria-haspopup="dialog" aria-controls="{{ $id }}">
    {{ $title }}
</x-workspace.button>
<x-workspace.modal :id="$id" :title="$title">
    <p>{{ $description }}</p>
    <form method="post" action="{{ $action }}" class="ws-action-row">
        @csrf
        @if ($method !== 'POST') @method($method) @endif
        @if ($confirm)<input type="hidden" name="confirm" value="1">@endif
        <x-workspace.button type="submit" :variant="$variant">{{ $title }}</x-workspace.button>
        <x-workspace.button variant="secondary" data-dialog-close>Go back</x-workspace.button>
    </form>
</x-workspace.modal>
<noscript>
    <details>
        <summary>{{ $title }}</summary>
        <p>{{ $description }}</p>
        <form method="post" action="{{ $action }}">
            @csrf
            @if ($method !== 'POST') @method($method) @endif
            @if ($confirm)<input type="hidden" name="confirm" value="1">@endif
            <x-workspace.button type="submit" :variant="$variant">{{ $title }}</x-workspace.button>
        </form>
    </details>
</noscript>
