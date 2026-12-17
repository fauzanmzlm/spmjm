<nav class="sidebar sidebar-offcanvas" id="sidebar">
    <ul class="nav">
        <li class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <a class="nav-link" href="{{ route('dashboard') }}">
                <i class="mdi mdi-view-dashboard-outline menu-icon"></i>
                <span class="menu-title">Papan Pemuka</span>
            </a>
        </li>
        @foreach ($menu as $kumpulan)
            @php
                $anak = $kumpulan['anak'] ?? [];
                $terbuka = collect($anak)->contains(fn (array $item): bool => request()->route('slug') === $item['slug'])
                    || request()->route('slug') === ($kumpulan['slug'] ?? null);
            @endphp
            @if ($anak === [])
                <li class="nav-item {{ $terbuka ? 'active' : '' }}">
                    <a class="nav-link" href="{{ route('modul.tunjuk', $kumpulan['slug']) }}">
                        <i class="mdi {{ $kumpulan['ikon'] }} menu-icon"></i>
                        <span class="menu-title">{{ $kumpulan['label'] }}</span>
                    </a>
                </li>
            @else
                <li class="nav-item {{ $terbuka ? 'active' : '' }}">
                    <a class="nav-link" data-toggle="collapse" href="#menu-{{ $loop->index }}" aria-expanded="{{ $terbuka ? 'true' : 'false' }}" aria-controls="menu-{{ $loop->index }}">
                        <i class="mdi {{ $kumpulan['ikon'] }} menu-icon"></i>
                        <span class="menu-title">{{ $kumpulan['label'] }}</span>
                        <i class="menu-arrow"></i>
                    </a>
                    <div class="collapse {{ $terbuka ? 'show' : '' }}" id="menu-{{ $loop->index }}">
                        <ul class="nav flex-column sub-menu">
                            @foreach ($anak as $item)
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->route('slug') === $item['slug'] ? 'active' : '' }}" href="{{ route('modul.tunjuk', $item['slug']) }}">{{ $item['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </li>
            @endif
        @endforeach
    </ul>
</nav>
