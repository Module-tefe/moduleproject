<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 pb-3 border-bottom">
    <div class="min-w-0">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <a href="{{ route('belajar.kurikulum.show', 'algoritma') }}" class="btn btn-outline-secondary btn-sm py-0 px-2">
                <i class="bi bi-arrow-left me-1"></i>Daftar 12 Sub-Bab
            </a>
            <span class="badge font-monospace text-white" style="background-color: {{ $currentGroup['color'] }};">
                {{ $currentGroup['code'] }} &bull; Sub-Bab {{ $currentSub['num'] }}/{{ $totalSubs }}
            </span>
            <span class="badge bg-light text-dark border">{{ $currentSub['badge'] }}</span>
        </div>
        <h3 class="fw-bold mb-1 text-dark">
            <i class="bi {{ $currentSub['icon'] }} me-2" style="color: {{ $currentGroup['color'] }};"></i>{{ $currentSub['num'] }}. {{ $currentSub['title'] }}
        </h3>
        <p class="text-muted small mb-0">{{ $currentSub['subtitle'] }}</p>
    </div>

    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
        @if($prevSub)
            <a href="{{ route('belajar.kurikulum.algoritma.sub', $prevSub['slug']) }}" class="btn btn-outline-secondary btn-sm text-nowrap">
                <i class="bi bi-chevron-left"></i> Sub #{{ $prevSub['num'] }}
            </a>
        @endif
        @if($nextSub)
            <a href="{{ route('belajar.kurikulum.algoritma.sub', $nextSub['slug']) }}" class="btn btn-primary btn-sm fw-semibold text-nowrap">
                Sub #{{ $nextSub['num'] }} <i class="bi bi-chevron-right"></i>
            </a>
        @elseif($nextModule)
            <a href="{{ route($nextModule['route'], $nextModule['route_params']) }}" class="btn btn-success btn-sm fw-semibold text-nowrap">
                Lanjut Modul #{{ $nextModule['step'] }} <i class="bi bi-chevron-right"></i>
            </a>
        @endif
    </div>
</div>
