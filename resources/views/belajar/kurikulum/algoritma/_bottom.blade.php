<div class="card border-0 shadow-sm rounded-4 mt-4 bg-white">
    <div class="card-body p-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
        <div>
            @if($prevSub)
                <div class="text-muted" style="font-size: 0.72rem;">Sub-Bab Sebelumnya</div>
                <a href="{{ route('belajar.kurikulum.algoritma.sub', $prevSub['slug']) }}" class="fw-bold text-decoration-none text-dark small">
                    &larr; #{{ $prevSub['num'] }} {{ $prevSub['title'] }}
                </a>
            @else
                <a href="{{ route('belajar.kurikulum.show', 'algoritma') }}" class="fw-bold text-decoration-none text-muted small">
                    &larr; Kembali ke Peta 12 Sub-Bab
                </a>
            @endif
        </div>
        <div class="text-sm-end">
            @if($nextSub)
                <div class="text-muted" style="font-size: 0.72rem;">Lanjut ke Sub-Bab Berikutnya</div>
                <a href="{{ route('belajar.kurikulum.algoritma.sub', $nextSub['slug']) }}" class="btn btn-primary btn-sm fw-bold px-3 mt-1">
                    #{{ $nextSub['num'] }} {{ $nextSub['title'] }} <i class="bi bi-arrow-right ms-1"></i>
                </a>
            @elseif($nextModule)
                <div class="text-muted" style="font-size: 0.72rem;">Bab Logika &amp; Algoritma Selesai!</div>
                <a href="{{ route($nextModule['route'], $nextModule['route_params']) }}" class="btn btn-success btn-sm fw-bold px-3 mt-1">
                    Lanjut Langkah #{{ $nextModule['step'] }}: {{ $nextModule['title'] }} <i class="bi bi-arrow-right ms-1"></i>
                </a>
            @endif
        </div>
    </div>
</div>
