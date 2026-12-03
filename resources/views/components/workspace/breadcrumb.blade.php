@props(['title', 'parent' => null, 'admin' => false])
<nav class="ws-breadcrumb" aria-label="Breadcrumb">
    @if ($admin)
        <a href="{{ route('admin.overview') }}">Administration</a>
    @elseif (request()->routeIs('workspace'))
        <span>Workspace</span>
    @else
        <a href="{{ route('workspace') }}">Workspace</a>
    @endif
    <x-workspace.icon name="chevron" />
    @if ($parent)
        <a href="{{ route($parent[1]) }}">{{ $parent[0] }}</a>
        <x-workspace.icon name="chevron" />
    @endif
    <span aria-current="page">{{ $title }}</span>
</nav>
