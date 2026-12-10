<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TourLink') — Jejaring Destinasi Pesisir Arunika</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="d-flex">
    <aside id="tlSidebar" class="tl-sidebar d-flex flex-column p-3">
        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom border-secondary border-opacity-25">
            <a href="{{ route('dashboard') }}" class="text-decoration-none text-white d-flex align-items-center gap-2">
                <span class="rounded-3 bg-teal px-2 py-1 fw-bold" style="background:#0d9488;">TL</span>
                <div>
                    <div class="fw-bold lh-1">TourLink</div>
                    <small class="text-info opacity-75" style="font-size:0.7rem;">MIS &amp; DSS • PAR 207</small>
                </div>
            </a>
            <button class="btn btn-sm btn-outline-light d-lg-none" type="button" onclick="document.getElementById('tlSidebar').classList.remove('show')">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <ul class="nav flex-column mb-auto">
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            </li>

            <div class="tl-sidebar-section">Jejaring &amp; Kemitraan</div>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('stakeholders.*') ? 'active' : '' }}" href="{{ route('stakeholders.index') }}">
                    <i class="bi bi-people"></i> 1. Stakeholder
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('network.*') ? 'active' : '' }}" href="{{ route('network.index') }}">
                    <i class="bi bi-diagram-3"></i> 2. Network Mapping
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('partnerships.*') ? 'active' : '' }}" href="{{ route('partnerships.index') }}">
                    <i class="bi bi-file-earmark-check"></i> 3. Kemitraan &amp; MoU
                </a>
            </li>

            <div class="tl-sidebar-section">Operasional &amp; Koordinasi</div>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('programs.*') ? 'active' : '' }}" href="{{ route('programs.index') }}">
                    <i class="bi bi-kanban"></i> 4. Program Kolaborasi
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('communications.*') ? 'active' : '' }}" href="{{ route('communications.index') }}">
                    <i class="bi bi-chat-dots"></i> 5. Forum &amp; Rapat
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('resources.*') ? 'active' : '' }}" href="{{ route('resources.index') }}">
                    <i class="bi bi-cash-coin"></i> 6. Sumber Daya &amp; Manfaat
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('risks.*') ? 'active' : '' }}" href="{{ route('risks.index') }}">
                    <i class="bi bi-shield-exclamation"></i> 7. Manajemen Risiko
                </a>
            </li>

            <div class="tl-sidebar-section">Evaluasi, Tata Kelola &amp; DSS</div>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('assessments.*') && request('tab', 'performance') === 'performance' ? 'active' : '' }}" href="{{ route('assessments.index', ['tab' => 'performance']) }}">
                    <i class="bi bi-graph-up-arrow"></i> 8. Kinerja Kemitraan
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('assessments.*') && request('tab') === 'sustainability' ? 'active' : '' }}" href="{{ route('assessments.index', ['tab' => 'sustainability']) }}">
                    <i class="bi bi-globe-asia-australia"></i> 9. Keberlanjutan (TBL)
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('policies.*') ? 'active' : '' }}" href="{{ route('policies.index') }}">
                    <i class="bi bi-bank"></i> 10. Kebijakan &amp; Tata Kelola
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('assessments.*') && request('tab') === 'chse' ? 'active' : '' }}" href="{{ route('assessments.index', ['tab' => 'chse']) }}">
                    <i class="bi bi-heart-pulse"></i> 11. CHSE &amp; Shared Value
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('dss.*') ? 'active' : '' }}" href="{{ route('dss.index') }}">
                    <i class="bi bi-sliders"></i> 12. DSS &amp; Readiness Gate
                </a>
            </li>

            <div class="tl-sidebar-section">Pelaporan &amp; Sistem</div>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('documents.*') ? 'active' : '' }}" href="{{ route('documents.index') }}">
                    <i class="bi bi-folder2-open"></i> Arsip MoU, PKS &amp; Poster
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                    <i class="bi bi-file-earmark-bar-graph"></i> Laporan &amp; Analisis Desain
                </a>
            </li>
            @if(auth()->user()?->isAdmin())
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.index') }}">
                        <i class="bi bi-gear-wide-connected"></i> Administrasi Sistem
                    </a>
                </li>
            @endif
        </ul>

        <div class="mt-3 pt-3 border-top border-secondary border-opacity-25 small">
            <div class="text-white-50" style="font-size:0.75rem;">Studi Kasus:</div>
            <div class="fw-semibold text-white">Pesisir Arunika</div>
        </div>
    </aside>

    <div class="tl-main flex-grow-1">
        <header class="tl-topbar px-4 py-2 d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" onclick="document.getElementById('tlSidebar').classList.add('show')">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <h6 class="mb-0 fw-bold text-dark">@yield('page-title', 'TourLink Dashboard')</h6>
                    <small class="text-muted">@yield('page-subtitle', 'Sistem Informasi Manajemen Jejaring & Kemitraan Pariwisata Pesisir Arunika')</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                @php
                    $unreadCount = auth()->user()?->internalNotifications()->whereNull('read_at')->count() ?? 0;
                @endphp
                <a href="{{ route('communications.index') }}" class="btn btn-sm btn-light position-relative" title="Notifikasi Internal">
                    <i class="bi bi-bell"></i>
                    @if($unreadCount > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $unreadCount }}</span>
                    @endif
                </a>

                <a href="{{ route('profile.index') }}" class="text-end d-none d-sm-block text-decoration-none text-dark" title="Profil Akun &amp; Ganti Kata Sandi">
                    <div class="fw-semibold small lh-sm">{{ auth()->user()->name }}</div>
                    <span class="badge badge-soft-info" style="font-size:0.7rem;">
                        {{ auth()->user()->role?->name }} ({{ auth()->user()->username }})
                    </span>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-box-arrow-right"></i> Keluar
                    </button>
                </form>
            </div>
        </header>

        <main class="p-4 flex-grow-1">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Terjadi kesalahan validasi:</div>
                    <ul class="mb-0 small">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="px-4 py-3 border-top bg-white small text-muted d-flex justify-content-between flex-wrap gap-2">
            <span><strong>TourLink</strong> — Tourism Network &amp; Partnership Management System (PAR 207)</span>
            <span>Studi Kasus: Jejaring Destinasi Pesisir Arunika • Laravel + Bootstrap 5 + Chart.js + Cytoscape.js</span>
        </footer>
    </div>
</div>
@stack('scripts')
</body>
</html>
