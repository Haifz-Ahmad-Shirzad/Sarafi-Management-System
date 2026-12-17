@props(['name' => 'grid'])
<svg {{ $attributes->class('size-5') }} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('grid') <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/> @break
        @case('arrow-in') <path d="M12 3v12m-5-5 5 5 5-5M4 16v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4"/> @break
        @case('truck') <path d="M3 5h12v13H3zM15 9h4l3 4v5h-7"/><circle cx="7" cy="18" r="2" fill="#142c4d"/><circle cx="18" cy="18" r="2" fill="#142c4d"/> @break
        @case('box') <path d="m3 7 9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10M7.5 5l9 4"/> @break
        @case('money') <rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 12h.01M18 12h.01"/> @break
        @case('users') <circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M16 5a3 3 0 0 1 0 6m1 3a5 5 0 0 1 4 5"/> @break
        @case('receipt') <path d="M5 3h14v18l-3-2-4 2-4-2-3 2V3zm4 5h6m-6 4h6m-6 4h3"/> @break
        @case('return') <path d="m8 7-5 5 5 5M3 12h13a4 4 0 0 1 0 8"/> @break
        @case('adjust') <path d="M4 6h16M4 12h16M4 18h16"/><circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="9" cy="18" r="2"/> @break
        @case('chart') <path d="M3 3v18h18M7 16l4-5 4 2 5-7"/><path d="M16 6h4v4"/> @break
        @case('web') <circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18 15 15 0 0 1 0-18"/> @break
        @case('external') <path d="M13 5h6v6m0-6L9 15m9-1v5H5V6h5"/> @break
        @case('card') <rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18M7 15h3"/> @break
        @case('shield') <path d="M12 3 4 6v6c0 5 5 8 8 9 3-1 8-4 8-9V6l-8-3zm-4 9 3 3 5-6"/> @break
        @case('leaf') <path d="M20 4C9 4 4 9 4 15a5 5 0 0 0 5 5c6 0 11-5 11-16ZM4 20l9-9"/> @break
        @case('check') <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/> @break
        @case('warning') <path d="M12 3 2 20h20L12 3zm0 6v5m0 3h.01"/> @break
        @default <path d="M4 4h16v16H4zM8 8h8m-8 4h8m-8 4h5"/>
    @endswitch
</svg>
