@extends('layouts.belajar')
@section('title', $currentSub['num'] . '. ' . $currentSub['title'] . ' — Berpikir Komputasional')

@push('styles')
<style>
    .lp-line { padding: 2px 8px; border-radius: 5px; transition: background 0.15s ease; }
    .lp-line.active { background: rgba(56, 189, 248, 0.32); color: #fff; font-weight: 700; }
    .q-pill { display: inline-block; padding: 6px 12px; border-radius: 999px; font-weight: 700; font-size: 0.78rem; transition: all 0.25s ease; }
</style>
@endpush

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum.algoritma._top')

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold mb-0"><i class="bi bi-arrow-repeat text-success me-2"></i>Animator Sinkronisasi Kode &amp; Visual Loop (4 Skenario Nyata)</h6>
                <span class="text-muted small">Bandingkan cara kerja <code>FOR</code>, <code>WHILE</code>, <code>REPEAT-UNTIL</code>, dan <code>Nested Loop</code> dalam menggerakkan antrean/pola</span>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <select id="loopMode" class="form-select form-select-sm" style="width: auto;" onchange="setupLoopLab()">
                    <option value="while">1. WHILE — Layani Antrean Loket (Tak Pasti)</option>
                    <option value="repeat">2. REPEAT-UNTIL — Validasi PIN (Min. 1x Jalan)</option>
                    <option value="nested">3. NESTED FOR — Cetak Segitiga Bintang (i, j)</option>
                    <option value="for">4. FOR — Proses Batch Gaji 5 Karyawan (Pasti)</option>
                </select>
                <button type="button" id="loopPlayBtn" class="btn btn-success btn-sm fw-bold" onclick="playLoopLab()">
                    <i class="bi bi-play-fill"></i> Jalankan Animasi
                </button>
            </div>
        </div>
        <div class="card-body p-4 small">
            <div class="row g-4">
                <div class="col-lg-6">
                    <div id="loopCodeBox" class="code-box p-3 mb-3"></div>
                    <div id="loopWhyAlert" class="alert alert-light border mb-0"></div>
                </div>
                <div class="col-lg-6">
                    <div class="p-3 bg-light border rounded-4 mb-3" style="min-height: 170px;">
                        <div class="fw-bold text-muted mb-2 font-monospace" id="loopVisTitle">VISUALISASI OBJEK BERJALAN</div>
                        <div id="loopVisArea"></div>
                    </div>
                    <div id="loopLogLine" class="bg-dark text-warning p-3 rounded-3 font-monospace small">
                        Tekan "Jalankan Animasi" untuk melihat setiap iterasi dieksekusi!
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
    const LOOP_LABS = {
        while: {
            why: 'Kapan pakai WHILE? Saat jumlah pengulangan TIDAK DIKETAHUI di awal — misalnya terus layani antrean SELAMA antrean belum kosong.',
            visTitle: 'ANTREAN LOKET KANTIN (WHILE !kosong)',
            code: [
                'antrean ← ["A1", "A2", "A3", "A4"]',
                'WHILE (LENGTH(antrean) > 0) DO',
                '  pelanggan ← SHIFT(antrean)',
                '  layaniPembayaran(pelanggan)',
                'ENDWHILE',
            ],
            buildSteps() {
                const q = ['A1', 'A2', 'A3', 'A4'];
                const s = [{ line: 0, q: [...q], served: [], msg: 'Mulai dengan 4 siswa di antrean.' }];
                const served = [];
                while (q.length > 0) {
                    const p = q.shift();
                    served.push(p);
                    s.push({ line: 1, q: [p, ...q], served: served.slice(0, -1), msg: `Cek kondisi: LENGTH=${q.length + 1} > 0 (TRUE).` });
                    s.push({ line: 3, q: [...q], served: [...served], msg: `SHIFT("${p}") keluar antrean & dilayani. Sisa: ${q.length}.` });
                }
                s.push({ line: 4, q: [], served: [...served], msg: 'Kondisi LENGTH=0 FALSE -> Loop WHILE berhenti bersih!' });
                return s;
            },
            renderVis(step) {
                return `<div class="mb-2">Menunggu: ${step.q.length ? step.q.map(x => `<span class="q-pill bg-primary text-white me-1">${x}</span>`).join('') : '<span class="text-muted">Kosong</span>'}</div>` +
                       `<div>Sudah Dilayani: ${step.served.map(x => `<span class="q-pill bg-success text-white me-1">✓ ${x}</span>`).join('')}</div>`;
            }
        },
        repeat: {
            why: 'Kapan pakai REPEAT-UNTIL / DO-WHILE? Saat aksi HARUS dijalankan minimal 1 kali dulu sebelum mengecek syarat berhenti (misal input PIN ATM).',
            visTitle: 'PERCOBAAN INPUT PIN ATM',
            code: [
                'percobaan ← 0',
                'REPEAT',
                '  percobaan ← percobaan + 1',
                '  pin ← READ_INPUT()',
                'UNTIL (pin == "1234" OR percobaan >= 3)',
            ],
            buildSteps() {
                const tries = ['9999', '0000', '1234'];
                return [
                    { line: 0, logs: [], msg: 'percobaan ← 0' },
                    { line: 2, logs: ['Try #1: "9999" ✕ Salah'], msg: 'Jalankan body dulu (Try #1) lalu cek UNTIL -> FALSE, ulang!' },
                    { line: 3, logs: ['Try #1: "9999" ✕ Salah', 'Try #2: "0000" ✕ Salah'], msg: 'Try #2 salah lagi -> ulang!' },
                    { line: 4, logs: ['Try #1: "9999" ✕ Salah', 'Try #2: "0000" ✕ Salah', 'Try #3: "1234" ✓ BENAR!'], msg: 'pin == "1234" bernilai TRUE -> Loop REPEAT-UNTIL berhenti!' },
                ];
            },
            renderVis(step) {
                return (step.logs || []).map(l => `<div class="p-2 mb-1 bg-white border rounded font-monospace">${l}</div>`).join('') || '<span class="text-muted">Siap menerima percobaan input...</span>';
            }
        },
        nested: {
            why: 'Nested Loop: Outer loop (i) mengatur BARIS ke bawah, sedangkan Inner loop (j) mencetak KOLOM ke samping pada setiap barisnya.',
            visTitle: 'OUTPUT KONSOLE SEGITIGA BINTANG (i=1..4, j=1..i)',
            code: [
                'FOR i ← 1 TO 4 DO',
                '  FOR j ← 1 TO i DO',
                '    WRITE("★ ")',
                '  ENDFOR',
                '  NEWLINE()',
                'ENDFOR',
            ],
            buildSteps() {
                const steps = [];
                let lines = [];
                for (let i = 1; i <= 4; i++) {
                    let row = '';
                    for (let j = 1; j <= i; j++) {
                        row += '★ ';
                        steps.push({ line: 2, rows: [...lines, row], msg: `Baris i=${i}, Kolom j=${j} -> cetak 1 bintang.` });
                    }
                    lines.push(row);
                    steps.push({ line: 4, rows: [...lines], msg: `Inner loop selesai untuk baris ${i} -> pindah baris baru.` });
                }
                return steps;
            },
            renderVis(step) {
                return `<div class="bg-dark text-warning p-3 rounded font-monospace fs-6">${(step.rows || []).join('<br>') || '...'}</div>`;
            }
        },
        for: {
            why: 'Kapan pakai FOR? Saat batas awal & akhir SUDAH PASTI (misal memproses tepat N=5 record karyawan).',
            visTitle: 'BATCH PROSES DATA (FOR i ← 1 TO 5)',
            code: [
                'FOR i ← 1 TO 5 DO',
                '  karyawan ← DB[i]',
                '  kirimSlipGaji(karyawan)',
                'ENDFOR',
            ],
            buildSteps() {
                const steps = [];
                for (let i = 1; i <= 5; i++) {
                    steps.push({ line: 2, done: i, msg: `Iterasi i=${i}/5: Mengirim slip gaji karyawan #${i}.` });
                }
                return steps;
            },
            renderVis(step) {
                let out = '';
                for (let k = 1; k <= 5; k++) {
                    const ok = k <= (step.done || 0);
                    out += `<span class="q-pill ${ok ? 'bg-success text-white' : 'bg-white border text-muted'} me-1 mb-1">Staff #${k} ${ok ? '✓' : ''}</span>`;
                }
                return out;
            }
        }
    };

    let lpTimer = null;
    function setupLoopLab() {
        if (lpTimer) { clearInterval(lpTimer); lpTimer = null; }
        const spec = LOOP_LABS[document.getElementById('loopMode').value];
        document.getElementById('loopWhyAlert').innerHTML = `<strong>Aturan Pemilihan:</strong> ${spec.why}`;
        document.getElementById('loopVisTitle').textContent = spec.visTitle;
        document.getElementById('loopCodeBox').innerHTML = spec.code.map(l => `<div class="lp-line">${l}</div>`).join('');
        document.getElementById('loopVisArea').innerHTML = spec.renderVis({ q: ['A1', 'A2', 'A3', 'A4'], served: [], logs: [], rows: [], done: 0 });
        document.getElementById('loopPlayBtn').innerHTML = '<i class="bi bi-play-fill"></i> Jalankan Animasi';
    }

    function playLoopLab() {
        setupLoopLab();
        const spec = LOOP_LABS[document.getElementById('loopMode').value];
        const steps = spec.buildSteps();
        let idx = 0;
        document.getElementById('loopPlayBtn').innerHTML = '<i class="bi bi-hourglass-split"></i> Berjalan...';

        lpTimer = setInterval(() => {
            if (idx >= steps.length) {
                clearInterval(lpTimer);
                lpTimer = null;
                document.getElementById('loopPlayBtn').innerHTML = '<i class="bi bi-arrow-clockwise"></i> Ulangi';
                return;
            }
            const s = steps[idx++];
            document.querySelectorAll('#loopCodeBox .lp-line').forEach((el, i) => el.classList.toggle('active', i === s.line));
            document.getElementById('loopVisArea').innerHTML = spec.renderVis(s);
            document.getElementById('loopLogLine').textContent = s.msg;
        }, 420);
    }

    document.addEventListener('DOMContentLoaded', setupLoopLab);
</script>
@endpush
