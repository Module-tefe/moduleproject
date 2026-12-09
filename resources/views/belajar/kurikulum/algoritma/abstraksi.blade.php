@extends('layouts.belajar')
@section('title', $currentSub['num'] . '. ' . $currentSub['title'] . ' — Berpikir Komputasional')

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum.algoritma._top')

    <!-- 1. DUA BENTUK ABSTRAKSI DI DUNIA NYATA -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-2">Mengapa Abstraksi Adalah Senjata Utama Senior Programmer?</h5>
            <p class="small text-secondary mb-3">
                Di dunia nyata, informasi penuh detail yang tidak perlu. Abstraksi bekerja dalam <strong>2 level nyata</strong>:
            </p>
            <div class="row g-3 small">
                <div class="col-md-6">
                    <div class="p-3 bg-light border rounded-3 h-100">
                        <div class="fw-bold text-primary mb-1">1. Abstraksi Data (Schema Database &amp; DTO)</div>
                        Menentukan kolom apa saja yang benar-benar masuk tabel database. Mengirim seluruh data pribadi (hobi, warna favorit, NIK orang tua) ke halaman antrean kantin memboroskan RAM, lambat di JSON API, dan melanggar privasi!
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 bg-light border rounded-3 h-100">
                        <div class="fw-bold text-success mb-1">2. Abstraksi Prosedural / Fungsi (Black-Box Contract)</div>
                        Saat di Laravel memanggil <code>Hash::make('123')</code> atau <code>$user-&gt;notify(...)</code>, Anda tidak perlu memikirkan 200 baris algoritma kriptografi Blowfish atau protokol SMTP di dalamnya — cukup tahu <strong>Input &rarr; Output</strong>-nya!
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. INTERAKTIF PART A: TRANSFORMASI RAW JSON -> SCHEMA + KODE MODEL NYATA -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="fw-bold mb-0"><i class="bi bi-funnel-fill text-primary me-2"></i>Lab 1 — Abstraksi Data: Ubah Payload Mentah Menjadi Schema &amp; Kode Nyata</h6>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-primary active" onclick="renderDataAbstraction('absensi', this)">Aplikasi Absensi QR</button>
                <button type="button" class="btn btn-outline-primary" onclick="renderDataAbstraction('kantin', this)">Dompet Kantin Cashless</button>
                <button type="button" class="btn btn-outline-primary" onclick="renderDataAbstraction('rapor', this)">Sistem Rapor Nilai</button>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-lg-5">
                    <div class="small fw-bold text-muted mb-2">DATA MENTAH DUNIA NYATA (10 Atribut Siswa):</div>
                    <div id="absRawAttrs" class="d-flex flex-wrap gap-1 mb-3"></div>
                    <div id="absWhyBox" class="alert alert-light border small mb-0"></div>
                </div>
                <div class="col-lg-7">
                    <div class="small fw-bold text-success mb-2">HASIL ABSTRAKSI (SQL Migration &amp; Class PHP Terkait):</div>
                    <pre id="absGeneratedCode" class="code-box p-3 small mb-0" style="white-space: pre-wrap;"></pre>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. INTERAKTIF PART B: BLACK BOX X-RAY SIMULATOR -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0"><i class="bi bi-box-seam text-success me-2"></i>Lab 2 — Abstraksi Prosedural (Black Box X-Ray): Pemanggil vs Implementasi Internal</h6>
            <button type="button" id="xrayToggleBtn" class="btn btn-sm btn-outline-dark fw-bold" onclick="toggleBlackBox()">
                <i class="bi bi-eye me-1"></i>Bongkar Isi Black-Box
            </button>
        </div>
        <div class="card-body p-4">
            <div class="row g-3 align-items-center">
                <div class="col-md-5">
                    <div class="code-box p-3 small">
                        <div class="text-warning fw-bold mb-1">// Yang dilihat Controller / Pemanggil (Cukup 1 Baris!)</div>
                        <code>$berhasil = kirimStrukWA($nomorHP, $totalBayar);</code>
                        <div class="text-secondary mt-2 small">Programmer UI/Frontend tidak perlu pusing soal token WhatsApp Gateway, retry jaringan gagal, atau format mata uang!</div>
                    </div>
                </div>
                <div class="col-md-7">
                    <div id="blackBoxClosed" class="p-4 rounded-4 bg-dark text-white text-center">
                        <div class="badge bg-info text-dark mb-2">BLACK BOX ENCAPSULATION</div>
                        <div class="fw-bold">Kompleksitas 4 Langkah Disembunyikan</div>
                        <div class="small text-secondary mt-1">Klik "Bongkar Isi Black-Box" di kanan atas untuk melihat apa yang disembunyikan oleh abstraksi fungsi ini.</div>
                    </div>
                    <pre id="blackBoxOpen" class="d-none code-box p-3 small mb-0" style="white-space: pre-wrap;">FUNCTION kirimStrukWA($hp, $total) {
  1. $hpBersih = normalisasiAwalan62($hp);          // Ubah 08 -> +628
  2. $pesan    = formatTemplateStrukRupiah($total); // Rangkai teks struk
  3. $res      = Http::timeout(5)->post(WA_API_URL, ['to' => $hpBersih, 'msg' => $pesan]);
  4. IF (!$res->ok()) THEN simpanKeAntreanRetry($hpBersih, $pesan);
  RETURN $res->ok();
}</pre>
                </div>
            </div>
        </div>
    </div>

    @include('belajar.kurikulum.algoritma._bottom')
