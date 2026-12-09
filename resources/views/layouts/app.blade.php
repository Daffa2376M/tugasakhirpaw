<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistem Manajemen Warnet')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-body: #f4f6fb;
            --nav-bg: #111827;
            --accent: #4f46e5;
        }
        body {
            background-color: var(--bg-body);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .navbar-warnet {
            background: linear-gradient(90deg, #0f172a 0%, #1e1b4b 100%);
        }
        .navbar-warnet .nav-link {
            color: rgba(255, 255, 255, 0.82);
            border-radius: 0.5rem;
            padding: 0.45rem 0.85rem;
            transition: all 0.15s ease;
        }
        .navbar-warnet .nav-link:hover,
        .navbar-warnet .nav-link.active {
            color: #fff;
            background-color: rgba(99, 102, 241, 0.28);
        }
        .card-modern {
            border: none;
            border-radius: 0.85rem;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.06);
        }
        .pc-card {
            border-radius: 0.85rem;
            border: 2px solid transparent;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .pc-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.1);
        }
        .pc-kosong { border-color: #10b981; background: #ffffff; }
        .pc-digunakan { border-color: #f59e0b; background: #fffbeb; }
        .pc-rusak { border-color: #ef4444; background: #fef2f2; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .card-modern { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
        }
    </style>
    @stack('styles')
</head>
<body>
    @auth
    <nav class="navbar navbar-expand-lg navbar-dark navbar-warnet shadow-sm no-print">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2"
               href="{{ Auth::user()->role === 'admin' ? route('admin.dashboard') : route('member.dashboard') }}">
                <i class="bi bi-pc-display-horizontal text-info fs-4"></i>
                <span>INTERNET <span class="text-info">CAFE</span></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1">
                    @if(Auth::user()->role === 'admin')
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                               href="{{ route('admin.dashboard') }}">
                                <i class="bi bi-speedometer2 me-1"></i> Monitoring PC
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.walkin') ? 'active' : '' }}"
                               href="{{ route('admin.walkin') }}">
                                <i class="bi bi-person-plus me-1"></i> Transaksi Walk-In
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.makanan') ? 'active' : '' }}"
                               href="{{ route('admin.makanan') }}">
                                <i class="bi bi-cup-hot me-1"></i> Pesan Makanan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.laporan') ? 'active' : '' }}"
                               href="{{ route('admin.laporan') }}">
                                <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.master') ? 'active' : '' }}"
                               href="{{ route('admin.master') }}">
                                <i class="bi bi-sliders me-1"></i> Data Master
                            </a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('member.dashboard') ? 'active' : '' }}"
                               href="{{ route('member.dashboard') }}">
                                <i class="bi bi-pc-display me-1"></i> Booking & Status PC
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('member.riwayat') ? 'active' : '' }}"
                               href="{{ route('member.riwayat') }}">
                                <i class="bi bi-clock-history me-1"></i> Riwayat Sesi Saya
                            </a>
                        </li>
                    @endif
                </ul>

                <div class="d-flex align-items-center gap-3 text-white">
                    <div class="text-end small">
                        <div class="fw-semibold">{{ Auth::user()->nama }}</div>
                        <span class="badge {{ Auth::user()->role === 'admin' ? 'bg-danger' : 'bg-info text-dark' }}">
                            {{ strtoupper(Auth::user()->role) }} &bull; {{ Auth::user()->id_user }}
                        </span>
                    </div>
                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>
    @endauth

    <main class="container py-4 flex-grow-1">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm no-print" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm no-print" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm no-print" role="alert">
                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle-fill me-1"></i> Periksa kembali input Anda:</div>
                <ul class="mb-0 small">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-white border-top py-3 mt-auto text-center text-muted small no-print">
        <div class="container">
            Sistem Manajemen Warnet &copy; 2026 &mdash; Kelompok 11 Teknik Informatika UTM
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
