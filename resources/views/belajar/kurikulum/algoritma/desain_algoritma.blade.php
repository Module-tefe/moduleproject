@extends('layouts.belajar')
@section('title', $currentSub['num'] . '. ' . $currentSub['title'] . ' — Berpikir Komputasional')

@push('styles')
<style>
    .algo-cell {
        width: 46px; height: 46px; border-radius: 10px; border: 2px solid #cbd5e1;
        display: inline-flex; flex-direction: column; align-items: center; justify-content: center;
        font-weight: 700; font-size: 0.85rem; transition: all 0.25s ease; background: #fff;
    }
    .algo-cell small { font-size: 0.62rem; font-weight: 500; color: #64748b; }
    .algo-cell.cmp { border-color: #f59e0b; background: #fef3c7; transform: translateY(-4px); }
    .algo-cell.swap { border-color: #ef4444; background: #fee2e2; transform: scale(1.08); }
    .algo-cell.done { border-color: #16a34a; background: #dcfce7; color: #166534; }
    .algo-cell.dim { opacity: 0.32; background: #e2e8f0; }
    .ac-line { padding: 2px 8px; border-radius: 5px; transition: background 0.15s ease; }
    .ac-line.active { background: rgba(56, 189, 248, 0.3); color: #fff; font-weight: 700; }
</style>
@endpush

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum.algoritma._top')

    <!-- 1. PILIH ALGORITMA KLASIK -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold mb-0"><i class="bi bi-speedometer2 text-primary me-2"></i>Simulator Sinkronisasi Kode &amp; Animasi Algoritma Klasik</h6>
                <span class="text-muted small">Pilih algoritma Searching atau Sorting di bawah — amati baris kode berjalan selaras dengan animasi elemen data</span>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <select id="algoSelect" class="form-select form-select-sm" style="width: auto;" onchange="setupAlgoLab()">
                    <option value="binary">1. Binary Search — O(log n) [Data Terurut]</option>
                    <option value="linear">2. Linear Search — O(n) [Cek Beruntun]</option>
                    <option value="bubble">3. Bubble Sort — O(n²) [Tukar Berdekatan]</option>
                    <option value="selection">4. Selection Sort — O(n²) [Pilih Minimum]</option>
                </select>
                <button type="button" id="algoPlayBtn" class="btn btn-primary btn-sm fw-bold" onclick="playSelectedAlgo()">
                    <i class="bi bi-play-fill"></i> Jalankan Kode &amp; Animasi
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="setupAlgoLab()">Reset</button>
            </div>
        </div>

        <div class="card-body p-4">
            <div class="row g-4">
                <!-- PANEL KODE LIVE -->
                <div class="col-lg-5">
                    <div class="d-flex justify-content-between align-items-center mb-2 small">
                        <span class="fw-bold text-dark">Kode Sumber Berjalan (Pseudocode)</span>
                        <span id="algoBigOBadge" class="badge bg-primary">O(log n)</span>
                    </div>
                    <div id="algoCodePanel" class="code-box p-3 small mb-3"></div>
                    <div class="row g-2 text-center small font-monospace">
                        <div class="col-6">
                            <div class="p-2 bg-light border rounded-3">
                                Perbandingan: <strong id="metricCmp" class="text-primary fs-6">0</strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 bg-light border rounded-3">
                                Pertukaran / Langkah: <strong id="metricOps" class="text-danger fs-6">0</strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PANEL VISUAL ARRAY + PENJELASAN STEP -->
                <div class="col-lg-7">
                    <div class="p-4 bg-light border rounded-4 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-3 small">
                            <span id="algoArrayLabel" class="fw-bold text-dark"></span>
                            <span id="algoTargetLabel" class="badge bg-dark"></span>
                        </div>
                        <div id="algoVisualTrack" class="d-flex flex-wrap gap-2 justify-content-center py-2"></div>
                    </div>

                    <div id="algoStepExplain" class="alert alert-info border-0 small mb-3">
                        Klik <strong>Jalankan Kode &amp; Animasi</strong> untuk menyaksikan eksekusi baris-per-baris!
                    </div>

                    <div class="p-3 bg-white border rounded-3 small">
                        <strong>5 Syarat Wajib Algoritma Valid:</strong>
                        1) <em>Input</em> jelas, 2) <em>Output</em> pasti, 3) <em>Definiteness</em> (tak ambigu), 4) <em>Finiteness</em> (pasti berhenti), 5) <em>Effectiveness</em> (efisien dari sisi jumlah langkah/Big-O).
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
    const ALGO_SPECS = {
        binary: {
            bigO: 'O(log n)',
            label: 'Array Terurut (12 Elemen) — Target = 77',
            targetBadge: 'Target: 77',
            code: [
                'lo ← 0; hi ← LENGTH(A) - 1',
                'WHILE (lo <= hi) DO',
                '  mid ← FLOOR((lo + hi) / 2)',
                '  IF (A[mid] == target) THEN RETURN mid',
                '  ELSE IF (A[mid] < target) THEN lo ← mid + 1',
                '  ELSE hi ← mid - 1 ENDIF',
                'ENDWHILE',
            ],
            initArr: [4, 11, 18, 25, 33, 42, 51, 60, 77, 84, 91, 99],
            buildFrames() {
                const a = [...this.initArr], target = 77;
                let lo = 0, hi = a.length - 1, cmp = 0, ops = 0;
                const frames = [{ line: 0, arr: [...a], cmp: 0, ops: 0, msg: `Inisialisasi pointer lo=0 dan hi=${hi}.` }];
                while (lo <= hi) {
                    const mid = Math.floor((lo + hi) / 2);
                    ops++;
                    frames.push({ line: 2, arr: [...a], lo, hi, cmpIdx: [mid], cmp, ops, msg: `Ambil indeks tengah mid = FLOOR((${lo}+${hi})/2) = ${mid} (nilai ${a[mid]}).` });
                    cmp++;
                    if (a[mid] === target) {
                        frames.push({ line: 3, arr: [...a], lo, hi, foundIdx: [mid], cmp, ops, msg: `KETEMU! A[${mid}] == ${target} hanya dalam ${cmp} kali perbandingan!` });
                        break;
                    } else if (a[mid] < target) {
                        frames.push({ line: 4, arr: [...a], lo, hi, cmpIdx: [mid], cmp, ops, msg: `A[${mid}]=${a[mid]} < ${target} -> Buang setengah kiri! Geser lo ke ${mid + 1}.` });
                        lo = mid + 1;
                    } else {
                        frames.push({ line: 5, arr: [...a], lo, hi, cmpIdx: [mid], cmp, ops, msg: `A[${mid}]=${a[mid]} > ${target} -> Buang setengah kanan! Geser hi ke ${mid - 1}.` });
                        hi = mid - 1;
                    }
                }
                return frames;
            }
        },
        linear: {
            bigO: 'O(n)',
            label: 'Array Acak (10 Elemen) — Target = 77',
            targetBadge: 'Target: 77',
            code: [
                'FOR i ← 0 TO LENGTH(A) - 1 DO',
                '  IF (A[i] == target) THEN',
                '    RETURN i  // Ketemu!',
                '  ENDIF',
                'ENDFOR',
                'RETURN -1 // Tidak ada',
            ],
            initArr: [14, 52, 9, 31, 68, 22, 5, 77, 41, 88],
            buildFrames() {
                const a = [...this.initArr], target = 77;
                let cmp = 0, ops = 0;
                const frames = [];
                for (let i = 0; i < a.length; i++) {
                    ops++; cmp++;
                    if (a[i] === target) {
                        frames.push({ line: 2, arr: [...a], foundIdx: [i], cmp, ops, msg: `Cek indeks i=${i}: A[${i}]=${a[i]} == ${target} -> KETEMU di langkah ke-${ops}!` });
                        break;
                    } else {
                        frames.push({ line: 1, arr: [...a], cmpIdx: [i], cmp, ops, msg: `Cek indeks i=${i}: A[${i}]=${a[i]} != ${target}, lanjut ke kanan...` });
                    }
                }
                return frames;
            }
        },
        bubble: {
            bigO: 'O(n²)',
            label: 'Pengurutan 6 Elemen Acak (Bubble Sort)',
            targetBadge: 'Urut Naik',
            code: [
                'FOR i ← 0 TO n - 2 DO',
                '  FOR j ← 0 TO n - 2 - i DO',
                '    IF (A[j] > A[j+1]) THEN',
                '      SWAP(A[j], A[j+1])',
                '    ENDIF',
                '  ENDFOR',
                'ENDFOR',
            ],
            initArr: [42, 15, 38, 8, 27, 19],
            buildFrames() {
                const a = [...this.initArr], n = a.length;
                let cmp = 0, ops = 0;
                const frames = [], done = [];
                for (let i = 0; i < n - 1; i++) {
                    for (let j = 0; j < n - 1 - i; j++) {
                        cmp++;
                        frames.push({ line: 2, arr: [...a], cmpIdx: [j, j + 1], foundIdx: [...done], cmp, ops, msg: `Bandingkan A[${j}]=${a[j]} dan A[${j+1}]=${a[j+1]}.` });
                        if (a[j] > a[j + 1]) {
                            [a[j], a[j + 1]] = [a[j + 1], a[j]];
                            ops++;
                            frames.push({ line: 3, arr: [...a], swapIdx: [j, j + 1], foundIdx: [...done], cmp, ops, msg: `${a[j+1]} > ${a[j]} -> SWAP posisinya!` });
                        }
                    }
                    done.push(n - 1 - i);
                }
                done.push(0);
                frames.push({ line: 6, arr: [...a], foundIdx: [...done], cmp, ops, msg: `Bubble Sort selesai! Total ${cmp} perbandingan & ${ops} kali tukar posisi.` });
                return frames;
            }
        },
        selection: {
            bigO: 'O(n²)',
            label: 'Pengurutan 6 Elemen Acak (Selection Sort)',
            targetBadge: 'Cari Min & Tukar',
            code: [
                'FOR i ← 0 TO n - 2 DO',
                '  minIdx ← i',
                '  FOR j ← i + 1 TO n - 1 DO',
                '    IF (A[j] < A[minIdx]) THEN minIdx ← j ENDIF',
                '  ENDFOR',
                '  SWAP(A[i], A[minIdx])',
                'ENDFOR',
            ],
            initArr: [42, 15, 38, 8, 27, 19],
            buildFrames() {
                const a = [...this.initArr], n = a.length;
                let cmp = 0, ops = 0;
                const frames = [], done = [];
                for (let i = 0; i < n - 1; i++) {
                    let minIdx = i;
                    frames.push({ line: 1, arr: [...a], cmpIdx: [minIdx], foundIdx: [...done], cmp, ops, msg: `Mulai pass i=${i}: asumsikan minimum sementara di indeks ${minIdx} (${a[minIdx]}).` });
                    for (let j = i + 1; j < n; j++) {
                        cmp++;
                        frames.push({ line: 3, arr: [...a], cmpIdx: [minIdx, j], foundIdx: [...done], cmp, ops, msg: `Cek A[${j}]=${a[j]} vs min sementara A[${minIdx}]=${a[minIdx]}.` });
                        if (a[j] < a[minIdx]) {
                            minIdx = j;
                        }
                    }
                    if (minIdx !== i) {
                        [a[i], a[minIdx]] = [a[minIdx], a[i]];
                        ops++;
                        frames.push({ line: 5, arr: [...a], swapIdx: [i, minIdx], foundIdx: [...done], cmp, ops, msg: `Minimum ditemukan! SWAP A[${i}] dengan A[${minIdx}].` });
                    }
                    done.push(i);
                }
                done.push(n - 1);
                frames.push({ line: 6, arr: [...a], foundIdx: [...done], cmp, ops, msg: `Selection Sort selesai! Hanya ${ops} kali SWAP total (lebih hemat tulis ke memori daripada Bubble Sort).` });
                return frames;
            }
        }
    };

    let algoTimer = null;

    function renderAlgoFrame(spec, frame) {
        document.querySelectorAll('#algoCodePanel .ac-line').forEach((el, idx) => {
            el.classList.toggle('active', idx === frame.line);
        });
        document.getElementById('metricCmp').textContent = frame.cmp;
        document.getElementById('metricOps').textContent = frame.ops;
        document.getElementById('algoStepExplain').textContent = frame.msg;

        const track = document.getElementById('algoVisualTrack');
        track.innerHTML = frame.arr.map((val, idx) => {
            let cls = 'algo-cell';
            if (frame.foundIdx && frame.foundIdx.includes(idx)) cls += ' done';
            else if (frame.swapIdx && frame.swapIdx.includes(idx)) cls += ' swap';
            else if (frame.cmpIdx && frame.cmpIdx.includes(idx)) cls += ' cmp';
            else if (frame.lo !== undefined && (idx < frame.lo || idx > frame.hi)) cls += ' dim';
            return `<div class="${cls}"><span>${val}</span><small>[${idx}]</small></div>`;
        }).join('');
    }

    function setupAlgoLab() {
        if (algoTimer) { clearInterval(algoTimer); algoTimer = null; }
        document.getElementById('algoPlayBtn').innerHTML = '<i class="bi bi-play-fill"></i> Jalankan Kode &amp; Animasi';
        const spec = ALGO_SPECS[document.getElementById('algoSelect').value];
        document.getElementById('algoBigOBadge').textContent = spec.bigO;
        document.getElementById('algoArrayLabel').textContent = spec.label;
        document.getElementById('algoTargetLabel').textContent = spec.targetBadge;
        document.getElementById('algoCodePanel').innerHTML = spec.code.map(l => `<div class="ac-line">${l}</div>`).join('');
        renderAlgoFrame(spec, { line: -1, arr: spec.initArr, cmp: 0, ops: 0, msg: 'Tekan "Jalankan Kode & Animasi" untuk melihat eksekusi langkah demi langkah.' });
    }

    function playSelectedAlgo() {
        setupAlgoLab();
        const spec = ALGO_SPECS[document.getElementById('algoSelect').value];
        const frames = spec.buildFrames();
        let idx = 0;
        document.getElementById('algoPlayBtn').innerHTML = '<i class="bi bi-hourglass-split"></i> Sedang Berjalan...';

        algoTimer = setInterval(() => {
            if (idx >= frames.length) {
                clearInterval(algoTimer);
                algoTimer = null;
                document.getElementById('algoPlayBtn').innerHTML = '<i class="bi bi-arrow-clockwise"></i> Putar Ulang';
                return;
            }
            renderAlgoFrame(spec, frames[idx++]);
        }, 520);
    }

    document.addEventListener('DOMContentLoaded', setupAlgoLab);
</script>
@endpush
