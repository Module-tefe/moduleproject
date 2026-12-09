<div class="card border-0 shadow-sm rounded-4 mt-4 bg-white">
    <div class="card-body p-3 p-md-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
        <div>
            @if($prevModule)
                <div class="text-muted" style="font-size: 0.72rem;">Materi Sebelumnya</div>
                <a href="{{ route($prevModule['route'], $prevModule['route_params']) }}" class="fw-bold text-decoration-none text-dark">
                    &larr; #{{ $prevModule['step'] }} {{ $prevModule['title'] }}
                </a>
            @else
                <div class="text-muted small">Anda berada di langkah awal kurikulum!</div>
            @endif
        </div>
        <div class="text-sm-end">
            @if($nextModule)
                <div class="text-muted" style="font-size: 0.72rem;">Lanjut ke Materi Berikutnya</div>
                <a href="{{ route($nextModule['route'], $nextModule['route_params']) }}" class="btn btn-primary btn-sm fw-bold px-3 mt-1">
                    #{{ $nextModule['step'] }} {{ $nextModule['title'] }} <i class="bi bi-arrow-right ms-1"></i>
                </a>
            @endif
        </div>
    </div>
</div>
