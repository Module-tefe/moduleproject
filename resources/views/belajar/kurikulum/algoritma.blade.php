@extends('layouts.belajar')

@section('title', $module['title'] . ' — Portal Belajar RPL')

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum._header')

    <!-- RINGKASAN BAB BERPIKIR KOMPUTASIONAL -->
    <div class="p-4 rounded-4 text-white mb-4 shadow-sm" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
        <div class="row align-items-center gy-3">
            <div class="col-lg-8">
                <span class="badge bg-warning text-dark fw-bold mb-2">BAB 1 DIPERDALAM • SETARA KULIAH BERPIKIR KOMPUTASIONAL</span>
                <h4 class="fw-bold mb-1">12 Sub-Bab Terfokus: Logika, Algoritma, Pseudocode Formal &amp; Flowchart ISO</h4>
                <p class="small text-light opacity-90 mb-0">
                    Bukan sekadar 5 baris MULAI–SELESAI. Setiap sub-bab berdiri pada halaman fokusnya sendiri lengkap dengan konsep berpikir komputasional, notasi formal kuliah, dan simulator interaktif.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="{{ route('belajar.kurikulum.algoritma.sub', 'dekomposisi') }}" class="btn btn-warning text-dark fw-bold px-4">
                    <i class="bi bi-play-fill me-1"></i> Mulai Sub-Bab 1
                </a>
            </div>
        </div>
    </div>

    <!-- 3 KELOMPOK SUB-BAB -->
    @foreach($algoritmaGroups as $grp)
        <section class="mb-4">
            <div class="d-flex align-items-center gap-2 pb-2 mb-3 border-bottom">
                <span class="badge font-monospace text-white" style="background-color: {{ $grp['color'] }};">{{ $grp['code'] }}</span>
                <h5 class="fw-bold mb-0 text-dark">{{ $grp['title'] }}</h5>
            </div>

            <div class="row g-3">
                @foreach($grp['items'] as $item)
                    <div class="col-md-6 col-lg-3">
                        <div class="card h-100 border-0 shadow-sm rounded-4" style="border-top: 4px solid {{ $grp['color'] }} !important;">
                            <div class="card-body p-3 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-light text-dark border font-monospace">Sub-Bab #{{ $item['num'] }}</span>
                                        <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.68rem;">{{ $item['badge'] }}</span>
                                    </div>
                                    <div class="d-flex align-items-start gap-2 mb-2">
                                        <div class="rounded-3 p-2 text-white flex-shrink-0 d-flex align-items-center justify-content-center" style="background-color: {{ $grp['color'] }}; width: 34px; height: 34px;">
                                            <i class="bi {{ $item['icon'] }}"></i>
                                        </div>
                                        <h6 class="fw-bold text-dark mb-0 small lh-sm">{{ $item['title'] }}</h6>
                                    </div>
                                    <p class="text-muted small mb-3">{{ $item['subtitle'] }}</p>
                                </div>
                                <a href="{{ route('belajar.kurikulum.algoritma.sub', $item['slug']) }}" class="btn btn-sm btn-outline-primary w-100 fw-semibold">
                                    Buka Sub-Bab #{{ $item['num'] }} &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    @include('belajar.kurikulum._footer')
</div>
@endsection
