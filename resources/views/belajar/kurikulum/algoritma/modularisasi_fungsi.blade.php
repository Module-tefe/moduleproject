@extends('layouts.belajar')
@section('title', $currentSub['num'] . '. ' . $currentSub['title'] . ' — Berpikir Komputasional')

@push('styles')
<style>
    .cs-line { padding: 2px 8px; border-radius: 5px; transition: background 0.15s ease; }
    .cs-line.active { background: rgba(56, 189, 248, 0.3); color: #fff; font-weight: 700; }
    .stack-frame { animation: popIn 0.25s ease; }
    @keyframes popIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }
</style>
@endpush

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum.algoritma._top')

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-layers-fill text-primary me-2"></i>Call Stack &amp; Kode Modular</h6>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-primary btn-sm fw-bold" onclick="stepModular()">+ Step Trace</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="resetModular()">Reset</button>
                    </div>
                </div>
                <div class="card-body p-3 small">
                    <div class="code-box p-3 mb-3">
                        <div class="text-warning fw-bold">// Main Program</div>
                        <div id="ms-0" class="cs-line">nilai &larr; [45, 89, 62, 95, 70]</div>
                        <div id="ms-1" class="cs-line">hasilMax &larr; cariMax(nilai)</div>
                        <div id="ms-2" class="cs-line">tampilLaporan("Terbaik:", hasilMax)</div>
                        <hr class="border-secondary my-2">
                        <div class="text-info fw-bold">FUNCTION cariMax(A) : INTEGER</div>
                        <div id="ms-3" class="cs-line ps-2">max &larr; A[1]</div>
                        <div id="ms-4" class="cs-line ps-2">FOR i &larr; 2 TO 5 DO IF A[i] &gt; max THEN max &larr; A[i]</div>
                        <div id="ms-5" class="cs-line ps-2">RETURN max</div>
                    </div>

                    <div class="fw-bold text-muted mb-1" style="font-size: 0.72rem;">MEMORY CALL STACK (LIFO):</div>
                    <div id="callStackBox" class="p-2 bg-light border rounded-3" style="min-height: 85px;"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-table text-success me-2"></i>Dry-Run Trace Table (Pelacakan Manual Ujian &amp; Debugging)</h6>
                </div>
                <div class="card-body p-4 small">
                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-bordered text-center font-monospace mb-0">
                            <thead class="table-dark">
                                <tr><th>Frame Aktif</th><th>i</th><th>A[i]</th><th>A[i] &gt; max</th><th>max (Lokal)</th><th>hasilMax (Main)</th></tr>
                            </thead>
                            <tbody id="modTraceBody"></tbody>
                        </table>
                    </div>

                    <div id="modStatus" class="alert alert-info border-0 mb-3">
                        Klik <strong>+ Step Trace</strong> untuk melihat bagaimana <code>main()</code> memanggil <code>cariMax()</code> di Call Stack sambil mengisi Trace Table!
                    </div>

                    <div class="p-3 bg-light border rounded-3">
                        <strong>Perbedaan Wajib Hafal:</strong>
                        <code>FUNCTION</code> mengembalikan nilai lewat <code>RETURN</code> agar bisa disimpan ke variabel lain (<code>hasilMax &larr; cariMax(nilai)</code>), sedangkan <code>PROCEDURE</code> hanya menjalankan aksi (seperti mencetak laporan) tanpa mengembalikan nilai.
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
    const modSteps = [
        { line: 'ms-0', stack: ['main(): nilai=[45,89,62,95,70], hasilMax=?'], row: ['main()', '-', '-', '-', '-', '?'], msg: 'Program utama menyiapkan array nilai di frame main().' },
        { line: 'ms-1', stack: ['cariMax(A): [MENUNGGU LOKAL]', 'main(): [PAUSED menunggu hasilMax]'], row: ['main() -> call', '-', '-', '-', '-', 'wait'], msg: 'main() memanggil cariMax(nilai) -> frame baru ditumpuk (PUSH) di Call Stack!' },
        { line: 'ms-3', stack: ['cariMax(A): i=-, max=45', 'main(): [PAUSED]'], row: ['cariMax()', 'init', 'A[1]=45', 'max ← 45', '45', 'wait'], msg: 'Lokal variabel max diset awal A[1]=45 (hanya hidup di dalam cariMax).' },
        { line: 'ms-4', stack: ['cariMax(A): i=2, max=89', 'main(): [PAUSED]'], row: ['cariMax()', '2', '89', '89 > 45 (TRUE)', '89', 'wait'], msg: 'Iterasi i=2: 89 > 45 -> max naik ke 89.' },
        { line: 'ms-4', stack: ['cariMax(A): i=3, max=89', 'main(): [PAUSED]'], row: ['cariMax()', '3', '62', '62 > 89 (FALSE)', '89', 'wait'], msg: 'Iterasi i=3: 62 > 89 FALSE -> max tetap 89.' },
        { line: 'ms-4', stack: ['cariMax(A): i=4, max=95', 'main(): [PAUSED]'], row: ['cariMax()', '4', '95', '95 > 89 (TRUE)', '95', 'wait'], msg: 'Iterasi i=4: 95 > 89 -> max naik ke 95.' },
        { line: 'ms-4', stack: ['cariMax(A): i=5, max=95', 'main(): [PAUSED]'], row: ['cariMax()', '5', '70', '70 > 95 (FALSE)', '95', 'wait'], msg: 'Iterasi i=5: 70 > 95 FALSE -> max tetap 95.' },
        { line: 'ms-5', stack: ['main(): hasilMax=95 [cariMax POPPED!]'], row: ['RETURN 95', '-', '-', 'POP Stack', '-', '95 ✓'], msg: 'RETURN max mengembalikan 95 ke hasilMax dan menghapus (POP) frame cariMax dari RAM!' },
        { line: 'ms-2', stack: ['main(): SELESAI'], row: ['PROCEDURE', '-', '-', 'Cetak 95', '-', '95 ✓'], msg: 'PROCEDURE tampilLaporan("Terbaik:", 95) mencetak laporan akhir tanpa RETURN nilai.' },
    ];
    let modIdx = 0;

    function resetModular() {
        modIdx = 0;
        document.querySelectorAll('.cs-line.active').forEach(e => e.classList.remove('active'));
        document.getElementById('callStackBox').innerHTML = '<span class="text-muted">Stack kosong. Klik + Step Trace!</span>';
        document.getElementById('modTraceBody').innerHTML = '';
        document.getElementById('modStatus').textContent = 'Siap menjalankan Dry-Run Call Stack + Trace Table.';
    }

    function stepModular() {
        if (modIdx >= modSteps.length) {
            resetModular();
            return;
        }
        const s = modSteps[modIdx++];
        document.querySelectorAll('.cs-line.active').forEach(e => e.classList.remove('active'));
        document.getElementById(s.line).classList.add('active');

        document.getElementById('callStackBox').innerHTML = s.stack.map((fr, idx) =>
            `<div class="stack-frame p-2 mb-1 rounded font-monospace ${idx === 0 ? 'bg-primary text-white fw-bold' : 'bg-white border text-muted'}">${fr}</div>`
        ).join('');

        document.getElementById('modTraceBody').insertAdjacentHTML('beforeend',
            `<tr><td>${s.row[0]}</td><td>${s.row[1]}</td><td>${s.row[2]}</td><td>${s.row[3]}</td><td class="fw-bold text-info">${s.row[4]}</td><td class="fw-bold text-success">${s.row[5]}</td></tr>`
        );
        document.getElementById('modStatus').textContent = s.msg + (modIdx === modSteps.length ? ' (Selesai — klik lagi untuk reset)' : '');
    }

    document.addEventListener('DOMContentLoaded', resetModular);
</script>
@endpush
