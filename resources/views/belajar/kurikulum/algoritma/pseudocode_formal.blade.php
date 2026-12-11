@extends('layouts.belajar')
@section('title', $currentSub['num'] . '. ' . $currentSub['title'] . ' — Berpikir Komputasional')

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum.algoritma._top')

    <!-- 1. ANATOMI LENGKAP -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-2">Standar Resmi Penulisan Pseudocode Kuliah (Bukan Kalimat Bebas!)</h5>
            <p class="small text-secondary mb-3">
                Kalimat seperti <code>1. MULAI / 2. BACA nilai / 3. JIKA nilai &ge; 75</code> adalah deskripsi awam. Pseudocode standar kuliah informatika selalu wajib memiliki **3 blok terstruktur**, **deklarasi tipe data (`INTEGER`, `REAL`, `ARRAY`, `RECORD`)**, **assignment (`&larr;`)**, dan **penutup blok (`ENDIF`, `ENDFOR`, `ENDWHILE`)**.
            </p>
            <div class="row g-2 small">
                <div class="col-md-4"><div class="p-3 rounded-3 bg-light border h-100"><strong class="text-primary">1. PROGRAM / JUDUL</strong><br>Nama modul + spesifikasi tujuan singkat program.</div></div>
                <div class="col-md-4"><div class="p-3 rounded-3 bg-light border h-100"><strong class="text-success">2. DEKLARASI</strong><br>Definisi seluruh <code>CONST</code>, <code>TYPE RECORD</code>, &amp; variabel + tipe datanya.</div></div>
                <div class="col-md-4"><div class="p-3 rounded-3 bg-light border h-100"><strong class="text-danger">3. ALGORITMA</strong><br>Instruksi logis berindentasi rapi (`READ`, `←`, `IF...ENDIF`, `FOR...ENDFOR`, `WRITE`).</div></div>
            </div>
        </div>
    </div>

    <!-- 2. TRANSLATOR 1-KE-1 KE BAHASA NYATA -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="fw-bold mb-0"><i class="bi bi-translate text-primary me-2"></i>Bukti Konsistensi: 1 Pseudocode Formal &harr; 3 Bahasa Pemrograman</h6>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-primary active" onclick="showLangTarget('php', this)">PHP 8</button>
                <button type="button" class="btn btn-outline-primary" onclick="showLangTarget('python', this)">Python</button>
                <button type="button" class="btn btn-outline-primary" onclick="showLangTarget('js', this)">JavaScript</button>
            </div>
        </div>
        <div class="card-body p-4 small">
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="fw-bold text-primary mb-1">Pseudocode Formal Standar Kuliah</div>
                    <pre class="code-box p-3 mb-0" style="white-space: pre-wrap;">PROGRAM Cek_Kelayakan_Beasiswa
{ Lolos jika nilai rata-rata >= 85 DAN penghasilan ortu <= 3jt }

DEKLARASI
  CONST MIN_NILAI = 85
  CONST MAX_GAJI  = 3000000
  nama : STRING
  nilaiRata : REAL
  gajiOrtu  : INTEGER
  lolos     : BOOLEAN

ALGORITMA
  READ(nama, nilaiRata, gajiOrtu)
  IF (nilaiRata >= MIN_NILAI AND gajiOrtu <= MAX_GAJI) THEN
    lolos ← TRUE
    WRITE(nama, "=> LOLOS BEASISWA")
  ELSE
    lolos ← FALSE
    WRITE(nama, "=> BELUM MEMENUHI SYARAT")
  ENDIF</pre>
                </div>
                <div class="col-lg-6">
                    <div id="langTargetLabel" class="fw-bold text-success mb-1">Hasil Terjemahan: PHP 8</div>
                    <pre id="langTargetCode" class="code-box p-3 mb-0" style="white-space: pre-wrap;"></pre>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. INTERAKTIF: AUDIT KESALAHAN PSEUDOCODE -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0"><i class="bi bi-patch-question-fill text-warning me-2"></i>Uji Ketelitian: Audit Pseudocode Bermasalah</h6>
            <button type="button" class="btn btn-sm btn-outline-dark fw-bold" onclick="revealPseudoBugs()">Tampilkan Diagnosis Kesalahan</button>
        </div>
        <div class="card-body p-4 small">
            <pre class="code-box p-3 mb-3">1. MULAI
