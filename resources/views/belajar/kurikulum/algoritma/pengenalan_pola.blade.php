@extends('layouts.belajar')
@section('title', $currentSub['num'] . '. ' . $currentSub['title'] . ' — Berpikir Komputasional')

@push('styles')
<style>
    .pat-code-line { padding: 3px 8px; border-radius: 5px; transition: background 0.18s ease; }
    .pat-code-line.active { background: rgba(56, 189, 248, 0.3); color: #fff; font-weight: 700; }
    .px-cell {
        width: 34px; height: 34px; border-radius: 6px; border: 1px solid #cbd5e1;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.72rem; font-weight: 700; transition: all 0.25s ease;
        background: #f8fafc; color: #94a3b8;
    }
    .px-cell.cur { border: 2px solid #f59e0b; transform: scale(1.12); box-shadow: 0 0 8px rgba(245,158,11,0.5); }
    .px-cell.diag { background: #2563eb; color: #fff; border-color: #1d4ed8; }
    .px-cell.border-cell { background: #10b981; color: #fff; border-color: #059669; }
    .px-cell.even-cell { background: #7c3aed; color: #fff; border-color: #6d28d9; }
</style>
@endpush

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum.algoritma._top')

    <!-- 1. KENAPA PATTERN RECOGNITION PENTING -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-2">Dari 25 Baris Duplikat Menjadi 1 Pola Aturan Terukur</h5>
            <p class="small text-secondary mb-2">
                <strong>Pattern Recognition</strong> melatih otak menemukan <em>hubungan matematis</em> atau <em>perilaku berulang</em> antar kasus. Ketika Anda melihat pola antara posisi <code>(baris, kolom)</code> pada layar HTML/Game, urutan antrean bank, atau tarif bertingkat — Anda tidak lagi menulis kode manual satu per satu!
            </p>
            <div class="row g-2 small">
                <div class="col-md-6">
                    <div class="p-2 bg-danger-subtle border border-danger-subtle rounded-3">
                        <strong class="text-danger">❌ Tanpa Pola:</strong> Menggambar papan catur 5×5 dengan menulis 25 tag HTML manual &amp; warna manual satu per satu.
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-2 bg-success-subtle border border-success-subtle rounded-3">
                        <strong class="text-success">✓ Dengan Pola:</strong> Temukan rumus <code>(baris + kolom) MOD 2 == 0</code> &rarr; 1 nested loop menggambar ukuran 5×5 maupun 100×100!
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. INTERAKTIF: LIVE CODE RUNNER MENGGERAKKAN ANIMASI BERULANG DI MATRIX 5x5 -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold mb-0"><i class="bi bi-play-circle-fill text-primary me-2"></i>Live Code-Driven Animator: Jalankan Kode Pola di Grid 5&times;5</h6>
                <span class="text-muted small">Setiap baris kode yang aktif langsung menggerakkan kursor <code>(r, c)</code> &amp; mewarnai sel yang memenuhi rumus pola</span>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <select id="patRuleSelect" class="form-select form-select-sm" style="width: auto;" onchange="resetPatternSim()">
                    <option value="checker">Pola Papan Catur: (r + c) MOD 2 == 0</option>
                    <option value="diag">Pola Diagonal Utama: r == c</option>
                    <option value="frame">Pola Bingkai Tepi: r==0 OR r==4 OR c==0 OR c==4</option>
                </select>
                <button type="button" id="patRunBtn" class="btn btn-primary btn-sm fw-bold" onclick="togglePatternAnim()">
                    <i class="bi bi-play-fill"></i> Jalankan Kode
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="resetPatternSim()">Reset</button>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="row g-4 align-items-center">
                <!-- KODE YANG SEDANG BERJALAN -->
                <div class="col-lg-6">
                    <div class="code-box p-3 small mb-3">
                        <div class="text-warning fw-bold mb-1">// Kode Pola Berulang (PHP / Pseudocode)</div>
                        <div id="plCode-0" class="pat-code-line">FOR r &larr; 0 TO 4 DO</div>
                        <div id="plCode-1" class="pat-code-line ps-3">FOR c &larr; 0 TO 4 DO</div>
                        <div id="plCode-2" class="pat-code-line ps-4"><span id="patRuleText">IF ((r + c) MOD 2 == 0) THEN</span></div>
                        <div id="plCode-3" class="pat-code-line ps-5 text-info">paintCell(r, c, ACTIVE_COLOR)</div>
                        <div class="pat-code-line ps-4">ENDIF</div>
                        <div class="pat-code-line ps-3">ENDFOR</div>
                        <div class="pat-code-line">ENDFOR</div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered small font-monospace mb-0">
                            <thead class="table-light">
                                <tr><th>Baris (r)</th><th>Kolom (c)</th><th>Evaluasi Pola</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td id="patVarR" class="fw-bold">-</td>
                                    <td id="patVarC" class="fw-bold">-</td>
                                    <td id="patVarEval">-</td>
                                    <td id="patVarAct" class="fw-bold">-</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- VISUAL MATRIX ANIMASI -->
                <div class="col-lg-6 text-center">
                    <div class="d-inline-block p-3 bg-light border rounded-4 shadow-xs">
                        <div class="small fw-bold text-muted mb-2 font-monospace">Output Visual Grid 5&times;5 (r, c)</div>
                        <div id="patMatrix" class="d-flex flex-column gap-1"></div>
                    </div>
                    <div id="patSummaryText" class="small text-muted mt-2">
                        Tekan <strong>Jalankan Kode</strong> — amati kursor kuning bergerak otomatis mengikuti setiap iterasi!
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
    let patTimer = null;
    let patStepIdx = 0;

    function buildEmptyMatrix() {
        const m = document.getElementById('patMatrix');
        let html = '';
        for (let r = 0; r < 5; r++) {
            html += '<div class="d-flex gap-1 justify-content-center">';
            for (let c = 0; c < 5; c++) {
                html += `<div id="cell-${r}-${c}" class="px-cell">${r},${c}</div>`;
            }
            html += '</div>';
        }
        m.innerHTML = html;
    }

    function getRuleSpec(key) {
        if (key === 'diag') {
            return { text: 'IF (r == c) THEN', cls: 'diag', test: (r, c) => r === c, desc: (r, c) => `${r} == ${c}` };
        }
        if (key === 'frame') {
            return { text: 'IF (r==0 OR r==4 OR c==0 OR c==4) THEN', cls: 'border-cell', test: (r, c) => r === 0 || r === 4 || c === 0 || c === 4, desc: (r, c) => `tepi(${r},${c})` };
        }
        return { text: 'IF ((r + c) MOD 2 == 0) THEN', cls: 'even-cell', test: (r, c) => (r + c) % 2 === 0, desc: (r, c) => `(${r}+${c})%2 == 0` };
    }

    function resetPatternSim() {
        if (patTimer) { clearInterval(patTimer); patTimer = null; }
        patStepIdx = 0;
        buildEmptyMatrix();
        const rule = getRuleSpec(document.getElementById('patRuleSelect').value);
        document.getElementById('patRuleText').textContent = rule.text;
        document.getElementById('patRunBtn').innerHTML = '<i class="bi bi-play-fill"></i> Jalankan Kode';
        document.querySelectorAll('.pat-code-line.active').forEach(e => e.classList.remove('active'));
        document.getElementById('patVarR').textContent = '-';
        document.getElementById('patVarC').textContent = '-';
        document.getElementById('patVarEval').textContent = '-';
        document.getElementById('patVarAct').textContent = '-';
        document.getElementById('patSummaryText').textContent = 'Siap menjalankan pola kode di atas pada 25 sel secara otomatis!';
    }

    function togglePatternAnim() {
        if (patTimer) {
            clearInterval(patTimer);
            patTimer = null;
            document.getElementById('patRunBtn').innerHTML = '<i class="bi bi-play-fill"></i> Lanjutkan';
            return;
        }
        if (patStepIdx >= 25) resetPatternSim();
        document.getElementById('patRunBtn').innerHTML = '<i class="bi bi-pause-fill"></i> Jeda';

        const rule = getRuleSpec(document.getElementById('patRuleSelect').value);

        patTimer = setInterval(() => {
            if (patStepIdx >= 25) {
                clearInterval(patTimer);
                patTimer = null;
                document.querySelectorAll('.px-cell.cur').forEach(el => el.classList.remove('cur'));
                document.querySelectorAll('.pat-code-line.active').forEach(el => el.classList.remove('active'));
                document.getElementById('patRunBtn').innerHTML = '<i class="bi bi-arrow-clockwise"></i> Ulangi';
                document.getElementById('patSummaryText').innerHTML = '<strong class="text-success">Selesai! Hanya 7 baris kode pola berhasil menggambar seluruh matrix 5×5 secara konsisten.</strong>';
                return;
            }

            const r = Math.floor(patStepIdx / 5);
            const c = patStepIdx % 5;
            const match = rule.test(r, c);

            document.querySelectorAll('.px-cell.cur').forEach(el => el.classList.remove('cur'));
            const cell = document.getElementById(`cell-${r}-${c}`);
            cell.classList.add('cur');

            document.querySelectorAll('.pat-code-line.active').forEach(el => el.classList.remove('active'));
            document.getElementById('plCode-2').classList.add('active');
            if (match) {
                document.getElementById('plCode-3').classList.add('active');
                cell.classList.add(rule.cls);
            }

            document.getElementById('patVarR').textContent = r;
            document.getElementById('patVarC').textContent = c;
            document.getElementById('patVarEval').innerHTML = `${rule.desc(r, c)} &rarr; <span class="${match ? 'text-success' : 'text-danger'} fw-bold">${match ? 'TRUE' : 'FALSE'}</span>`;
            document.getElementById('patVarAct').textContent = match ? 'Warnai Sel ✓' : 'Lewati';
            patStepIdx++;
        }, 210);
    }

    document.addEventListener('DOMContentLoaded', resetPatternSim);
</script>
@endpush
