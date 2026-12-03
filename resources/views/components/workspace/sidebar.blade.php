@props(['mobile' => false, 'fallback' => false, 'admin' => false])
<div class="ws-sidebar-inner">
    <div class="ws-sidebar-head">
        <a class="ws-brand" href="{{ route($admin ? 'admin.overview' : 'workspace') }}" aria-label="TimeBank Overview">
            <img src="{{ asset('landing/Assets/Logo/timebank-logomark.png') }}" width="34" height="34" alt="">
            <span class="ws-brand-text">Time<span>Bank</span></span>
        </a>
        @if ($mobile && ! $fallback)
            <x-workspace.icon-button icon="close" label="Close navigation" data-dialog-close />
        @endif
    </div>
    <nav class="ws-navigation" data-workspace-nav="{{ $admin ? 'admin' : 'member' }}"
        aria-label="{{ $admin ? 'Administrator workspace' : 'Member workspace' }}">
        @foreach (config($admin ? 'workspace.admin_navigation' : 'workspace.navigation') as $group => $items)
            <x-workspace.nav-group :label="$group" :items="$items" :icon="config('workspace.navigation_group_icons.'.$group)"
                :class="! $admin && $loop->last ? 'ws-nav-account' : ''" />
        @endforeach
    </nav>
</div>
