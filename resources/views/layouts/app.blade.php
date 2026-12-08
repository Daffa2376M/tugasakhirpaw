<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('description', 'Sistem Manajemen Warnet: pemantauan 5 bilik PC real-time, kasir walk-in, kantin per bilik, reservasi member, dan rekap keuangan.')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'WARNET — Sistem Bilik PC')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600;700&family=Space+Mono:wght@400;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/warnet-pvc.css') }}">
    @stack('styles')
</head>
<body>
    <a class="skip" href="#main">Lewati ke konten</a>

    @auth
    <div class="pvc-nav-shell no-print">
        <div class="pvc-wrap">
            <header class="pvc-nav">
                <div class="pvc-nav__left">
                    <a class="pvc-nav__brand cutout-word"
                       href="{{ Auth::user()->role === 'admin' ? route('admin.dashboard') : route('member.dashboard') }}"
                       aria-label="Sistem Warnet">
                        @foreach(['W','A','R','N','E','T'] as $ch)
                            <span class="cut-ch cut-ch--sm" aria-hidden="true">{{ $ch }}</span>
                        @endforeach
                    </a>

                    <nav aria-label="Navigasi utama">
                        <ul class="pvc-links">
                            @if(Auth::user()->role === 'admin')
                                <li>
                                    <a class="pvc-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
                                       href="{{ route('admin.dashboard') }}">Bilik</a>
                                </li>
                                <li>
                                    <a class="pvc-link {{ request()->routeIs('admin.walkin') ? 'is-active' : '' }}"
                                       href="{{ route('admin.walkin') }}">Walk-In</a>
                                </li>
                                <li>
                                    <a class="pvc-link {{ request()->routeIs('admin.makanan') ? 'is-active' : '' }}"
                                       href="{{ route('admin.makanan') }}">Kantin</a>
                                </li>
                                <li>
                                    <a class="pvc-link {{ request()->routeIs('admin.laporan') ? 'is-active' : '' }}"
                                       href="{{ route('admin.laporan') }}">Rekap</a>
                                </li>
                            @else
                                <li>
                                    <a class="pvc-link {{ request()->routeIs('member.dashboard') ? 'is-active' : '' }}"
                                       href="{{ route('member.dashboard') }}">Bilik &amp; Booking</a>
                                </li>
                            @endif
                        </ul>
                    </nav>
                </div>

                <div class="pvc-nav__right">
                    <span class="pvc-user-pill">
                        <span class="pvc-clock-hide" id="livePvcClock">{{ now()->format('H:i:s') }}</span>
                        <span>{{ Auth::user()->id_user }}</span>
                    </span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn--dark btn--sm">Keluar</button>
                    </form>
                </div>
            </header>
        </div>
    </div>

    <main id="main" class="pvc-main">
        <div class="pvc-wrap" style="display: flex; flex-direction: column; gap: 1.25rem;">
            @if(session('success'))
                <div class="pvc-notice no-print" role="status">
                    <span>{{ session('success') }}</span>
                    <button type="button" class="pvc-notice__close" onclick="this.parentElement.remove()" aria-label="Tutup">
                        <x-icon name="x" />
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div class="pvc-notice pvc-notice--err no-print" role="alert">
                    <span>{{ session('error') }}</span>
                    <button type="button" class="pvc-notice__close" onclick="this.parentElement.remove()" aria-label="Tutup">
                        <x-icon name="x" />
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="pvc-notice pvc-notice--err no-print" role="alert">
                    <ul style="padding-left: 1.1rem;">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="pvc-notice__close" onclick="this.parentElement.remove()" aria-label="Tutup">
                        <x-icon name="x" />
                    </button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="pvc-foot no-print">
        <span>Sistem Manajemen Warnet · Kelompok 11 TI UTM</span>
        <span>db_warnet · 5 Bilik (VIP + Non-VIP)</span>
    </footer>
    @else
    <main id="main" style="flex: 1; display: flex; flex-direction: column;">
        @if(session('success') || session('error'))
        <div class="pvc-wrap" style="padding-top: 0.85rem;">
            @if(session('success'))
                <div class="pvc-notice" role="status">
                    <span>{{ session('success') }}</span>
                    <button type="button" class="pvc-notice__close" onclick="this.parentElement.remove()" aria-label="Tutup">
                        <x-icon name="x" />
                    </button>
                </div>
            @endif
            @if(session('error'))
                <div class="pvc-notice pvc-notice--err" role="alert">
                    <span>{{ session('error') }}</span>
                    <button type="button" class="pvc-notice__close" onclick="this.parentElement.remove()" aria-label="Tutup">
                        <x-icon name="x" />
                    </button>
                </div>
            @endif
        </div>
        @endif

        @yield('content')
    </main>

    <footer class="pvc-foot no-print">
        <span>Sistem Manajemen Warnet · Kelompok 11 TI UTM</span>
        <span>db_warnet · Bangkalan</span>
    </footer>
    @endauth

    <script>
        (function () {
            const el = document.getElementById('livePvcClock');
            if (!el) return;
            setInterval(() => {
                const d = new Date();
                el.textContent = [d.getHours(), d.getMinutes(), d.getSeconds()]
                    .map(n => String(n).padStart(2, '0')).join(':');
            }, 1000);
        })();
    </script>
    @stack('scripts')
</body>
</html>
