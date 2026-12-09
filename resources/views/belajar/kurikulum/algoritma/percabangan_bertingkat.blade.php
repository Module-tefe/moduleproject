@extends('layouts.belajar')
@section('title', $currentSub['num'] . '. ' . $currentSub['title'] . ' — Berpikir Komputasional')

@push('styles')
<style>
    .br-line { padding: 2px 8px; border-radius: 5px; transition: background 0.2s ease; }
    .br-line.active { background: rgba(56, 189, 248, 0.3); color: #fff; font-weight: 700; }
    .br-line.fail { background: rgba(239, 68, 68, 0.35); color: #fecaca; font-weight: 700; }
    .br-line.ok { background: rgba(16, 185, 129, 0.35); color: #bbf7d0; font-weight: 700; }
</style>
@endpush

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum.algoritma._top')

    <!-- 1. TRACER CLEAN GUARD CLAUSES VS PYRAMID OF DOOM -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold mb-0"><i class="bi bi-signpost-split-fill text-success me-2"></i>Tracer Percabangan Nyata: Checkout E-Commerce &amp; Refactoring <em>Guard Clause</em></h6>
                <span class="text-muted small">Ubah input transaksi &rarr; jalankan tracer untuk melihat cabang mana yang tereksekusi</span>
            </div>
            <button type="button" class="btn btn-primary btn-sm fw-bold" onclick="runBranchTrace()">
                <i class="bi bi-play-fill"></i> Trace Alur Keputusan
            </button>
        </div>
        <div class="card-body p-4 small">
            <div class="row g-2 mb-4">
                <div class="col-md-4">
                    <div class="p-2 bg-light border rounded-3 form-check form-switch ps-5">
                        <input class="form-check-input" type="checkbox" id="brLogin" checked onchange="runBranchTrace()">
                        <label class="form-check-label fw-bold" for="brLogin">Sudah Login?</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-2 bg-light border rounded-3 form-check form-switch ps-5">
                        <input class="form-check-input" type="checkbox" id="brStok" checked onchange="runBranchTrace()">
                        <label class="form-check-label fw-bold" for="brStok">Stok Tersedia?</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-2 bg-light border rounded-3">
                        <label class="fw-bold mb-0">Belanja (Rp):</label>
                        <input type="number" id="brBelanja" class="form-control form-control-sm mt-1" value="150000" step="25000" onchange="runBranchTrace()">
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="fw-bold text-success mb-1">✓ Gaya Profesional: Guard Clause (Early Return — Datar &amp; Jelas)</div>
                    <div class="code-box p-3 mb-2">
                        <div id="gc-0" class="br-line">IF (!sudahLogin) THEN RETURN "401 Wajib Login" ENDIF</div>
                        <div id="gc-1" class="br-line">IF (!stokAda) THEN RETURN "Stok Habis" ENDIF</div>
                        <div id="gc-2" class="br-line">IF (belanja &ge; 200000) THEN diskon &larr; 20%</div>
                        <div id="gc-3" class="br-line">ELSE IF (belanja &ge; 100000) THEN diskon &larr; 10%</div>
                        <div id="gc-4" class="br-line">ELSE diskon &larr; 0% ENDIF</div>
                        <div id="gc-5" class="br-line text-info">RETURN "Checkout Sukses! Diskon: " + diskon</div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="fw-bold text-danger mb-1">❌ Gaya Pemula: Nested IF 4 Lapis (Pyramid of Doom)</div>
                    <div class="code-box p-3 mb-2 text-secondary">
                        <code>IF (sudahLogin) THEN<br>
                        &nbsp;&nbsp;IF (stokAda) THEN<br>
                        &nbsp;&nbsp;&nbsp;&nbsp;IF (belanja &ge; 200000) THEN ...<br>
                        &nbsp;&nbsp;&nbsp;&nbsp;ELSE ... ENDIF<br>
                        &nbsp;&nbsp;ELSE WRITE("Stok Habis") ENDIF<br>
                        ELSE WRITE("Wajib Login") ENDIF</code>
                    </div>
                    <div id="branchResultAlert" class="alert alert-light border mb-0"></div>
                </div>
            </div>
        </div>
    </div>

    @include('belajar.kurikulum.algoritma._bottom')
</div>
@endsection

@push('scripts')
<script>
    let brTimers = [];
    function runBranchTrace() {
        brTimers.forEach(clearTimeout);
        brTimers = [];
        document.querySelectorAll('.br-line').forEach(e => e.classList.remove('active', 'fail', 'ok'));

        const login = document.getElementById('brLogin').checked;
        const stok = document.getElementById('brStok').checked;
        const belanja = parseInt(document.getElementById('brBelanja').value || '0', 10);

        const trace = [];
        if (!login) {
            trace.push({ id: 'gc-0', cls: 'fail', msg: 'BERHENTI di Guard #1: User belum login -> kembalikan 401.' });
        } else {
            trace.push({ id: 'gc-0', cls: 'ok', msg: 'Guard #1 lolos (Sudah Login)...' });
            if (!stok) {
                trace.push({ id: 'gc-1', cls: 'fail', msg: 'BERHENTI di Guard #2: Stok barang kosong!' });
            } else {
                trace.push({ id: 'gc-1', cls: 'ok', msg: 'Guard #2 lolos (Stok Tersedia)...' });
                if (belanja >= 200000) {
                    trace.push({ id: 'gc-2', cls: 'active', msg: 'Masuk cabang pertama (belanja >= 200rb) -> diskon 20%.' });
                } else if (belanja >= 100000) {
                    trace.push({ id: 'gc-3', cls: 'active', msg: 'Masuk cabang ELSE IF (belanja >= 100rb) -> diskon 10%.' });
                } else {
                    trace.push({ id: 'gc-4', cls: 'active', msg: 'Masuk cabang ELSE -> diskon 0%.' });
                }
                trace.push({ id: 'gc-5', cls: 'ok', msg: 'SELESAI! Checkout berhasil dengan kode datar tanpa sarang bersusun.' });
            }
        }

        trace.forEach((t, i) => {
            brTimers.push(setTimeout(() => {
                document.getElementById(t.id).classList.add(t.cls);
                const alert = document.getElementById('branchResultAlert');
                alert.className = `alert ${t.cls === 'fail' ? 'alert-danger' : 'alert-success'} border-0 mb-0`;
                alert.textContent = t.msg;
            }, i * 380));
        });
    }

    document.addEventListener('DOMContentLoaded', runBranchTrace);
</script>
@endpush
