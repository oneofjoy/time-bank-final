@props(['message'])
<div class="ws-flash" data-flash>
    <p role="status"><x-workspace.icon name="info" /> {{ $message }}</p>
    <x-workspace.icon-button icon="close" label="Dismiss message" data-flash-dismiss data-js-only />
</div>
