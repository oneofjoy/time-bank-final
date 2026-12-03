@props(['name'])
<svg {{ $attributes->class('ws-icon') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('overview') <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/> @break
        @case('compass') <circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5 5-2Z"/> @break
        @case('book') <path d="M12 6a6 6 0 0 0-4-1.5H3v14h5a6 6 0 0 1 4 1.5 6 6 0 0 1 4-1.5h5v-14h-5A6 6 0 0 0 12 6v14"/> @break
        @case('teaching') <rect x="3" y="4" width="18" height="12" rx="2"/><path d="M12 16v4m-4 0h8M8 11l2.5-2.5 2 2L16 7"/> @break
        @case('skills') <path d="M12 3 3 8l9 5 9-5-9-5Zm-9 9 9 5 9-5M3 16l9 5 9-5"/> @break
        @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
        @case('calendar') <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-13 5h2m4 0h2"/> @break
        @case('wallet') <path d="M20 8V6a2 2 0 0 0-2-2H6a3 3 0 0 0 0 6h13a2 2 0 0 1 2 2v6a2 2 0 0 1-2 2H6a3 3 0 0 1-3-3V7m18 6h-5a1.5 1.5 0 0 0 0 3h5"/> @break
        @case('user') <circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/> @break
        @case('settings') <path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2" fill="var(--icon-surface,#fff)"/><circle cx="15" cy="12" r="2" fill="var(--icon-surface,#fff)"/><circle cx="9" cy="18" r="2" fill="var(--icon-surface,#fff)"/> @break
        @case('panel') <rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16m-4-11h2m-2 4h2"/> @break
        @case('menu') <path d="M4 6h16M4 12h16M4 18h16"/> @break
        @case('close') <path d="m6 6 12 12M18 6 6 18"/> @break
        @case('chevron') <path d="m9 6 6 6-6 6"/> @break
        @case('down') <path d="m6 9 6 6 6-6"/> @break
        @case('arrow') <path d="M4 12h15m-6-6 6 6-6 6"/> @break
        @case('logout') <path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5m3-8h8m-4-4 4 4-4 4"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('receipt') <path d="M5 3l2 2 2-2 3 2 3-2 2 2 2-2v18l-2-2-2 2-3-2-3 2-2-2-2 2V3Zm4 6h6m-6 5h6"/> @break
        @case('file') <path d="M6 3h8l4 4v14H6zM14 3v5h4M9 12h6m-6 4h6"/> @break
        @case('info') <circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/> @break
    @endswitch
</svg>
