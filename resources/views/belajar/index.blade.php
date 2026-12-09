@extends('layouts.belajar')

@section('title', 'Portal Belajar RPL SMK — Kurikulum 6 Level (Dasar s/d Ujikom)')

@section('content')
@php
    $levels = config('kurikulum.levels', []);
    $totalModules = collect($levels)->sum(fn ($lvl) => count($lvl['modules']));
@endphp

<div class="container py-4">

    <!-- HERO BANNER KURIKULUM -->
    <div class="p-4 p-lg-5 mb-4 rounded-4 shadow-sm text-white" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 65%, #312e81 100%); border-left: 6px solid #ef4444;">
        <div class="row align-items-center gy-3">
            <div class="col-lg-8">
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <span class="badge bg-danger px-3 py-1 fw-semibold">
                        <i class="bi bi-mortarboard-fill me-1"></i> Kurikulum Terstruktur RPL SMK
                    </span>
                    <span class="badge bg-light text-dark px-3 py-1 fw-semibold">
                        {{ count($levels) }} Level &bull; {{ $totalModules }} Modul Interaktif
                    </span>
                </div>
                <h1 class="display-6 fw-bold mb-2 text-white">Portal Belajar Pemrograman Web &amp; Mobile RPL</h1>
                <p class="lead text-light opacity-90 mb-4 fs-6">
                    Disusun berurutan dari <strong>nol (Logika &amp; Algoritma)</strong>, HTML/CSS/JS, Bootstrap, Git, PHP Native &amp; MySQL, OOP, hingga <strong>Laravel Modern, Role Management, Flutter</strong>, dan berakhir di <strong>Ujikom / UKK</strong>. Setiap materi berdiri di halamannya sendiri lengkap dengan simulator animasi interaktif.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('belajar.kurikulum.show', 'algoritma') }}" class="btn btn-primary px-4 fw-bold shadow-sm">
                        <i class="bi bi-play-fill me-1"></i> Mulai dari Level 1 (Langkah #1)
                    </a>
                    <a href="{{ route('belajar.modul1') }}" class="btn btn-outline-light px-3 fw-semibold">
                        <i class="bi bi-fire me-1 text-danger"></i> Lompat ke Level 3: Laravel
                    </a>
                    <a href="{{ route('belajar.ukk.panduan') }}" class="btn btn-warning text-dark px-3 fw-bold">
                        <i class="bi bi-award-fill me-1"></i> Target Akhir: Ujikom
                    </a>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="bg-white bg-opacity-10 border border-light border-opacity-25 rounded-4 p-3 small">
                    <div class="fw-bold text-warning text-uppercase mb-2" style="font-size: 0.72rem; letter-spacing: 0.8px;">
                        <i class="bi bi-signpost-split-fill me-1"></i> Alur Belajar Berjenjang
                    </div>
                    <ol class="mb-0 ps-3 text-light opacity-90" style="line-height: 1.65;">
                        <li><strong>Level 1:</strong> Logika, Open Source, HTML/CSS/JS, Bootstrap, Git</li>
                        <li><strong>Level 2:</strong> PHP Dasar, MySQL, PHP+MySQL, PHP OOP</li>
                        <li><strong>Level 3:</strong> Inti Laravel (Folder, MVC, Blade, Migration, ORM, CRUD)</li>
                        <li><strong>Level 4:</strong> Keamanan Web &amp; Role Management</li>
                        <li><strong>Level 5:</strong> 7 Arsitektur Laravel Lanjutan</li>
                        <li><strong>Level 6:</strong> Odoo/WordPress, Flutter, PKL &rarr; <strong>Ujikom</strong></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER LEVEL INTERAKTIF (TANPA RELOAD) -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 bg-white p-3 rounded-4 shadow-sm border">
        <div class="d-flex flex-wrap gap-2" id="levelFilterTabs">
            <button type="button" class="btn btn-sm btn-dark fw-semibold rounded-pill px-3 active" onclick="filterKurikulumLevel('ALL', this)">
                Semua Level ({{ $totalModules }})
            </button>
            @foreach($levels as $lvl)
                <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold rounded-pill px-3" onclick="filterKurikulumLevel('{{ $lvl['id'] }}', this)">
                    {{ $lvl['code'] }} ({{ count($lvl['modules']) }})
                </button>
            @endforeach
        </div>
        <div class="small text-muted">
            <i class="bi bi-info-circle me-1"></i> Klik modul mana saja untuk membuka simulator khusus topik tersebut
        </div>
    </div>

    <!-- DAFTAR MODUL DIKELOMPOKKAN PER LEVEL -->
    <div class="space-y-4">
        @foreach($levels as $lvl)
            @php
                $badgeCls = match ($lvl['badge_color']) {
                    'primary' => 'bg-primary text-white',
                    'success' => 'bg-success text-white',
                    'danger' => 'bg-danger text-white',
                    'dark' => 'bg-dark text-white',
                    'warning' => 'bg-warning text-dark',
                    default => 'bg-primary text-white',
                };
                $btnOutlineCls = match ($lvl['badge_color']) {
                    'success' => 'btn-outline-success',
                    'danger' => 'btn-outline-danger',
                    'warning' => 'btn-outline-dark',
                    default => 'btn-outline-primary',
                };
            @endphp
            <section class="kurikulum-level-section mb-5" data-level="{{ $lvl['id'] }}">
                <div class="d-flex flex-column flex-md-row md:align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom" style="border-bottom-width: 2px !important; border-color: {{ $lvl['accent'] }}33 !important;">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge {{ $badgeCls }} px-2 py-1 font-monospace" @if($lvl['badge_color'] === 'indigo') style="background-color: #4f46e5;" @endif>
                                {{ $lvl['code'] }}
                            </span>
                            <h4 class="fw-bold mb-0 text-dark">{{ $lvl['title'] }}</h4>
                        </div>
                        <p class="text-muted small mb-0">{{ $lvl['subtitle'] }}</p>
                    </div>
                    <span class="badge bg-light text-secondary border align-self-start align-self-md-center">
                        {{ count($lvl['modules']) }} Topik Fokus
                    </span>
                </div>

                <div class="row g-3">
                    @foreach($lvl['modules'] as $mod)
                        <div class="col-md-6 col-lg-4">
                            <div class="card h-100 border-0 shadow-sm rounded-4 hover-shadow transition" style="border-top: 4px solid {{ $lvl['accent'] }} !important;">
                                <div class="card-body p-3 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                            <span class="badge bg-light text-dark border font-monospace">
                                                Langkah #{{ str_pad((string) $mod['step'], 2, '0', STR_PAD_LEFT) }}
                                            </span>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle" style="font-size: 0.68rem;">
                                                {{ $mod['source'] }}
                                            </span>
                                        </div>

                                        <div class="d-flex align-items-start gap-2 mb-2">
                                            <div class="rounded-3 p-2 d-flex align-items-center justify-content-center flex-shrink-0 text-white" style="background-color: {{ $lvl['accent'] }}; width: 38px; height: 38px;">
                                                <i class="bi {{ $mod['icon'] }} fs-6"></i>
                                            </div>
                                            <div>
                                                <h6 class="fw-bold text-dark mb-0 lh-sm">{{ $mod['title'] }}</h6>
                                                <span class="text-muted" style="font-size: 0.72rem;">
                                                    <i class="bi bi-cpu me-1"></i>{{ $mod['tag'] }}
                                                </span>
                                            </div>
                                        </div>

                                        <p class="text-secondary small mb-3">
                                            {{ $mod['summary'] }}
                                        </p>
                                    </div>

                                    <a href="{{ route($mod['route'], $mod['route_params']) }}" class="btn btn-sm {{ $btnOutlineCls }} w-100 fw-semibold rounded-3">
                                        Buka Materi &amp; Simulator <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

</div>
@endsection

@push('scripts')
<script>
    function filterKurikulumLevel(levelId, btn) {
        document.querySelectorAll('#levelFilterTabs button').forEach(b => {
            b.classList.remove('btn-dark', 'active');
            b.classList.add('btn-outline-secondary');
        });
        btn.classList.remove('btn-outline-secondary');
        btn.classList.add('btn-dark', 'active');

        document.querySelectorAll('.kurikulum-level-section').forEach(sec => {
            if (levelId === 'ALL' || sec.getAttribute('data-level') === String(levelId)) {
                sec.classList.remove('d-none');
            } else {
                sec.classList.add('d-none');
            }
        });
    }
</script>
@endpush
