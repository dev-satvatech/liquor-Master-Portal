@props(['name'])

<svg {{ $attributes->class('icon') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('dashboard')<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>@break
        @case('bottle')<path d="M10 2h4v4l2 3v12a1 1 0 0 1-1 1H9a1 1 0 0 1-1-1V9l2-3z"/>@break
        @case('layers')<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>@break
        @case('categories')<path d="M4 6h16"/><path d="M4 12h10"/><path d="M4 18h6"/>@break
        @case('tag')<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.5"/>@break
        @case('globe')<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/>@break
        @case('activity')<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>@break
        @case('key')<circle cx="8" cy="15" r="4.500"/><path d="M11.200 11.800L20 3"/><path d="M16 7l3 3"/>@break
        @case('users')<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M17 4a4 4 0 0 1 0 8"/><path d="M22 21a7 7 0 0 0-4-6.3"/>@break
        @case('settings')<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 15H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 9 4.6V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0 1.2 2.9H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>@break
        @case('sign-out')<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>@break
        @case('sign-in')<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/>@break
        @case('trash')<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/>@break
        @case('menu')<path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/>@break
        @case('search')<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>@break
        @case('arrow-right')<path d="M5 12h14"/><path d="M13 6l6 6-6 6"/>@break
        @case('chevron-left')<path d="M15 6l-6 6 6 6"/>@break
        @case('chevron-down')<path d="M6 9l6 6 6-6"/>@break
        @case('text-bold')<path d="M7 5h6a3.5 3.5 0 0 1 0 7H7z"/><path d="M7 12h7a3.5 3.5 0 0 1 0 7H7z"/>@break
        @case('text-italic')<path d="M11 5h6"/><path d="M7 19h6"/><path d="M14 5l-4 14"/>@break
        @case('text-underline')<path d="M7 5v5a5 5 0 0 0 10 0V5"/><path d="M5 20h14"/>@break
        @case('text-strikethrough')<path d="M5 12h14"/><path d="M16 6.5A4 4 0 0 0 12.5 5h-1A3.5 3.5 0 0 0 9 11"/><path d="M15 13a3.5 3.5 0 0 1-2.5 6h-1A4 4 0 0 1 8 17.5"/>@break
        @case('text-bullets')<path d="M9 6h11"/><path d="M9 12h11"/><path d="M9 18h11"/><path d="M4.5 6h.01"/><path d="M4.5 12h.01"/><path d="M4.5 18h.01"/>@break
        @case('text-numbers')<path d="M11 6h9"/><path d="M11 12h9"/><path d="M11 18h9"/><path d="M4 4.500L5.5 4v5"/><path d="M4 15.500a1.5 1.5 0 1 1 2.5 1.100L4 19.500h3"/>@break
        @case('text-quote')<path d="M10 7H5v6h5V7zM10 13c0 2.5-1.5 4-4 4"/><path d="M19 7h-5v6h5V7zM19 13c0 2.5-1.5 4-4 4"/>@break
        @case('text-link')<path d="M10 14a4 4 0 0 0 5.7 0l3-3A4 4 0 0 0 13 5.300l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.700l1-1"/>@break
        @case('text-clear')<path d="M6 5h12"/><path d="M12 5l-3 14"/><path d="M15 15l5 5"/><path d="M20 15l-5 5"/>@break
        @case('plus')<path d="M12 5v14"/><path d="M5 12h14"/>@break
        @case('lock')<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>@break
        @case('eye')<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>@break
        @case('eye-off')<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M1 1l22 22"/>@break
        @case('check')<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.5"/>@break
        @case('warning')<path d="M12 3L2 20h20z"/><path d="M12 10v4"/><path d="M12 17h.01"/>@break
        @case('grip')<path d="M9 5h.01"/><path d="M15 5h.01"/><path d="M9 12h.01"/><path d="M15 12h.01"/><path d="M9 19h.01"/><path d="M15 19h.01"/>@break
        @case('image')<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 16l-5-5-9 9"/>@break
        @case('info')<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>@break
    @endswitch
</svg>
