@extends('layouts.belajar')
@section('title', $currentSub['num'] . '. ' . $currentSub['title'] . ' — Berpikir Komputasional')

@push('styles')
<style>
    .sc-gate { border: 2px solid #cbd5e1; border-radius: 10px; padding: 10px; transition: all 0.25s ease; background: #fff; }
    .sc-gate.eval { border-color: #f59e0b; background: #fef3c7; transform: scale(1.03); }
    .sc-gate.pass { border-color: #16a34a; background: #dcfce7; }
    .sc-gate.fail { border-color: #dc2626; background: #fee2e2; }
    .sc-gate.skipped { opacity: 0.4; border-style: dashed; background: #f1f5f9; }
</style>
@endpush

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum.algoritma._top')

    <!-- 1. SIMULATOR SHORT-CIRCUIT EVALUATION DI KODE NYATA -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold mb-0"><i class="bi bi-lightning-charge-fill text-warning me-2"></i>Simulator Evaluasi Kondisi Kode Nyata &amp; <em>Short-Circuiting</em></h6>
                <span class="text-muted small">Ubah status input dan klik <strong>Evaluasi Ekspresi</strong> — lihat mengapa operator <code>&amp;&amp;</code> berhenti dini jika sisi kiri sudah FALSE!</span>
            </div>
            <button type="button" class="btn btn-primary btn-sm fw-bold" onclick="runShortCircuit()">
                <i class="bi bi-play-fill"></i> Evaluasi Ekspresi
            </button>
        </div>
        <div class="card-body p-4">
            <div class="row g-3 mb-4 small">
                <div class="col-md-3">
                    <div class="p-2 bg-light border rounded-3 form-check form-switch ps-5">
                        <input class="form-check-input" type="checkbox" id="scUser" checked onchange="runShortCircuit()">
                        <label class="form-check-label fw-bold" for="scUser">$user != NULL</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 bg-light border rounded-3 form-check form-switch ps-5">
                        <input class="form-check-input" type="checkbox" id="scActive" checked onchange="runShortCircuit()">
                        <label class="form-check-label fw-bold" for="scActive">$user-&gt;is_active</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 bg-light border rounded-3 form-check form-switch ps-5">
                        <input class="form-check-input" type="checkbox" id="scMember" onchange="runShortCircuit()">
                        <label class="form-check-label fw-bold" for="scMember">$isMember == true</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-2 bg-light border rounded-3">
                        <label class="fw-bold mb-0">$totalBelanja:</label>
                        <input type="number" id="scTotal" class="form-control form-control-sm mt-1" value="120000" step="10000" onchange="runShortCircuit()">
                    </div>
                </div>
            </div>

            <div class="code-box p-3 small mb-3">
                <code>IF (<span id="codeCond1">$user != NULL</span> &amp;&amp; <span id="codeCond2">$user-&gt;is_active</span> &amp;&amp; (<span id="codeCond3">$isMember OR $total &ge; 100000</span>)) THEN beriDiskon()</code>
            </div>

            <div class="row g-2 text-center small mb-3">
                <div class="col-md-4"><div id="gate1" class="sc-gate"><div class="fw-bold">1. Cek $user != NULL</div><div id="gate1Txt" class="text-muted">-</div></div></div>
                <div class="col-md-4"><div id="gate2" class="sc-gate"><div class="fw-bold">2. Cek $user-&gt;is_active</div><div id="gate2Txt" class="text-muted">-</div></div></div>
                <div class="col-md-4"><div id="gate3" class="sc-gate"><div class="fw-bold">3. ($isMember OR $total &ge; 100rb)</div><div id="gate3Txt" class="text-muted">-</div></div></div>
            </div>

            <div id="scSummary" class="alert alert-light border small mb-0"></div>
        </div>
    </div>

    <!-- 2. HUKUM DE MORGAN DALAM REFACTORING KODE -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-braces text-danger me-2"></i>Penerapan Nyata Hukum De Morgan Saat Menghindari Bug Logika</h6>
        </div>
        <div class="card-body p-4 small">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="p-3 rounded-3 bg-danger-subtle border border-danger-subtle h-100">
                        <div class="fw-bold text-danger mb-1">❌ Kesalahan Klasik Pemula</div>
                        <div class="code-box p-2 font-monospace mb-2">IF NOT (status == 'LUNAS' AND stok > 0)</div>
                        Sering disalahartikan menjadi <code>status != 'LUNAS' AND stok &lt;= 0</code> (salah karena pakai <code>AND</code>!).
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3 bg-success-subtle border border-success-subtle h-100">
                        <div class="fw-bold text-success mb-1">✓ Penerapan Hukum De Morgan yang Benar</div>
                        <div class="code-box p-2 font-monospace mb-2">IF (status != 'LUNAS' OR stok &lt;= 0) THEN THROW</div>
                        <code>NOT (P AND Q)</code> berubah menjadi <code>(NOT P) OR (NOT Q)</code> — operator <code>AND</code> berbalik menjadi <code>OR</code>!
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
    let scTimers = [];
    function runShortCircuit() {
        scTimers.forEach(clearTimeout);
        scTimers = [];

        const hasUser = document.getElementById('scUser').checked;
        const isActive = document.getElementById('scActive').checked;
        const isMember = document.getElementById('scMember').checked;
        const total = parseInt(document.getElementById('scTotal').value || '0', 10);

        ['gate1', 'gate2', 'gate3'].forEach(id => {
            const el = document.getElementById(id);
            el.className = 'sc-gate';
        });
        document.getElementById('gate1Txt').textContent = 'Menunggu...';
        document.getElementById('gate2Txt').textContent = 'Menunggu...';
        document.getElementById('gate3Txt').textContent = 'Menunggu...';

        scTimers.push(setTimeout(() => {
            const g1 = document.getElementById('gate1');
            g1.classList.add(hasUser ? 'pass' : 'fail');
            document.getElementById('gate1Txt').textContent = hasUser ? 'TRUE ✓ Lanjut ke kanan' : 'FALSE ✕ STOP (Short-Circuit!)';

            if (!hasUser) {
                document.getElementById('gate2').classList.add('skipped');
                document.getElementById('gate3').classList.add('skipped');
                document.getElementById('gate2Txt').textContent = 'TIDAK DIEKSEKUSI (Aman dari Null Pointer!)';
                document.getElementById('gate3Txt').textContent = 'TIDAK DIEKSEKUSI';
                document.getElementById('scSummary').className = 'alert alert-warning border-0 small mb-0';
                document.getElementById('scSummary').innerHTML = '<strong>Short-Circuit Bekerja!</strong> Karena <code>$user != NULL</code> sudah FALSE, PHP/JS tidak pernah membaca <code>$user->is_active</code> sehingga aplikasi terhindar dari crash Error 500!';
            }
        }, 120));

        if (!hasUser) return;

        scTimers.push(setTimeout(() => {
            const g2 = document.getElementById('gate2');
            g2.classList.add(isActive ? 'pass' : 'fail');
            document.getElementById('gate2Txt').textContent = isActive ? 'TRUE ✓ Lanjut' : 'FALSE ✕ STOP';

            if (!isActive) {
                document.getElementById('gate3').classList.add('skipped');
                document.getElementById('gate3Txt').textContent = 'TIDAK DIEKSEKUSI';
                document.getElementById('scSummary').className = 'alert alert-danger border-0 small mb-0';
                document.getElementById('scSummary').textContent = 'Ditolak di Gerbang #2: Akun belum aktif. Gerbang #3 tidak perlu dihitung.';
            }
        }, 480));

        if (!isActive) return;

        scTimers.push(setTimeout(() => {
            const ok3 = isMember || total >= 100000;
            const g3 = document.getElementById('gate3');
            g3.classList.add(ok3 ? 'pass' : 'fail');
            document.getElementById('gate3Txt').textContent = isMember
                ? 'TRUE ✓ ($isMember TRUE — OR langsung lolos!)'
                : (ok3 ? `TRUE ✓ ($total ${total.toLocaleString('id-ID')} >= 100rb)` : 'FALSE ✕ (Bukan member & < 100rb)');

            document.getElementById('scSummary').className = `alert ${ok3 ? 'alert-success' : 'alert-danger'} border-0 small mb-0`;
            document.getElementById('scSummary').textContent = ok3
                ? '✓ LOLOS SEMUA GERBANG! Fungsi beriDiskon() dijalankan.'
                : '✕ GAGAL di Gerbang #3! Syarat diskon tidak terpenuhi.';
        }, 850));
    }

    document.addEventListener('DOMContentLoaded', runShortCircuit);
</script>
@endpush
