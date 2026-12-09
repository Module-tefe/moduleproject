@extends('layouts.belajar')
@section('title', $currentSub['num'] . '. ' . $currentSub['title'] . ' — Berpikir Komputasional')

@push('styles')
<style>
    .ram-line { padding: 2px 8px; border-radius: 5px; }
    .ram-line.active { background: rgba(56, 189, 248, 0.3); color: #fff; font-weight: 700; }
    .ram-cell { transition: all 0.25s ease; }
    .ram-cell.highlight { border-color: #2563eb !important; background: #eff6ff !important; transform: scale(1.04); }
</style>
@endpush

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum.algoritma._top')

    <div class="row g-4 mb-4">
        <!-- 1. JEBAKAN TIPE DATA DI DUNIA NYATA -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-bug-fill text-danger me-2"></i>Jebakan Tipe Data: String vs Integer &amp; Operasi DIV/MOD Nyata</h6>
                </div>
                <div class="card-body p-4 small">
                    <div class="p-3 bg-light border rounded-3 mb-3">
                        <div class="fw-bold mb-2">Bug Klasik Input Form (<code>"10"</code> teks vs <code>10</code> angka):</div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><input type="text" id="tA" class="form-control form-control-sm font-monospace" value="15000"></div>
                            <div class="col-6"><input type="text" id="tB" class="form-control form-control-sm font-monospace" value="5000"></div>
                        </div>
                        <div class="btn-group btn-group-sm w-100 mb-2">
                            <button type="button" class="btn btn-outline-danger" onclick="testTypeBug(false)">Diperlakukan STRING (Bug!)</button>
                            <button type="button" class="btn btn-outline-success active" onclick="testTypeBug(true)">Cast ke INTEGER (Benar)</button>
                        </div>
                        <div id="typeBugOut" class="code-box p-2 font-monospace"></div>
                    </div>

                    <div class="p-3 bg-light border rounded-3">
                        <div class="fw-bold mb-2">Penerapan Nyata <code>DIV</code> &amp; <code>MOD</code>: Konversi Detik ke Jam:Menit:Detik</div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <input type="number" id="secInput" class="form-control form-control-sm" value="3725" min="0" style="width: 110px;" oninput="calcSeconds()">
                            <span class="text-muted">detik &rarr;</span>
                            <span id="secRes" class="fw-bold text-primary"></span>
                        </div>
                        <div class="text-muted" style="font-size: 0.74rem;">
                            <code>jam ← FLOOR(detik DIV 3600)</code> | <code>sisa ← detik MOD 3600</code> | <code>menit ← FLOOR(sisa DIV 60)</code>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. ANIMASI SWAP RAM ADDRESS + SINKRONISASI KODE -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="fw-bold mb-0"><i class="bi bi-memory text-primary me-2"></i>Tracer RAM: Swap Nilai 2 Variabel</h6>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-outline-danger btn-sm" onclick="runRamSwap(false)">Tanpa TEMP (Bug)</button>
                        <button type="button" class="btn btn-success btn-sm fw-bold" onclick="runRamSwap(true)">Pakai TEMP ✓</button>
                    </div>
                </div>
                <div class="card-body p-4 small">
                    <div id="ramCodePanel" class="code-box p-3 mb-3"></div>
                    <div class="row g-2 text-center mb-3">
                        <div class="col-4">
                            <div id="ramCellA" class="ram-cell p-2 rounded-3 border bg-white">
                                <div class="text-muted" style="font-size:0.7rem;">0x101 : $a</div>
                                <div id="ramValA" class="fs-4 fw-bold text-primary">10</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div id="ramCellB" class="ram-cell p-2 rounded-3 border bg-white">
                                <div class="text-muted" style="font-size:0.7rem;">0x102 : $b</div>
                                <div id="ramValB" class="fs-4 fw-bold text-dark">99</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div id="ramCellT" class="ram-cell p-2 rounded-3 border bg-white">
                                <div class="text-muted" style="font-size:0.7rem;">0x103 : $temp</div>
                                <div id="ramValT" class="fs-4 fw-bold text-secondary">NULL</div>
                            </div>
                        </div>
                    </div>
                    <div id="ramExplain" class="alert alert-info border-0 mb-0">
                        Klik tombol di kanan atas untuk menelusuri perubahan alamat RAM per baris kode!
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
    function testTypeBug(castInt) {
        const a = document.getElementById('tA').value;
        const b = document.getElementById('tB').value;
        if (!castInt) {
            document.getElementById('typeBugOut').innerHTML =
                `<span class="text-danger">"${a}" + "${b}" = "${a}${b}"</span> (Teks digabung bukan dijumlah!)`;
        } else {
            const sum = (parseInt(a || '0', 10) + parseInt(b || '0', 10)).toLocaleString('id-ID');
            document.getElementById('typeBugOut').innerHTML =
                `<span class="text-success">INT("${a}") + INT("${b}") = ${sum}</span> (Perhitungan valid ✓)`;
        }
    }

    function calcSeconds() {
        const d = Math.max(0, parseInt(document.getElementById('secInput').value || '0', 10));
        const j = Math.floor(d / 3600);
        const sisa = d % 3600;
        const m = Math.floor(sisa / 60);
        const s = sisa % 60;
        document.getElementById('secRes').textContent = `${j} Jam : ${m} Menit : ${s} Detik`;
    }

    let ramTimers = [];
    function runRamSwap(safe) {
        ramTimers.forEach(clearTimeout);
        ramTimers = [];
        document.getElementById('ramValA').textContent = '10';
        document.getElementById('ramValB').textContent = '99';
        document.getElementById('ramValT').textContent = 'NULL';

        const lines = safe
            ? ['$temp ← $a;  // Cadangkan isi 0x101', '$a ← $b;     // Timpa 0x101 dengan 0x102', '$b ← $temp;  // Salin cadangan ke 0x102']
            : ['$a ← $b;     // Langsung timpa 0x101!', '$b ← $a;     // Baca lagi dari 0x101...'];
        document.getElementById('ramCodePanel').innerHTML = lines.map((l, i) => `<div id="rl-${i}" class="ram-line">${l}</div>`).join('');

        const steps = safe ? [
            { line: 0, cell: 'ramCellT', a: 10, b: 99, t: 10, msg: 'Baris 1: $temp menyalin 10 ke alamat 0x103. Nilai lama $a aman!' },
            { line: 1, cell: 'ramCellA', a: 99, b: 99, t: 10, msg: 'Baris 2: $a ditimpa menjadi 99 dari 0x102.' },
            { line: 2, cell: 'ramCellB', a: 99, b: 10, t: 10, msg: 'Baris 3: $b mengambil 10 dari $temp → Swap BERHASIL ($a=99, $b=10)!' },
        ] : [
            { line: 0, cell: 'ramCellA', a: 99, b: 99, t: 'NULL', msg: 'Baris 1: 0x101 ditimpa 99. Angka 10 lenyap permanen dari memori!' },
            { line: 1, cell: 'ramCellB', a: 99, b: 99, t: 'NULL', msg: 'Baris 2: GAGAL! Kedua variabel bernilai 99.' },
        ];

        steps.forEach((s, idx) => {
            ramTimers.push(setTimeout(() => {
                document.querySelectorAll('.ram-line.active').forEach(el => el.classList.remove('active'));
                document.querySelectorAll('.ram-cell.highlight').forEach(el => el.classList.remove('highlight'));
                document.getElementById(`rl-${s.line}`).classList.add('active');
                document.getElementById(s.cell).classList.add('highlight');
                document.getElementById('ramValA').textContent = s.a;
                document.getElementById('ramValB').textContent = s.b;
                document.getElementById('ramValT').textContent = s.t;
                document.getElementById('ramExplain').textContent = s.msg;
            }, idx * 650));
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        testTypeBug(true);
        calcSeconds();
        runRamSwap(true);
    });
</script>
@endpush
