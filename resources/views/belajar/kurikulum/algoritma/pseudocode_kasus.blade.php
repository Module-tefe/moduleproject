@extends('layouts.belajar')
@section('title', $currentSub['num'] . '. ' . $currentSub['title'] . ' — Berpikir Komputasional')

@push('styles')
<style>
    .pc-line { transition: background 0.15s ease; border-radius: 4px; padding: 2px 6px; }
    .pc-line.active { background: rgba(167, 139, 250, 0.35); color: #fff; font-weight: 700; }
</style>
@endpush

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum.algoritma._top')

    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="fw-bold mb-0"><i class="bi bi-receipt-cutoff text-primary me-2"></i>Pseudocode Lengkap: Array Item + Validasi Qty + Diskon</h6>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-primary btn-sm fw-bold" onclick="playKasir()"><i class="bi bi-play-fill"></i> Auto</button>
                        <button type="button" class="btn btn-outline-primary btn-sm fw-bold" onclick="stepKasir()">+ Step</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="resetKasir()">Reset</button>
                    </div>
                </div>
                <div class="card-body p-3">
                    <div class="code-box p-3 small">
                        <div class="text-warning fw-bold">PROGRAM Kasir_Kantin_Array</div>
                        <div class="text-info mt-1">DEKLARASI</div>
                        <div class="ps-3 text-secondary">CONST MIN_DISKON = 50000</div>
                        <div class="ps-3 text-secondary">harga : ARRAY[1..3] OF INTEGER; qty : ARRAY[1..3] OF INTEGER</div>
                        <div class="ps-3 text-secondary">i, subtotal, total, bayar : INTEGER</div>
                        <div class="text-info mt-1">ALGORITMA</div>
                        <div id="ks-0" class="pc-line ps-3">total &larr; 0</div>
                        <div id="ks-1" class="pc-line ps-3">FOR i &larr; 1 TO 3 DO</div>
                        <div id="ks-2" class="pc-line ps-4">IF (qty[i] &gt; 0) THEN</div>
                        <div id="ks-3" class="pc-line ps-5">subtotal &larr; harga[i] * qty[i]</div>
                        <div id="ks-4" class="pc-line ps-5">total &larr; total + subtotal</div>
                        <div class="pc-line ps-4">ENDIF</div>
                        <div class="pc-line ps-3">ENDFOR</div>
                        <div id="ks-5" class="pc-line ps-3">IF (total &gt;= MIN_DISKON) THEN</div>
                        <div id="ks-6" class="pc-line ps-4">bayar &larr; total - (total * 10 DIV 100)</div>
                        <div class="pc-line ps-3">ELSE</div>
                        <div id="ks-7" class="pc-line ps-4">bayar &larr; total</div>
                        <div class="pc-line ps-3">ENDIF</div>
                        <div id="ks-8" class="pc-line ps-3">WRITE("Total Akhir:", bayar)</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-cart-check-fill text-success me-2"></i>Data Keranjang (Array) &amp; Memory Watch</h6>
                </div>
                <div class="card-body p-4 small">
                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="table-light"><tr><th>Idx</th><th>Harga</th><th>Qty</th></tr></thead>
                            <tbody>
                                <tr><td class="font-monospace">[1]</td><td><input type="number" id="kp1" class="form-control form-control-sm" value="15000" onchange="resetKasir()"></td><td><input type="number" id="kq1" class="form-control form-control-sm" value="2" min="0" onchange="resetKasir()"></td></tr>
                                <tr><td class="font-monospace">[2]</td><td><input type="number" id="kp2" class="form-control form-control-sm" value="12000" onchange="resetKasir()"></td><td><input type="number" id="kq2" class="form-control form-control-sm" value="0" min="0" onchange="resetKasir()"></td></tr>
                                <tr><td class="font-monospace">[3]</td><td><input type="number" id="kp3" class="form-control form-control-sm" value="25000" onchange="resetKasir()"></td><td><input type="number" id="kq3" class="form-control form-control-sm" value="1" min="0" onchange="resetKasir()"></td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-bordered mb-0 font-monospace">
                            <thead class="table-dark"><tr><th>i</th><th>subtotal</th><th>total</th><th>bayar</th></tr></thead>
                            <tbody><tr><td id="kwI">-</td><td id="kwSub">0</td><td id="kwTot" class="text-primary fw-bold">0</td><td id="kwBay" class="text-success fw-bold">0</td></tr></tbody>
                        </table>
                    </div>

                    <div id="kasirMsg" class="bg-dark text-warning p-3 rounded-3 font-monospace small" style="min-height: 75px;">
                        Gunakan tombol Auto atau + Step. Perhatikan bagaimana item ber-qty 0 otomatis dilewati validasi IF!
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
    let kasirSteps = [], kasirPos = 0, kasirAuto = null;

    function buildKasirSteps() {
        const prices = [parseInt(document.getElementById('kp1').value||0,10), parseInt(document.getElementById('kp2').value||0,10), parseInt(document.getElementById('kp3').value||0,10)];
        const qtys = [parseInt(document.getElementById('kq1').value||0,10), parseInt(document.getElementById('kq2').value||0,10), parseInt(document.getElementById('kq3').value||0,10)];
        const s = [{ l: 'ks-0', i: '-', sub: 0, tot: 0, bay: 0, msg: 'Inisialisasi: total ← 0' }];
        let tot = 0, sub = 0;

        for (let k = 0; k < 3; k++) {
            s.push({ l: 'ks-1', i: k+1, sub, tot, bay: 0, msg: `FOR iterasi i=${k+1}` });
            s.push({ l: 'ks-2', i: k+1, sub, tot, bay: 0, msg: `Cek qty[${k+1}]=${qtys[k]} > 0 -> ${qtys[k] > 0 ? 'TRUE' : 'FALSE (Dilewati!)'}` });
            if (qtys[k] > 0) {
                sub = prices[k] * qtys[k];
                s.push({ l: 'ks-3', i: k+1, sub, tot, bay: 0, msg: `subtotal ← ${prices[k]} * ${qtys[k]} = ${sub}` });
                tot += sub;
                s.push({ l: 'ks-4', i: k+1, sub, tot, bay: 0, msg: `total ← total + ${sub} = ${tot}` });
            }
        }
        const disc = tot >= 50000;
        const bay = disc ? tot - Math.floor(tot * 10 / 100) : tot;
        s.push({ l: 'ks-5', i: 3, sub, tot, bay: 0, msg: `Cek diskon: ${tot} >= 50000 -> ${disc ? 'TRUE (Diskon 10%)' : 'FALSE'}` });
        s.push({ l: disc ? 'ks-6' : 'ks-7', i: 3, sub, tot, bay, msg: `bayar ← Rp ${bay.toLocaleString('id-ID')}` });
        s.push({ l: 'ks-8', i: 3, sub, tot, bay, msg: `SELESAI! Struk dicetak: Total Akhir Rp ${bay.toLocaleString('id-ID')}` });
        return s;
    }

    function resetKasir() {
        if (kasirAuto) { clearInterval(kasirAuto); kasirAuto = null; }
        kasirSteps = buildKasirSteps();
        kasirPos = 0;
        document.querySelectorAll('.pc-line.active').forEach(el => el.classList.remove('active'));
        document.getElementById('kwI').textContent = '-';
        document.getElementById('kwSub').textContent = '0';
        document.getElementById('kwTot').textContent = '0';
        document.getElementById('kwBay').textContent = '0';
        document.getElementById('kasirMsg').textContent = 'Siap menelusuri eksekusi Array + Validasi + Akumulasi.';
    }

    function stepKasir() {
        if (kasirPos >= kasirSteps.length) return;
        const s = kasirSteps[kasirPos++];
        document.querySelectorAll('.pc-line.active').forEach(el => el.classList.remove('active'));
        document.getElementById(s.l).classList.add('active');
        document.getElementById('kwI').textContent = s.i;
        document.getElementById('kwSub').textContent = Number(s.sub).toLocaleString('id-ID');
        document.getElementById('kwTot').textContent = Number(s.tot).toLocaleString('id-ID');
        document.getElementById('kwBay').textContent = Number(s.bay).toLocaleString('id-ID');
        document.getElementById('kasirMsg').textContent = s.msg;
    }

    function playKasir() {
        resetKasir();
        kasirAuto = setInterval(() => {
            if (kasirPos >= kasirSteps.length) { clearInterval(kasirAuto); kasirAuto = null; return; }
            stepKasir();
        }, 420);
    }

    document.addEventListener('DOMContentLoaded', resetKasir);
</script>
@endpush
