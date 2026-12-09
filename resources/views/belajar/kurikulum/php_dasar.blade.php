@extends('layouts.belajar')

@section('title', $module['title'] . ' — Portal Belajar RPL')

@push('styles')
<style>
    .php-line { transition: background 0.2s ease; border-radius: 5px; padding: 2px 8px; }
    .php-line.active { background: rgba(56, 189, 248, 0.28); color: #fff; font-weight: 600; }
</style>
@endpush

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum._header')

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-filetype-php text-primary me-2"></i>Tracer Kode PHP Modul 1–5 (Variabel, Array, Loop &amp; Function)</h6>
                    <button type="button" class="btn btn-primary btn-sm fw-bold" onclick="runPhpTrace()">
                        <i class="bi bi-play-fill"></i> Jalankan Baris demi Baris
                    </button>
                </div>
                <div class="card-body p-3">
                    <div class="code-box p-3 small">
                        <div id="pl-1" class="php-line">&lt;?php</div>
                        <div id="pl-2" class="php-line">$harga = [12000, 18000, 5000]; <span class="token-comment">// Array Modul 4</span></div>
                        <div id="pl-3" class="php-line">$total = 0;</div>
                        <div id="pl-4" class="php-line">foreach ($harga as $item) { <span class="token-comment">// Perulangan Modul 3</span></div>
                        <div id="pl-5" class="php-line ps-4">$total += $item;</div>
                        <div class="php-line">}</div>
                        <div id="pl-6" class="php-line">$diskon = hitungDiskon($total); <span class="token-comment">// Function Modul 5</span></div>
                        <div id="pl-7" class="php-line">echo "Bayar: Rp " . ($total - $diskon);</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-eye-fill text-success me-2"></i>Watch Panel Variabel &amp; Output Server</h6>
                </div>
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-bordered small mb-0">
                            <thead class="table-light">
                                <tr><th>Nama Variabel</th><th>Isi Saat Ini (Memory PHP)</th></tr>
                            </thead>
                            <tbody>
                                <tr><td class="font-monospace">$harga</td><td id="watchHarga" class="font-monospace text-muted">-</td></tr>
                                <tr><td class="font-monospace">$item</td><td id="watchItem" class="font-monospace text-primary">-</td></tr>
                                <tr><td class="font-monospace">$total</td><td id="watchTotal" class="font-monospace fw-bold text-success">0</td></tr>
                                <tr><td class="font-monospace">$diskon</td><td id="watchDiskon" class="font-monospace text-danger">0</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div id="phpTraceOut" class="bg-dark text-warning p-3 rounded-3 font-monospace small">
                        Klik "Jalankan Baris demi Baris" untuk melihat perubahan memori PHP!
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('belajar.kurikulum._footer')
</div>
@endsection

@push('scripts')
<script>
    let phpTimers = [];
    function runPhpTrace() {
        phpTimers.forEach(clearTimeout);
        phpTimers = [];

        const seq = [
            { line: 'pl-2', harga: '[12000, 18000, 5000]', item: '-', total: '0', diskon: '0', out: 'Inisialisasi array $harga (3 elemen).' },
            { line: 'pl-3', harga: '[12000, 18000, 5000]', item: '-', total: '0', diskon: '0', out: 'Variabel $total diset ke 0.' },
            { line: 'pl-4', harga: '[12000, 18000, 5000]', item: '12000', total: '0', diskon: '0', out: 'Iterasi #1 foreach: $item = 12000.' },
            { line: 'pl-5', harga: '[12000, 18000, 5000]', item: '12000', total: '12000', diskon: '0', out: '$total menjadi 12000.' },
            { line: 'pl-4', harga: '[12000, 18000, 5000]', item: '18000', total: '12000', diskon: '0', out: 'Iterasi #2 foreach: $item = 18000.' },
            { line: 'pl-5', harga: '[12000, 18000, 5000]', item: '18000', total: '30000', diskon: '0', out: '$total menjadi 30000.' },
            { line: 'pl-4', harga: '[12000, 18000, 5000]', item: '5000', total: '30000', diskon: '0', out: 'Iterasi #3 foreach: $item = 5000.' },
            { line: 'pl-5', harga: '[12000, 18000, 5000]', item: '5000', total: '35000', diskon: '0', out: '$total akhir = 35000.' },
            { line: 'pl-6', harga: '[12000, 18000, 5000]', item: '5000', total: '35000', diskon: '5000', out: 'hitungDiskon(35000) mengembalikan 5000.' },
            { line: 'pl-7', harga: '[12000, 18000, 5000]', item: '5000', total: '35000', diskon: '5000', out: 'OUTPUT HTML: "Bayar: Rp 30000"' },
        ];

        seq.forEach((s, i) => {
            phpTimers.push(setTimeout(() => {
                document.querySelectorAll('.php-line.active').forEach(el => el.classList.remove('active'));
                document.getElementById(s.line).classList.add('active');
                document.getElementById('watchHarga').textContent = s.harga;
                document.getElementById('watchItem').textContent = s.item;
                document.getElementById('watchTotal').textContent = s.total;
                document.getElementById('watchDiskon').textContent = s.diskon;
                document.getElementById('phpTraceOut').textContent = '> ' + s.out;
            }, i * 550));
        });
    }
</script>
@endpush