2. total = harga * jumlah   // Bug 1: Dari mana variabel? Tipe datanya apa? Pakai '=' atau '←'?
3. JIKA total > 50000       // Bug 2: Tidak ada THEN & ENDIF
   diskon = 5000
4. SELESAI</pre>
            <div id="pseudoAuditBox" class="d-none alert alert-success border-0 mb-0">
                <strong>3 Kesalahan Ditemukan:</strong>
                <ol class="mb-0 mt-1 ps-3">
                    <li>Tidak memiliki bagian <code>DEKLARASI</code> (tipe data <code>harga</code>, <code>jumlah</code>, <code>total</code>, <code>diskon</code> tidak jelas) serta tidak ada <code>READ()</code> input.</li>
                    <li>Memakai tanda <code>=</code> alih-alih panah assignment <code>&larr;</code> (di algoritma <code>=</code> atau <code>==</code> bermakna perbandingan!).</li>
                    <li>Blok <code>IF</code> tidak memiliki <code>THEN</code> dan penutup <code>ENDIF</code>, serta tidak ada statement <code>WRITE()</code> output.</li>
                </ol>
            </div>
        </div>
    </div>

    @include('belajar.kurikulum.algoritma._bottom')
</div>
@endsection

@push('scripts')
<script>
    const langSamples = {
        php: {
            label: 'Hasil Terjemahan: PHP 8 (Laravel Ready)',
            code: `\x3C?php\nconst MIN_NILAI = 85;\nconst MAX_GAJI  = 3000000;\n\n$nama = "Fardan";\n$nilaiRata = 89.5;\n$gajiOrtu = 2500000;\n\nif ($nilaiRata >= MIN_NILAI && $gajiOrtu <= MAX_GAJI) {\n    $lolos = true;\n    echo "$nama => LOLOS BEASISWA";\n} else {\n    $lolos = false;\n    echo "$nama => BELUM MEMENUHI SYARAT";\n}`
        },
        python: {
            label: 'Hasil Terjemahan: Python 3',
            code: `MIN_NILAI = 85\nMAX_GAJI = 3000000\n\nnama = input()\nnilai_rata = float(input())\ngaji_ortu = int(input())\n\nif nilai_rata >= MIN_NILAI and gaji_ortu <= MAX_GAJI:\n    lolos = True\n    print(nama, "=> LOLOS BEASISWA")\nelse:\n    lolos = False\n    print(nama, "=> BELUM MEMENUHI SYARAT")`
        },
        js: {
            label: 'Hasil Terjemahan: JavaScript (ES6)',
            code: `const MIN_NILAI = 85;\nconst MAX_GAJI = 3000000;\n\nlet nama = "Fardan";\nlet nilaiRata = 89.5;\nlet gajiOrtu = 2500000;\nlet lolos = false;\n\nif (nilaiRata >= MIN_NILAI && gajiOrtu <= MAX_GAJI) {\n  lolos = true;\n  console.log(\`\${nama} => LOLOS BEASISWA\`);\n} else {\n  console.log(\`\${nama} => BELUM MEMENUHI SYARAT\`);\n}`
        }
    };

    function showLangTarget(key, btn) {
        btn.parentElement.querySelectorAll('button').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById('langTargetLabel').textContent = langSamples[key].label;
        document.getElementById('langTargetCode').textContent = langSamples[key].code;
    }

    function revealPseudoBugs() {
        document.getElementById('pseudoAuditBox').classList.remove('d-none');
    }

    document.addEventListener('DOMContentLoaded', () => showLangTarget('php', document.querySelector('.btn-group button')));
</script>
@endpush
