@php
    $homeUrl = filament()->getHomeUrl();
    $brandName = filament()->getBrandName();
@endphp

@if (filled($homeUrl))
    <a
        href="{{ $homeUrl }}"
        class="fi-topbar-brand"
    >
        {{ $brandName }}
    </a>
@else
    <div class="fi-topbar-brand">
        {{ $brandName }}
    </div>
@endif
