@extends('layouts.belajar')
@section('title', $currentSub['num'] . '. ' . $currentSub['title'] . ' — Berpikir Komputasional')

@push('styles')
<style>
    .svg-node rect, .svg-node polygon, .svg-node ellipse, .svg-node circle {
        transition: all 0.25s ease;
    }
    .svg-node.active rect, .svg-node.active polygon, .svg-node.active ellipse, .svg-node.active circle {
        stroke: #2563eb !important;
        stroke-width: 3px !important;
        fill: #dbeafe !important;
        filter: drop-shadow(0 4px 10px rgba(37, 99, 235, 0.25));
    }
</style>
@endpush

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum.algoritma._top')

    <!-- 1. ANIMASI FLOWCHART SVG ISO LENGKAP (DENGAN LOOPBACK & PREPARATION) -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold mb-0"><i class="bi bi-diagram-2-fill text-primary me-2"></i>Tracer Animasi Flowchart Standar ISO (Login Maksimal 3&times; Loop)</h6>
                <span class="text-muted small">Amati penggunaan simbol <strong>Preparation (Segi Enam)</strong>, <strong>Decision (Belah Ketupat)</strong>, &amp; garis panah loopback anti-silang</span>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary btn-sm fw-bold" onclick="playIsoChart(false)">Simulasi Salah 3x (Blokir)</button>
                <button type="button" class="btn btn-success btn-sm fw-bold" onclick="playIsoChart(true)">Simulasi Sukses di Try #2</button>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="row g-4 align-items-center">
                <div class="col-lg-7 text-center overflow-auto">
                    <svg viewBox="0 0 460 440" width="100%" style="max-width: 460px;">
                        <defs>
                            <marker id="arrow" markerWidth="8" markerHeight="8" refX="6" refY="3" orient="auto">
                                <path d="M0,0 L0,6 L7,3 z" fill="#475569" />
                            </marker>
                        </defs>

                        <!-- Lines -->
                        <line x1="170" y1="45" x2="170" y2="75" stroke="#475569" stroke-width="2" marker-end="url(#arrow)" />
                        <line x1="170" y1="115" x2="170" y2="145" stroke="#475569" stroke-width="2" marker-end="url(#arrow)" />
                        <line x1="170" y1="185" x2="170" y2="215" stroke="#475569" stroke-width="2" marker-end="url(#arrow)" />
                        <!-- Decision Benar -> Success -->
                        <line x1="170" y1="275" x2="170" y2="325" stroke="#16a34a" stroke-width="2" marker-end="url(#arrow)" />
                        <text x="178" y="302" font-size="11" font-weight="700" fill="#16a34a">YA</text>
                        <!-- Decision Salah -> Decision Coba < 3 -->
                        <line x1="245" y1="245" x2="310" y2="245" stroke="#dc2626" stroke-width="2" marker-end="url(#arrow)" />
                        <text x="260" y="238" font-size="11" font-weight="700" fill="#dc2626">TIDAK</text>
                        <!-- Loopback Ya (< 3) back to Input -->
                        <polyline points="370,215 370,165 245,165" fill="none" stroke="#2563eb" stroke-width="2" marker-end="url(#arrow)" />
                        <text x="376" y="190" font-size="11" font-weight="700" fill="#2563eb">YA (&lt;3)</text>
                        <!-- Loopback Tidak (==3) -> Blokir -->
                        <line x1="370" y1="275" x2="370" y2="325" stroke="#dc2626" stroke-width="2" marker-end="url(#arrow)" />
                        <text x="376" y="302" font-size="11" font-weight="700" fill="#dc2626">TIDAK (Habis)</text>
                        <!-- Both end to SELESAI -->
                        <line x1="170" y1="365" x2="255" y2="405" stroke="#475569" stroke-width="2" marker-end="url(#arrow)" />
                        <line x1="370" y1="365" x2="285" y2="405" stroke="#475569" stroke-width="2" marker-end="url(#arrow)" />

                        <!-- NODES -->
                        <g id="fc-start" class="svg-node">
                            <ellipse cx="170" cy="25" rx="60" ry="18" fill="#f8fafc" stroke="#475569" stroke-width="2" />
                            <text x="170" y="29" text-anchor="middle" font-size="11" font-weight="700">MULAI (Terminator)</text>
                        </g>
                        <g id="fc-prep" class="svg-node">
                            <polygon points="105,75 235,75 248,95 235,115 105,115 92,95" fill="#f8fafc" stroke="#475569" stroke-width="2" />
                            <text x="170" y="99" text-anchor="middle" font-size="11" font-weight="700">try &larr; 0 (Preparation)</text>
                        </g>
                        <g id="fc-input" class="svg-node">
                            <polygon points="105,145 245,145 230,185 90,185" fill="#f8fafc" stroke="#475569" stroke-width="2" />
                            <text x="170" y="169" text-anchor="middle" font-size="11" font-weight="700">READ(pin); try++</text>
                        </g>
                        <g id="fc-dec1" class="svg-node">
                            <polygon points="170,215 245,245 170,275 95,245" fill="#f8fafc" stroke="#475569" stroke-width="2" />
                            <text x="170" y="249" text-anchor="middle" font-size="11" font-weight="700">pin == "1234"?</text>
                        </g>
                        <g id="fc-dec2" class="svg-node">
                            <polygon points="370,215 430,245 370,275 310,245" fill="#f8fafc" stroke="#475569" stroke-width="2" />
                            <text x="370" y="249" text-anchor="middle" font-size="11" font-weight="700">try &lt; 3?</text>
                        </g>
                        <g id="fc-ok" class="svg-node">
                            <rect x="95" y="325" width="150" height="38" rx="6" fill="#f8fafc" stroke="#475569" stroke-width="2" />
                            <text x="170" y="348" text-anchor="middle" font-size="11" font-weight="700">Masuk Dashboard</text>
                        </g>
                        <g id="fc-fail" class="svg-node">
                            <rect x="295" y="325" width="150" height="38" rx="6" fill="#f8fafc" stroke="#475569" stroke-width="2" />
                            <text x="370" y="348" text-anchor="middle" font-size="11" font-weight="700">Akun Terblokir!</text>
                        </g>
                        <g id="fc-end" class="svg-node">
                            <ellipse cx="270" cy="415" rx="55" ry="18" fill="#f8fafc" stroke="#475569" stroke-width="2" />
                            <text x="270" y="419" text-anchor="middle" font-size="11" font-weight="700">SELESAI</text>
                        </g>
                    </svg>
                </div>

                <div class="col-lg-5 small">
                    <div id="fcLogBox" class="bg-dark text-info p-3 rounded-3 font-monospace mb-3" style="min-height: 150px;">
                        Pilih salah satu skenario simulasi di atas untuk melihat node ISO menyala mengikuti alur cabang!
                    </div>
                    <div class="alert alert-light border mb-0">
                        <strong>Kenapa Flowchart Memakai Segi Enam &amp; 2 Cabang Jelas?</strong>
                        <ul class="mb-0 ps-3 mt-1">
                            <li><strong>Preparation (Segi Enam):</strong> Menyiapkan counter <code>try &larr; 0</code> sekali saja (bukan di dalam loop).</li>
                            <li><strong>Garis Panah Kembali:</strong> Selalu kembali ke titik <em>sebelum</em> input, bukan kembali ke Preparation agar counter tidak reset ke 0!</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('belajar.kurikulum.algoritma._bottom')
