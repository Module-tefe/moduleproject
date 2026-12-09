<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 pb-3 border-bottom">
    <div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <a href="{{ route('belajar.index') }}" class="btn btn-outline-secondary btn-sm py-0 px-2">
                <i class="bi bi-arrow-left me-1"></i>Peta Kurikulum
            </a>
            <span class="badge font-monospace" style="background-color: {{ $level['accent'] }};">
                {{ $level['code'] }} &bull; Langkah #{{ str_pad((string) $module['step'], 2, '0', STR_PAD_LEFT) }} / {{ $totalModules }}
            </span>
            <span class="badge bg-light text-dark border">{{ $module['source'] }}</span>
        </div>
        <h3 class="fw-bold mb-1 text-dark">
            <i class="bi {{ $module['icon'] }} me-2" style="color: {{ $level['accent'] }};"></i>{{ $module['title'] }}
        </h3>
        <p class="text-muted small mb-0">{{ $module['summary'] }}</p>
    </div>

    <div class="d-flex gap-2 flex-shrink-0">
        @if($prevModule)
            <a href="{{ route($prevModule['route'], $prevModule['route_params']) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-chevron-left"></i> Sebelumnya
            </a>
        @endif
        @if($nextModule)
            <a href="{{ route($nextModule['route'], $nextModule['route_params']) }}" class="btn btn-primary btn-sm fw-semibold">
                Lanjut #{{ $nextModule['step'] }} <i class="bi bi-chevron-right"></i>
            </a>
        @endif
    </div>
</div>
