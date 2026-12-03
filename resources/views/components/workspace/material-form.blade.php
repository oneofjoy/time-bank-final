@props(['id', 'action', 'replace' => false, 'label' => null, 'inDialog' => false])
@php
    $extensions = config('timebank.materials.extensions');
    $maxBytes = config('timebank.materials.max_size_bytes');
    $label ??= $replace ? 'Replacement file' : 'Learning material';
@endphp
<form method="post" action="{{ $action }}" enctype="multipart/form-data" class="ws-form ws-material-form" data-material-form>
    @csrf
    @if ($replace) @method('PATCH') @endif
    <x-workspace.field :id="$id" name="material_file" type="file" :label="$label" error-bag="materials" data-material-file
        :accept="implode(',', array_map(fn ($ext) => '.'.$ext, $extensions))" :data-extensions="implode(',', $extensions)"
        :data-max-bytes="$maxBytes" :aria-describedby="$id.'-help '.$id.'-selection'" required />
    <p class="ws-note" id="{{ $id }}-help">PDF, DOCX, PPTX, JPEG, or PNG. Up to {{ intdiv($maxBytes, 1024 * 1024) }} MiB per file.</p>
    <p class="ws-material-selection" id="{{ $id }}-selection" role="status" data-material-selection hidden></p>
    <div class="ws-action-row">
        <x-workspace.button type="submit" data-material-submit :data-loading-label="$replace ? 'Replacing file…' : 'Uploading…'">
            {{ $replace ? 'Replace file' : 'Upload material' }}
        </x-workspace.button>
        @if ($inDialog)<x-workspace.button variant="secondary" data-dialog-close>Go back</x-workspace.button>@endif
    </div>
</form>