</div>
@endsection

@push('scripts')
<script>
    let fcTimers = [];
    function playIsoChart(succeedOnSecond) {
        fcTimers.forEach(clearTimeout);
        fcTimers = [];
        document.querySelectorAll('.svg-node.active').forEach(el => el.classList.remove('active'));

        const seq = succeedOnSecond ? [
            ['fc-start', 'MULAI eksekusi flowchart login.'],
            ['fc-prep', 'Preparation: try ← 0 (hanya dijalankan sekali di awal!).'],
            ['fc-input', 'Input Try #1: user ketik "9999", try menjadi 1.'],
            ['fc-dec1', 'Decision #1: "9999" == "1234" ? -> TIDAK.'],
            ['fc-dec2', 'Decision #2: try (1) < 3 ? -> YA, ulangi lewat jalur loopback!'],
            ['fc-input', 'Input Try #2: user ketik "1234", try menjadi 2.'],
            ['fc-dec1', 'Decision #1: "1234" == "1234" ? -> YA!'],
            ['fc-ok', 'Process: Buka akses masuk Dashboard!'],
            ['fc-end', 'SELESAI (Sukses di percobaan ke-2).'],
        ] : [
            ['fc-start', 'MULAI eksekusi flowchart login.'],
            ['fc-prep', 'Preparation: try ← 0'],
            ['fc-input', 'Try #1: "0000" -> Salah (try=1 < 3, ulang).'],
            ['fc-dec2', 'Try #1 ditolak -> loop kembali ke Input.'],
            ['fc-input', 'Try #2: "1111" -> Salah (try=2 < 3, ulang).'],
            ['fc-dec2', 'Try #2 ditolak -> loop kembali ke Input.'],
            ['fc-input', 'Try #3: "2222" -> Salah (try=3).'],
            ['fc-dec2', 'Decision #2: try (3) < 3 ? -> TIDAK!'],
            ['fc-fail', 'Process: Batas 3x habis -> Akun Terblokir!'],
            ['fc-end', 'SELESAI (Diblokir aman).'],
        ];

        seq.forEach(([nodeId, msg], idx) => {
            fcTimers.push(setTimeout(() => {
                document.querySelectorAll('.svg-node.active').forEach(el => el.classList.remove('active'));
                document.getElementById(nodeId).classList.add('active');
                document.getElementById('fcLogBox').textContent = `[Langkah ${idx + 1}/${seq.length}]\n` + msg;
            }, idx * 550));
        });
    }
</script>
@endpush
