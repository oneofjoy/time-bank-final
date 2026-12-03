<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · TimeBank</title>
    <link rel="icon" type="image/png" href="{{ asset('landing/Assets/Logo/timebank-logomark.png') }}">
    @vite(['resources/css/workspace.css', 'resources/js/workspace.js'])
</head>
<body>
    <a class="ws-skip" href="#workspace-main">Skip to content</a>
    <div class="ws-shell" data-workspace>
        <aside class="ws-sidebar" id="workspace-sidebar">
            <x-workspace.sidebar :admin="$admin ?? false" />
        </aside>
        <dialog class="ws-drawer" id="workspace-navigation" aria-label="Workspace navigation">
            <x-workspace.sidebar mobile :admin="$admin ?? false" />
        </dialog>
        <div class="ws-main-column">
            <x-workspace.topbar :title="$title" :member="auth()->user()" :parent="$parent ?? null" :admin="$admin ?? false" />
            <noscript>
                <details class="ws-fallback-nav">
                    <summary>Workspace navigation</summary>
                    <x-workspace.sidebar mobile fallback :admin="$admin ?? false" />
                </details>
            </noscript>
            <main id="workspace-main" class="wrap ws-content" tabindex="-1">
                @if (session()->has('status'))
                    <x-workspace.flash :message="session('status')" />
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
