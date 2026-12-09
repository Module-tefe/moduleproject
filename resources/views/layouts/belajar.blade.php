<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Belajar Kurikulum RPL SMK')</title>

    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bs-font-sans-serif: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            --font-code: 'Fira Code', monospace;
            --vsc-topbar-h: 56px;
            --vsc-sidebar-w: 292px;
        }
        html, body {
            font-family: var(--bs-font-sans-serif);
            background-color: #f8fafc;
            color: #1e293b;
            overflow-x: clip;
            max-width: 100%;
        }
        .code-font { font-family: var(--font-code); }

        /* TOP BAR (Selalu di atas sidebar & modal sticky lain) */
        .vsc-topbar {
            height: var(--vsc-topbar-h);
            background: #111827;
            border-bottom: 1px solid #27272a;
            position: sticky;
            top: 0;
            z-index: 1040;
        }
        .navbar-brand-badge {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            font-size: 0.72rem;
            padding: 3px 8px;
            border-radius: 6px;
            font-weight: 700;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        /* IDE 2-PANE SHELL */
        .vsc-shell {
            display: flex;
            flex: 1 1 auto;
            min-height: calc(100vh - var(--vsc-topbar-h));
            width: 100%;
        }
        .vsc-sidebar {
            width: var(--vsc-sidebar-w);
            flex: 0 0 var(--vsc-sidebar-w);
            background: #18181b;
            color: #d4d4d8;
            border-right: 1px solid #27272a;
            position: sticky;
            top: var(--vsc-topbar-h);
            height: calc(100vh - var(--vsc-topbar-h));
            overflow-y: auto;
            overflow-x: hidden;
            z-index: 1010;
            transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.2s ease;
        }
        body.vsc-sidebar-collapsed .vsc-sidebar {
            margin-left: calc(-1 * var(--vsc-sidebar-w));
            opacity: 0;
            pointer-events: none;
        }
        .vsc-sidebar::-webkit-scrollbar,
        .vsc-offcanvas::-webkit-scrollbar { width: 6px; }
        .vsc-sidebar::-webkit-scrollbar-thumb,
        .vsc-offcanvas::-webkit-scrollbar-thumb { background: #3f3f46; border-radius: 99px; }

        .vsc-main {
            flex: 1 1 auto;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }

        /* VS CODE EXPLORER TREE & SMOOTH FOLDER ANIMATION */
        .vsc-explorer-header {
            border-bottom: 1px solid #27272a;
            background: #141417;
            position: sticky;
            top: 0;
            z-index: 5;
        }
        .vsc-mini-action:hover { color: #ffffff !important; }
        .vsc-item {
            display: flex;
            align-items: center;
            width: 100%;
            padding-top: 5px;
            padding-bottom: 5px;
            padding-right: 10px;
            font-size: 0.78rem;
            color: #d4d4d8;
            text-decoration: none;
            border-left: 2px solid transparent;
            transition: background 0.14s ease, color 0.14s ease, border-color 0.14s ease;
            line-height: 1.3;
        }
        .vsc-item:hover {
            background: #27272a;
            color: #ffffff;
        }
        .vsc-item.active {
            background: #094771;
            color: #ffffff;
            font-weight: 600;
            border-left-color: #38bdf8;
        }
        .vsc-chevron {
            font-size: 0.65rem;
            color: #a1a1aa;
            transition: transform 0.22s cubic-bezier(0.4, 0, 0.2, 1);
            flex-shrink: 0;
        }
        .vsc-folder.open > .vsc-folder-btn .vsc-chevron {
            transform: rotate(90deg);
            color: #ffffff;
        }
        .vsc-children {
            display: grid;
            grid-template-rows: 0fr;
            transition: grid-template-rows 0.26s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .vsc-folder.open > .vsc-children {
            grid-template-rows: 1fr;
        }
        .vsc-children-inner {
            overflow: hidden;
            position: relative;
        }
        .vsc-guide {
            position: absolute;
            top: 0;
            bottom: 4px;
            width: 1px;
            background: rgba(161, 161, 170, 0.2);
            pointer-events: none;
        }
        .vsc-ext {
            font-family: var(--font-code);
            font-size: 0.62rem;
            font-weight: 700;
            text-transform: uppercase;
            width: 28px;
            flex-shrink: 0;
            text-align: right;
        }

        /* SHARED EDUCATIONAL ANIMATIONS & CODE BOXES */
        .pipeline-node {
            border: 2px solid #e2e8f0;
            background: #ffffff;
            border-radius: 12px;
            padding: 16px;
            position: relative;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .pipeline-node.active-hit {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2), 0 10px 15px -3px rgba(59, 130, 246, 0.1);
            transform: translateY(-4px) scale(1.02);
        }
        .pipeline-node.success-hit { border-color: #10b981 !important; box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.2); }
        .pipeline-node.error-hit { border-color: #ef4444 !important; box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.2); }
        @keyframes pulseDataPacket {
            0% { transform: scale(0.9); opacity: 0.6; }
            50% { transform: scale(1.15); opacity: 1; filter: drop-shadow(0 0 8px #38bdf8); }
            100% { transform: scale(0.9); opacity: 0.6; }
        }
        .data-packet { animation: pulseDataPacket 1.5s infinite; }

        .code-box, pre {
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 10px;
            font-family: var(--font-code);
            font-size: 0.84rem;
            line-height: 1.55;
            position: relative;
            max-width: 100%;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-word;
        }
        .code-box .token-keyword { color: #f43f5e; font-weight: 600; }
        .code-box .token-class { color: #38bdf8; font-weight: 600; }
        .code-box .token-string { color: #a3e635; }
        .code-box .token-comment { color: #64748b; font-style: italic; }
        .code-box .token-var { color: #fbbf24; }

        .majastic-brand-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(255, 255, 255, 0.85);
        }
        .majastic-brand-card:hover {
            transform: translateY(-4px) scale(1.02);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.4) !important;
            border-color: #fbbf24 !important;
        }
        .hover-white { transition: color 0.2s ease; }
        .hover-white:hover { color: #ffffff !important; text-decoration: underline !important; }

        /* GLOBAL RESPONSIVE PROTECTION (MOBILE / TABLET) */
        svg { max-width: 100%; height: auto; }
        .card, .container, .container-fluid { min-width: 0; }
        @media (max-width: 575.98px) {
            .btn-group { display: flex; flex-wrap: wrap; width: 100%; }
            .btn-group > .btn { flex: 1 1 auto; border-radius: 6px !important; margin: 2px; font-size: 0.75rem; }
            .display-6 { font-size: 1.45rem !important; }
            h3 { font-size: 1.2rem !important; }
            .code-box, pre { font-size: 0.76rem; }
        }
    </style>
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">

    @php
        $isBelajarAuthed = !empty($ssoUser);
    @endphp

    <!-- SINGLE-LINE CLEAN TOP BAR (NO WRAPPING, HIGH Z-INDEX) -->
    <header class="vsc-topbar d-flex align-items-center px-2 px-lg-3">
        <div class="d-flex align-items-center justify-content-between w-100 gap-2 flex-nowrap">

            <!-- Kiri: Toggle Explorer + Workspace Switcher -->
            <div class="d-flex align-items-center gap-2 min-w-0 flex-nowrap">
                @if($isBelajarAuthed)
                    <!-- Tombol Drawer Explorer (Mobile & Tablet) -->
                    <button
                        type="button"
                        class="btn btn-sm btn-outline-secondary text-white border-secondary border-opacity-75 d-lg-none flex-shrink-0 text-nowrap"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#vscMobileDrawer"
                        aria-label="Buka Explorer Kurikulum"
                    >
                        <i class="bi bi-layout-sidebar-inset me-1"></i><span class="d-none d-sm-inline">Explorer</span>
                    </button>

                    <!-- Tombol Collapse Sidebar (Desktop >= lg) -->
                    <button
                        type="button"
                        class="btn btn-sm btn-outline-secondary text-light border-secondary border-opacity-50 d-none d-lg-inline-flex align-items-center flex-shrink-0"
                        onclick="document.body.classList.toggle('vsc-sidebar-collapsed')"
                        title="Tampilkan / Sembunyikan VS Code Explorer"
                    >
                        <i class="bi bi-layout-sidebar-inset"></i>
                    </button>

                    <!-- Switcher Workspace (Portal Belajar <-> Majastic Sentry) -->
                    <div class="dropdown flex-shrink-0">
                        <button class="btn btn-sm btn-outline-secondary border-secondary border-opacity-75 text-white dropdown-toggle d-flex align-items-center gap-2 py-1 px-2 rounded-3 text-nowrap" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="background: rgba(255,255,255,0.06);">
                            <span class="navbar-brand-badge"><i class="bi bi-fire me-1"></i>LARAVEL SMK</span>
                            <span class="small fw-semibold d-none d-md-inline">Portal Belajar</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-dark shadow-lg border border-secondary border-opacity-50 mt-2" style="min-width: 290px;">
                            <li class="px-3 py-1 text-uppercase text-secondary fw-bold" style="font-size: 0.68rem; letter-spacing: 1px;">
                                Pilih Workspace Studio
                            </li>
                            <li>
                                <a class="dropdown-item py-2 d-flex align-items-center justify-content-between" href="{{ route('eskul.index') }}">
                                    <div>
                                        <div class="fw-bold small text-info"><i class="bi bi-kanban-fill me-2"></i>Majastic Sentry: Kelas 11</div>
                                        <div class="text-light opacity-75" style="font-size: 0.72rem;">Sprint, Use Case, Obsidian Vault &amp; Guardrail PR</div>
                                    </div>
                                    <span class="badge bg-success ms-2"><i class="bi bi-unlock-fill me-1"></i>SSO Aktif</span>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 active d-flex align-items-center justify-content-between" href="{{ route('home') }}">
                                    <div>
                                        <div class="fw-bold small"><i class="bi bi-mortarboard-fill text-warning me-2"></i>Portal Belajar Kurikulum RPL</div>
                                        <div class="text-light opacity-75" style="font-size: 0.72rem;">Explorer 6 Level (Dasar s/d Ujikom)</div>
                                    </div>
                                    <span class="badge bg-success ms-2">Aktif</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <span class="d-none d-xl-inline-block text-secondary small text-truncate ms-1" style="font-size: 0.78rem;">
                        Kurikulum RPL SMK &bull; 6 Level &bull; 28 Modul Interaktif
                    </span>
                @else
                    <div class="d-flex align-items-center gap-2 py-1 px-2 rounded-3 text-nowrap">
                        <span class="navbar-brand-badge"><i class="bi bi-fire me-1"></i>LARAVEL SMK</span>
                        <span class="small fw-semibold text-white">Portal Belajar RPL</span>
                    </div>
                    <span class="d-none d-md-inline-block text-secondary small text-truncate ms-1" style="font-size: 0.78rem;">
                        Gerbang Autentikasi Terpadu &bull; SSO Majastic Ecosystem
                    </span>
                @endif
            </div>

            <!-- Kanan: Tautan Cepat & Status Akun Terpadu (Non-Wrapping) -->
            <div class="d-flex align-items-center gap-2 flex-shrink-0 flex-nowrap">
                @if($isBelajarAuthed)
                    <a href="{{ route('belajar.index') }}" class="btn btn-sm {{ request()->routeIs('home') || request()->routeIs('belajar.index') ? 'btn-primary' : 'btn-outline-light' }} text-nowrap fw-semibold">
                        <i class="bi bi-map me-1"></i><span class="d-none d-sm-inline">Peta</span>
                    </a>
                    <a href="{{ route('belajar.ukk.panduan') }}" class="btn btn-sm btn-warning text-dark fw-bold text-nowrap">
                        <i class="bi bi-mortarboard-fill me-1"></i>Ujikom
                    </a>

                    <div class="dropdown flex-shrink-0">
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-success text-light border-success border-opacity-75 dropdown-toggle d-flex align-items-center gap-1 text-nowrap fw-semibold"
                            style="background: rgba(16, 185, 129, 0.14);"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            <span>{{ $ssoUser['avatar'] ?? '👤' }}</span>
                            <span class="d-none d-md-inline text-truncate" style="max-width: 110px;">{{ $ssoUser['name'] }}</span>
                            <span class="badge bg-success d-none d-xl-inline-block" style="font-size: 0.62rem;">SSO</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark shadow-lg border border-secondary border-opacity-50 mt-2" style="min-width: 265px;">
                            <li class="px-3 py-2 border-bottom border-secondary border-opacity-25">
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <span class="fw-bold text-white small text-truncate">{{ $ssoUser['name'] }}</span>
                                    <span class="badge {{ !empty($ssoUser['is_internal']) ? 'bg-info text-dark' : 'bg-secondary' }}" style="font-size: 0.65rem;">
                                        {{ $ssoUser['tier_label'] }}
                                    </span>
                                </div>
                                <div class="text-secondary font-monospace text-truncate mt-0.5" style="font-size: 0.72rem;">
                                    {{ $ssoUser['email'] }}
                                </div>
                                @if(!empty($ssoUser['project_name']))
                                    <div class="text-info small mt-1" style="font-size: 0.7rem;">
                                        <i class="bi bi-folder-check me-1"></i>Projek: {{ $ssoUser['project_name'] }}
                                    </div>
                                @endif
                            </li>
                            <li>
                                <a class="dropdown-item py-2 small text-info fw-semibold d-flex align-items-center justify-content-between" href="{{ route('eskul.index') }}">
                                    <span><i class="bi bi-kanban-fill me-2"></i>Buka Majastic Sentry</span>
                                    <span class="badge bg-success-subtle text-success" style="font-size: 0.65rem;">Auto-Login</span>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider border-secondary border-opacity-25"></li>
                            <li>
                                <form action="{{ route('belajar.logout') }}" method="POST" class="px-2 py-1">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger w-100 text-start">
                                        <i class="bi bi-box-arrow-right me-2"></i>Keluar Sesi Terpadu
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    <a
                        href="{{ route('eskul.login') }}"
                        class="btn btn-sm btn-outline-light text-nowrap fw-semibold"
                    >
                        <i class="bi bi-kanban me-1"></i><span class="d-none d-sm-inline">Login </span>Majastic Sentry
                    </a>
                @endif
            </div>
        </div>
    </header>

    @if($isBelajarAuthed)
        <!-- MOBILE / TABLET OFFCANVAS EXPLORER DRAWER -->
        <div class="offcanvas offcanvas-start text-bg-dark vsc-offcanvas" tabindex="-1" id="vscMobileDrawer" style="width: 300px; max-width: 85vw; background: #18181b;">
            <div class="offcanvas-header py-2 border-bottom border-secondary border-opacity-25">
                <h6 class="offcanvas-title fw-bold small text-white"><i class="bi bi-folder2-open me-2 text-warning"></i>Kurikulum Explorer</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body p-0">
                @include('layouts._explorer_tree')
            </div>
        </div>
    @endif

    <!-- IDE 2-PANE BODY: LEFT VS CODE EXPLORER + RIGHT FLUID CONTENT -->
    <div class="vsc-shell">
        @if($isBelajarAuthed)
            <aside class="vsc-sidebar d-none d-lg-block">
                @include('layouts._explorer_tree')
            </aside>
        @endif

        <div class="vsc-main">
            <main class="flex-grow-1">
                @if(session('belajar_sso_notice'))
                    <div class="container pt-3 pb-0">
                        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm small mb-0 d-flex align-items-center justify-content-between" role="alert">
                            <div>
                                <i class="bi bi-shield-check me-2"></i>{{ session('belajar_sso_notice') }}
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    </div>
                @endif
                @yield('content')
            </main>

            <!-- FOOTER ELEGAN DENGAN BRANDING MAJASTIC STUDIO -->
            <footer class="text-white border-top border-secondary border-opacity-50 py-4 py-lg-5 mt-5" style="background: radial-gradient(circle at 50% 0%, #1f2937 0%, #0f172a 60%, #030712 100%);">
                <div class="container">
                    <div class="row align-items-center gy-4">
                        <div class="col-lg-4 text-center text-lg-start">
                            <div class="d-inline-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-danger p-2 shadow-sm"><i class="bi bi-fire fs-6"></i></span>
                                <span class="fs-5 fw-bold text-white tracking-wide">LARAVEL SMK</span>
                            </div>
                            <p class="text-secondary small mb-3 lh-sm">
                                Platform Pembelajaran Terstruktur RPL/PPLG SMK (Logika, PHP Native, MySQL, Laravel Modern, Flutter, &amp; Ujikom).
                            </p>
                            <div class="d-flex flex-wrap gap-1 justify-content-center justify-content-lg-start">
                                <span class="badge bg-dark border border-secondary text-light">Laravel {{ Illuminate\Foundation\Application::VERSION }}</span>
                                <span class="badge bg-dark border border-secondary text-light">PHP {{ PHP_VERSION }}</span>
                                <span class="badge bg-primary bg-opacity-75">6 Level Kurikulum</span>
                            </div>
                        </div>

                        <div class="col-lg-4 text-center">
                            <div class="majastic-brand-card p-3 px-4 rounded-4 d-inline-block shadow" style="background: rgba(255, 255, 255, 0.98);">
                                <div class="d-flex align-items-center justify-content-center gap-2 mb-2">
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-0 font-monospace small" style="font-size: 0.68rem; letter-spacing: 1px;">
                                        OFFICIAL BRAND
                                    </span>
                                    <span class="text-secondary small fw-bold text-uppercase" style="font-size: 0.72rem; letter-spacing: 1.5px;">by:</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-center gap-3">
                                    <img src="{{ asset('images/majastic-studio.png') }}" alt="Majastic Studio Logo" style="height: 54px; width: auto; object-fit: contain;">
                                    <div class="text-start border-start ps-3 border-secondary-subtle">
                                        <span class="d-block fw-bolder text-dark font-monospace fs-5" style="letter-spacing: 2px; line-height: 1.1;">MAJASTIC</span>
                                        <span class="d-block text-secondary small fw-semibold" style="letter-spacing: 4px; font-size: 0.72rem;">S T U D I O</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 text-center text-lg-end">
                            <h6 class="text-white fw-bold small text-uppercase tracking-wider mb-2">
                                <i class="bi bi-compass me-1 text-warning"></i> Navigasi Cepat
                            </h6>
                            <ul class="list-unstyled small mb-0 text-secondary">
                                <li class="mb-1"><a href="{{ route('belajar.index') }}" class="text-secondary text-decoration-none hover-white">&rarr; Peta Kurikulum 6 Level</a></li>
                                <li class="mb-1"><a href="{{ route('belajar.kurikulum.show', 'algoritma') }}" class="text-secondary text-decoration-none hover-white">&rarr; Level 1: 12 Sub-Bab Algoritma</a></li>
                                <li class="mb-1"><a href="{{ route('belajar.modul1') }}" class="text-secondary text-decoration-none hover-white">&rarr; Level 3: Inti Framework Laravel</a></li>
                                <li class="mb-1"><a href="{{ route('belajar.ukk.panduan') }}" class="text-warning text-decoration-none hover-white">&rarr; Level 6: Puncak Ujikom / UKK</a></li>
                                <li><a href="{{ route('eskul.index') }}" class="text-info fw-semibold text-decoration-none hover-white">&rarr; Majastic Sentry: Mode Ekstrakurikuler</a></li>
                            </ul>
                        </div>
                    </div>

                    <div class="border-top border-secondary border-opacity-25 mt-4 pt-3 text-center small text-secondary">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                            <span>&copy; {{ date('Y') }} <strong>Portal Belajar Web RPL SMK</strong> &bull; Pendidikan Vokasi PPLG / RPL.</span>
                            <span class="text-light text-opacity-75 font-monospace" style="font-size: 0.76rem;">
                                Crafted by: <strong class="text-warning">MAJASTIC Studio</strong>
                            </span>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleVscFolder(btn) {
            const folder = btn.closest('.vsc-folder');
            if (folder) {
                folder.classList.toggle('open');
            }
        }

        function vscExpandAll(open) {
            document.querySelectorAll('.vsc-folder').forEach(f => {
                f.classList.toggle('open', open);
            });
        }
    </script>
    @include('partials.sso_cache_sync', ['ssoPayload' => $ssoUser ?? null])
    @stack('scripts')
</body>
</html>
