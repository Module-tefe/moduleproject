@extends('layouts.belajar')
@section('title', $currentSub['num'] . '. ' . $currentSub['title'] . ' — Berpikir Komputasional')

@push('styles')
<style>
    .dt-node {
        cursor: pointer;
        border: 2px solid #cbd5e1;
        border-radius: 12px;
        background: #ffffff;
        transition: all 0.25s ease;
        user-select: none;
    }
    .dt-node:hover { border-color: #2563eb; transform: translateY(-2px); box-shadow: 0 6px 16px rgba(37,99,235,0.12); }
    .dt-node.active-node { border-color: #2563eb; background: #eff6ff; box-shadow: 0 0 0 4px rgba(37,99,235,0.16); }
    .dt-branch-connector {
        height: 20px;
        width: 2px;
        background: #94a3b8;
        margin: 0 auto;
    }
    .dt-branch-bar {
        height: 2px;
        background: #94a3b8;
        margin: 0 auto;
    }
    .level-reveal { animation: fadeSlideDown 0.32s ease forwards; }
    @keyframes fadeSlideDown {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
@endpush

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum.algoritma._top')

    <!-- 1. MASALAH NYATA TANPA DEKOMPOSISI -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="row g-3 align-items-center">
                <div class="col-lg-7">
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle mb-2">KENAPA DEKOMPOSISI WAJIB DILAKUKAN?</span>
                    <h5 class="fw-bold mb-2">Bencana "Spaghetti File": 1 Masalah Besar Tanpa Dipecah</h5>
                    <p class="small text-secondary mb-2">
                        Di dunia nyata, banyak pemula langsung menulis seluruh logika <strong>Kasir Kantin</strong> dalam 1 file/fungsi raksasa (500 baris campur aduk antara baca barcode, hitung diskon, cek stok DB, dan cetak struk). Akibatnya:
                    </p>
                    <ul class="small text-secondary mb-0 ps-3">
                        <li><strong>Bug berantai:</strong> Error di perhitungan diskon membuat stok barang ikut rusak atau transaksi gagal setengah jalan.</li>
                        <li><strong>Mustahil dikerjakan tim:</strong> 3 siswa tidak bisa mengerjakan 1 fungsi yang sama secara paralel tanpa bentrok Git.</li>
                        <li><strong>Sulit dites:</strong> Tidak bisa menguji rumus diskon secara terpisah tanpa menjalankan seluruh kasir.</li>
                    </ul>
                </div>
                <div class="col-lg-5">
                    <div class="code-box p-3 small">
                        <div class="text-danger fw-bold mb-1">// ❌ Sebelum Dekomposisi (Berantakan)</div>
                        <code>function prosesSemua() {<br>
                        &nbsp;&nbsp;// 60 baris validasi input + DB<br>
                        &nbsp;&nbsp;// 80 baris hitung diskon &amp; pajak<br>
                        &nbsp;&nbsp;// 50 baris update stok &amp; struk<br>
                        &nbsp;&nbsp;// Jika 1 baris error, SEMUA macet!<br>
                        }</code>
                        <div class="text-success fw-bold mt-2 mb-1">// ✓ Setelah Dekomposisi (Modular)</div>
                        <code>validasiKeranjang() &rarr; hitungTotal() &rarr; simpanTransaksi() &rarr; cetakStruk()</code>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. INTERAKTIF: POHON DEKOMPOSISI HIRARKIS BERTINGKAT (EXPAND LEVEL 0 -> 1 -> 2 -> 3) -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold mb-0"><i class="bi bi-diagram-3-fill text-primary me-2"></i>Pohon Dekomposisi Bertingkat (Klik Node untuk Memecah Lebih Dalam)</h6>
                <span class="text-muted small">Amati bagaimana 1 sistem besar bercabang ke bawah menjadi 4 domain &rarr; 8 sub-proses &rarr; fungsi kode spesifik</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <select id="decompScenario" class="form-select form-select-sm" style="width: auto;" onchange="initDecompTree()">
                    <option value="kasir">Kasus: Sistem Kasir &amp; Stok Kantin SMK</option>
                    <option value="ppdb">Kasus: Sistem Pendaftaran &amp; Seleksi PPDB</option>
                </select>
                <button type="button" class="btn btn-primary btn-sm fw-bold" onclick="expandAllLevels()">
                    <i class="bi bi-arrows-expand me-1"></i>Pecah Semua Level
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="initDecompTree()">Reset</button>
            </div>
        </div>
        <div class="card-body p-3 p-md-4">
            <!-- LEVEL 0: ROOT -->
            <div class="text-center">
                <div id="rootNodeCard" class="dt-node active-node d-inline-block px-3 px-md-4 py-2 text-center w-100" style="max-width: 480px;" onclick="toggleDecompLevel(1)">
                    <div class="badge bg-dark mb-1">LEVEL 0 • MASALAH UTAMA</div>
                    <div id="rootNodeTitle" class="fw-bold small text-dark"></div>
                    <div class="text-primary" style="font-size: 0.72rem;"><i class="bi bi-hand-index-thumb me-1"></i>Klik untuk memecah ke Level 1 &darr;</div>
                </div>
            </div>

            <!-- LEVEL 1: 4 DOMAIN UTAMA (RESPONSIF 4 -> 2 -> 1 KOLOM) -->
            <div id="decompLvl1" class="d-none level-reveal">
                <div class="dt-branch-connector"></div>
                <div class="dt-branch-bar d-none d-xl-block" style="width: 75%;"></div>
                <div id="decompLvl1Grid" class="row g-3 mt-0"></div>
            </div>

            <!-- LEVEL 2: SUB-MODUL DARI DOMAIN TERPILIH -->
            <div id="decompLvl2" class="d-none level-reveal mt-3">
                <div class="p-3 rounded-4 bg-light border border-primary-subtle">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="badge bg-primary text-wrap text-start" id="lvl2Banner">LEVEL 2 • SUB-MODUL</span>
                        <span class="small text-muted">Klik sub-modul untuk melihat unit tugas + kode (Level 3)</span>
                    </div>
                    <div id="decompLvl2Grid" class="row g-2"></div>
                </div>
            </div>

            <!-- LEVEL 3: DETAIL UNIT ATOMIK + KODE NYATA -->
            <div id="decompLvl3" class="d-none level-reveal mt-3">
                <div class="card border border-success-subtle bg-success-subtle bg-opacity-25 rounded-4">
                    <div class="card-body p-3">
                        <div class="row g-3 align-items-center">
                            <div class="col-lg-6">
                                <span class="badge bg-success mb-1">LEVEL 3 • UNIT ATOMIK SIAP NGODING</span>
                                <h6 id="lvl3Title" class="fw-bold text-dark mb-1"></h6>
                                <p id="lvl3Why" class="small text-secondary mb-2"></p>
                                <div id="lvl3Risk" class="alert alert-warning border-0 py-2 px-3 small mb-0"></div>
                            </div>
                            <div class="col-lg-6">
                                <pre id="lvl3Code" class="code-box p-3 small mb-0"></pre>
                            </div>
                        </div>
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
    const decompDB = {
        kasir: {
            root: 'Bangun Aplikasi Kasir & Kontrol Stok Kantin Tanpa Selisih Uang/Barang',
            domains: [
                {
                    id: 'd1', code: 'L1-A', title: '1. Akuisisi & Validasi Input', desc: 'Scan barcode & pastikan qty valid',
                    subs: [
                        { id: 's1', title: 'Cari Produk by Barcode', why: 'Mencegah kasir salah ketik harga manual.', risk: 'Jika dilewati: kasir bisa memasukkan harga asal atau kode kosong.', code: "FUNCTION cariProduk(kode : STRING) : Produk\n  produk ← DB.findByCode(kode)\n  IF (produk == NULL) THEN THROW 'Barang tidak terdaftar' ENDIF\n  RETURN produk" },
                        { id: 's2', title: 'Cek Ketersediaan Stok Fisik', why: 'Menghindari stok minus di database saat antrean ramai.', risk: 'Jika dilewati: barang terjual padahal stok gudang 0.', code: "FUNCTION cekStok(produk, qty : INTEGER) : BOOLEAN\n  IF (qty <= 0 OR qty > produk.stok) THEN RETURN FALSE ENDIF\n  RETURN TRUE" }
                    ]
                },
                {
                    id: 'd2', code: 'L1-B', title: '2. Kalkulasi Harga & Promo', desc: 'Subtotal, diskon member & pajak',
                    subs: [
                        { id: 's3', title: 'Akumulasi Keranjang Belanja', why: 'Memisahkan perhitungan total item agar mudah diuji unit test.', risk: 'Jika dilewati: perubahan 1 rumus diskon merusak modul lain.', code: "FUNCTION hitungSubtotal(keranjang : ARRAY) : REAL\n  sum ← 0\n  FOR EACH item IN keranjang DO sum ← sum + (item.harga * item.qty) ENDFOR\n  RETURN sum" },
                        { id: 's4', title: 'Terapkan Aturan Diskon Bertingkat', why: 'Aturan promo kantin sering berubah setiap bulan.', risk: 'Jika hardcode di UI: manipulasi harga dari inspect element browser.', code: "FUNCTION hitungDiskon(subtotal : REAL, isMember : BOOLEAN) : REAL\n  IF (isMember AND subtotal >= 50000) THEN RETURN subtotal * 0.10 ENDIF\n  RETURN 0" }
                    ]
                },
                {
                    id: 'd3', code: 'L1-C', title: '3. Transaksi & Konsistensi DB', desc: 'Simpan nota & potong stok atomik',
                    subs: [
                        { id: 's5', title: 'Validasi Uang Bayar & Kembalian', why: 'Menjamin kasir tidak rugi karena input kurang bayar.', risk: 'Jika dilewati: kembalian bernilai negatif (-Rp 5.000) masuk struk!', code: "FUNCTION hitungKembalian(bayar, total : REAL) : REAL\n  IF (bayar < total) THEN THROW 'Uang bayar kurang!' ENDIF\n  RETURN bayar - total" },
                        { id: 's6', title: 'Kurangi Stok dalam DB Transaction', why: 'Nota tersimpan DAN stok berkurang harus sukses bersamaan.', risk: 'Jika crash di tengah: uang tercatat masuk, tapi stok tidak berkurang.', code: "PROCEDURE simpanTransaksi(data)\n  BEGIN TRANSACTION\n    INSERT INTO transaksi ...; UPDATE produk SET stok = stok - qty\n  COMMIT" }
                    ]
                },
                {
                    id: 'd4', code: 'L1-D', title: '4. Pelaporan & Audit Harian', desc: 'Cetak struk & rekap tutup kasir',
                    subs: [
                        { id: 's7', title: 'Render Format Struk Thermal', why: 'Pemisahan tampilan printer 58mm dari logika hitung.', risk: 'Jika campur aduk: ganti format struk bisa merusak rumus pajak.', code: "PROCEDURE cetakStruk(transaksi)\n  WRITE('=== KANTIN SMKN 1 ===')\n  WRITE('Total:', transaksi.total, 'Kembali:', transaksi.kembalian)" },
                        { id: 's8', title: 'Rekap Omzet & Stok Kritis', why: 'Memberi peringatan otomatis saat stok <= 5.', risk: 'Jika dilewati: kantin kehabisan stok tanpa sadar.', code: "FUNCTION ambilStokMenipis() : ARRAY\n  RETURN SELECT * FROM produk WHERE stok <= 5" }
                    ]
                }
            ]
        },
        ppdb: {
            root: 'Bangun Sistem Seleksi PPDB SMK yang Adil, Bebas Duplikat & Transparan',
            domains: [
                {
                    id: 'p1', code: 'L1-A', title: '1. Registrasi & Identitas', desc: 'Cegah pendaftar ganda',
                    subs: [
                        { id: 'ps1', title: 'Validasi Format NISN 10 Digit', why: 'Data sampah di awal merusak seluruh perangkingan.', risk: 'Jika dilewati: siswa yang sama mendaftar 3 kali.', code: "FUNCTION cekNISN(nisn : STRING) : BOOLEAN\n  RETURN LENGTH(nisn) == 10 AND NOT DB.exists(nisn)" },
                        { id: 'ps2', title: 'Hash Password Akun Pendaftar', why: 'Melindungi privasi data peserta didik.', risk: 'Jika plaintext: akun bisa dibajak.', code: "akun.password ← BCRYPT_HASH(inputPassword)" }
                    ]
                },
                {
                    id: 'p2', code: 'L1-B', title: '2. Verifikasi Berkas Digital', desc: 'Audit dokumen rapor & ijazah',
                    subs: [
                        { id: 'ps3', title: 'Cek Ukuran & Ekstensi PDF/JPG', why: 'Mencegah upload file rusak atau skrip berbahaya.', risk: 'Jika dilewati: server penuh atau celah keamanan.', code: "IF NOT IN(ext, ['pdf','jpg']) OR size > 2MB THEN REJECT ENDIF" },
                        { id: 'ps4', title: 'Tandai Status Verifikasi Panitia', why: 'Memisahkan pendaftar menunggu cek vs terverifikasi.', risk: 'Jika dilewati: peserta asal isi nilai langsung lolos.', code: "berkas.status ← 'VERIFIED'; berkas.verifikator ← admin.id" }
                    ]
                },
                {
                    id: 'p3', code: 'L1-C', title: '3. Mesin Hitung Skor & Kuota', desc: 'Kalkulasi bobot & sorting adil',
                    subs: [
                        { id: 'ps5', title: 'Hitung Nilai Bobot Akhir', why: 'Menghindari perbedaan pembulatan manual antar panitia.', risk: 'Jika manual: hasil seleksi rawan digugat.', code: "skor ← (rapor * 0.6) + (tes_minat * 0.3) + (prestasi * 0.1)" },
                        { id: 'ps6', title: 'Seleksi Top-N Sesuai Kuota Jurusan', why: 'Memastikan jumlah diterima pas dengan kapasitas kelas.', risk: 'Jika dilewati: kelas kelebihan murid.', code: "ORDER BY skor DESC LIMIT jurusan.kuota" }
                    ]
                },
                {
                    id: 'p4', code: 'L1-D', title: '4. Portal Pengumuman & Daftar Ulang', desc: 'Publikasi hasil resmi',
                    subs: [
                        { id: 'ps7', title: 'Cek Status Kelulusan by NISN', why: 'Pencarian cepat tanpa membuka data siswa lain.', risk: 'Jika semua data ditampilkan: kebocoran data pribadi.', code: "SELECT status FROM hasil WHERE nisn = ?" },
                        { id: 'ps8', title: 'Generate Nomor Induk Sementara', why: 'Estafet data langsung ke sistem akademik.', risk: 'Jika manual: salah ketik saat input ulang kelas 10.', code: "nis_baru ← CONCAT('2026', kode_jurusan, nomor_urut)" }
                    ]
                }
            ]
        }
    };

    let currentScenario = 'kasir';
    let selectedDomain = null;

    function initDecompTree() {
        currentScenario = document.getElementById('decompScenario').value;
        document.getElementById('rootNodeTitle').textContent = decompDB[currentScenario].root;
        document.getElementById('decompLvl1').classList.add('d-none');
        document.getElementById('decompLvl2').classList.add('d-none');
        document.getElementById('decompLvl3').classList.add('d-none');
        selectedDomain = null;
    }

    function toggleDecompLevel(lvl) {
        if (lvl === 1) {
            const box = document.getElementById('decompLvl1');
            box.classList.remove('d-none');
            const grid = document.getElementById('decompLvl1Grid');
            const domains = decompDB[currentScenario].domains;
            grid.innerHTML = domains.map(d => `
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="dt-branch-connector d-none d-xl-block" style="height: 16px;"></div>
                    <div id="dom-${d.id}" class="dt-node p-3 text-center h-100" onclick="pickDomain('${d.id}')">
                        <span class="badge bg-primary-subtle text-primary mb-1">${d.code}</span>
                        <div class="fw-bold small text-dark">${d.title}</div>
                        <div class="text-muted" style="font-size: 0.72rem;">${d.desc}</div>
                        <div class="text-primary mt-1" style="font-size: 0.7rem;">Pecah sub-modul &darr;</div>
                    </div>
                </div>
            `).join('');
        }
    }

    function pickDomain(domId) {
        const domain = decompDB[currentScenario].domains.find(d => d.id === domId);
        if (!domain) return;
        selectedDomain = domain;

        document.querySelectorAll('#decompLvl1Grid .dt-node').forEach(el => el.classList.remove('active-node'));
        const activeEl = document.getElementById(`dom-${domId}`);
        if (activeEl) activeEl.classList.add('active-node');

        document.getElementById('lvl2Banner').textContent = `LEVEL 2 • SUB-MODUL DARI: ${domain.title}`;
        document.getElementById('decompLvl2').classList.remove('d-none');
        document.getElementById('decompLvl2Grid').innerHTML = domain.subs.map(s => `
            <div class="col-md-6">
                <div id="sub-${s.id}" class="dt-node p-3" onclick="pickSub('${s.id}')">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold small text-dark">${s.title}</span>
                        <span class="badge bg-success-subtle text-success">Lihat Kode &rarr;</span>
                    </div>
                    <div class="text-muted" style="font-size: 0.75rem;">${s.why}</div>
                </div>
            </div>
        `).join('');

        pickSub(domain.subs[0].id);
    }

    function pickSub(subId) {
        if (!selectedDomain) return;
        const sub = selectedDomain.subs.find(s => s.id === subId);
        if (!sub) return;

        document.querySelectorAll('#decompLvl2Grid .dt-node').forEach(el => el.classList.remove('active-node'));
        const activeEl = document.getElementById(`sub-${subId}`);
        if (activeEl) activeEl.classList.add('active-node');

        document.getElementById('decompLvl3').classList.remove('d-none');
        document.getElementById('lvl3Title').textContent = sub.title;
        document.getElementById('lvl3Why').textContent = 'Mengapa dipisah di sini: ' + sub.why;
        document.getElementById('lvl3Risk').innerHTML = '<strong>Dampak jika lupa dipisah:</strong> ' + sub.risk;
        document.getElementById('lvl3Code').textContent = sub.code;
    }

    function expandAllLevels() {
        toggleDecompLevel(1);
        pickDomain(decompDB[currentScenario].domains[0].id);
    }

    document.addEventListener('DOMContentLoaded', () => {
        initDecompTree();
        expandAllLevels();
    });
</script>
@endpush
