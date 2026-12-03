@props(['title', 'member', 'parent' => null, 'admin' => false])
<header class="ws-topbar">
    <div class="ws-topbar-inner">
        <div class="ws-topbar-start">
            <x-workspace.icon-button icon="panel" label="Collapse sidebar" class="ws-desktop-toggle"
                data-sidebar-toggle data-js-only aria-controls="workspace-sidebar" aria-expanded="true" />
            <x-workspace.icon-button icon="menu" label="Open navigation" class="ws-mobile-toggle"
                data-dialog-open="workspace-navigation" data-js-only aria-haspopup="dialog" aria-controls="workspace-navigation" />
            <x-workspace.breadcrumb :title="$title" :parent="$parent" :admin="$admin" />
        </div>
        <div class="ws-topbar-actions">
            @if (! $admin && $member->wallet)
                @php
                    $creditBalance = \App\Support\TimeCredits::format($member->wallet->available_minutes);
                    $creditLabel = $creditBalance === '1' ? 'Time Credit' : 'Time Credits';
                @endphp
                <a class="ws-credit-chip" href="{{ route('workspace.wallet') }}" aria-label="{{ $creditBalance }} available {{ $creditLabel }}">
                    <x-workspace.icon name="clock" />
                    <span>{{ $creditBalance }} <span class="ws-credit-chip-label">{{ $creditLabel }}</span></span>
                </a>
            @endif
            <x-workspace.dropdown label="Account menu for {{ $member->name }}">
                <x-slot:trigger>
                    <x-workspace.avatar :member="$member" />
                    <span class="ws-account-name">{{ $member->name }}</span>
                    <x-workspace.icon name="down" />
                </x-slot:trigger>
                <div class="ws-dropdown-user">
                    <x-workspace.avatar :member="$member" />
                    <div><strong>{{ $member->name }}</strong><span>{{ $member->email }}</span></div>
                </div>
                @if (! $admin)
                    <a href="{{ route('workspace.profile') }}"><x-workspace.icon name="user" /> My Profile</a>
                    @can('access-admin')<a href="{{ route('admin.overview') }}"><x-workspace.icon name="overview" /> Administration</a>@endcan
                @endif
                <a href="{{ route('workspace.settings') }}"><x-workspace.icon name="settings" /> Settings</a>
                <form action="{{ route('logout') }}" method="post">
                    @csrf
                    <button type="submit"><x-workspace.icon name="logout" /> Log Out</button>
                </form>
            </x-workspace.dropdown>
        </div>
    </div>
</header>
