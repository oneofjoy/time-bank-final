@props(['id', 'title'])
<dialog id="{{ $id }}" class="ws-modal" aria-labelledby="{{ $id }}-title">
    <div class="ws-modal-inner">
        <div class="ws-modal-header">
            <h2 id="{{ $id }}-title">{{ $title }}</h2>
            <x-workspace.icon-button icon="close" label="Close {{ $title }}" data-dialog-close autofocus />
        </div>
        {{ $slot }}
    </div>
</dialog>
