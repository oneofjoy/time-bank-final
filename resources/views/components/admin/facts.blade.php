@props(['facts'])
<dl class="ws-data-grid">
    @foreach ($facts as $label => $value)
        <div><dt>{{ $label }}</dt><dd>{{ $value ?? '—' }}</dd></div>
    @endforeach
</dl>