</div>
@endsection

@push('scripts')
<script>
    const siswaFields = [
        { k: 'nisn', label: 'nisn' },
        { k: 'nama_lengkap', label: 'nama_lengkap' },
        { k: 'kelas', label: 'kelas' },
        { k: 'uid_kartu_qr', label: 'uid_kartu_qr' },
        { k: 'saldo_kantin', label: 'saldo_kantin' },
        { k: 'pin_transaksi', label: 'pin_transaksi' },
        { k: 'nilai_akhir', label: 'nilai_akhir' },
        { k: 'status_kehadiran', label: 'status_kehadiran' },
        { k: 'warna_sepatu', label: 'warna_sepatu (Noise)' },
        { k: 'hobi_mabar', label: 'hobi_mabar (Noise)' },
    ];

    const absContexts = {
        absensi: {
            keep: ['nisn', 'nama_lengkap', 'kelas', 'uid_kartu_qr', 'status_kehadiran'],
            why: 'Sistem Absensi QR hanya peduli identitas siswa, kelasnya, ID kartu scan, dan jam hadir — tidak perlu menyentuh saldo uang atau nilai rapor!',
            code: `// 1. Tabel Database (Hanya 5 Kolom Esensial)\nCREATE TABLE absensi_siswa (\n  nisn VARCHAR(10) PRIMARY KEY,\n  nama_lengkap VARCHAR(120),\n  kelas VARCHAR(20),\n  uid_kartu_qr VARCHAR(64) UNIQUE,\n  status_kehadiran VARCHAR(16)\n);\n\n// 2. Class Model / DTO\nclass PresensiSiswa {\n  public string $nisn;\n  public string $uidKartuQr;\n  public function catatMasuk(): void { /* ... */ }\n}`
        },
        kantin: {
            keep: ['nisn', 'nama_lengkap', 'saldo_kantin', 'pin_transaksi'],
            why: 'Dompet Kantin menyembunyikan data nilai & kelas, lalu fokus mutlak pada saldo dan keamanan PIN transaksi agar bebas bocor data akademik.',
            code: `// 1. Tabel Database Dompet Kantin\nCREATE TABLE dompet_kantin (\n  nisn VARCHAR(10) PRIMARY KEY,\n  nama_lengkap VARCHAR(120),\n  saldo_kantin INTEGER DEFAULT 0,\n  pin_transaksi VARCHAR(255) -- Wajib di-hash!\n);\n\n// 2. Class Model\nclass DompetSiswa {\n  private int $saldoKantin;\n  public function potongSaldo(int $nominal, string $pin): bool { /* ... */ }\n}`
        },
        rapor: {
            keep: ['nisn', 'nama_lengkap', 'kelas', 'nilai_akhir'],
            why: 'Sistem Rapor tidak perlu tahu berapa saldo uang jajan anak atau token kartu QR-nya — cukup identitas akademik & nilai.',
            code: `// 1. Tabel Database Rapor Nilai\nCREATE TABLE rapor_nilai (\n  nisn VARCHAR(10),\n  nama_lengkap VARCHAR(120),\n  kelas VARCHAR(20),\n  nilai_akhir DECIMAL(5,2)\n);\n\n// 2. Class Model\nclass NilaiRapor {\n  public function hitungPredikat(float $nilai): string { /* ... */ }\n}`
        }
    };

    function renderDataAbstraction(ctxKey, btn) {
        btn.parentElement.querySelectorAll('button').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const spec = absContexts[ctxKey];

        document.getElementById('absRawAttrs').innerHTML = siswaFields.map(f => {
            const on = spec.keep.includes(f.k);
            return `<span class="badge ${on ? 'bg-success' : 'bg-light text-muted border text-decoration-line-through'} px-2 py-1 font-monospace">${on ? '✓' : '✕'} ${f.label}</span>`;
        }).join('');

        document.getElementById('absWhyBox').innerHTML = `<strong>Dampak Nyata:</strong> ${spec.why}`;
        document.getElementById('absGeneratedCode').textContent = spec.code;
    }

    let xrayOpen = false;
    function toggleBlackBox() {
        xrayOpen = !xrayOpen;
        document.getElementById('blackBoxClosed').classList.toggle('d-none', xrayOpen);
        document.getElementById('blackBoxOpen').classList.toggle('d-none', !xrayOpen);
        document.getElementById('xrayToggleBtn').innerHTML = xrayOpen
            ? '<i class="bi bi-eye-slash me-1"></i>Tutup Black-Box'
            : '<i class="bi bi-eye me-1"></i>Bongkar Isi Black-Box';
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderDataAbstraction('absensi', document.querySelector('.btn-group button'));
    });
</script>
@endpush
