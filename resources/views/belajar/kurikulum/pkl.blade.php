@extends('layouts.belajar')

@section('title', $module['title'] . ' — Portal Belajar RPL')

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum._header')

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-check2-square text-success me-2"></i>Simulasi Siklus Harian PKL &amp; Pembuat Catatan Logbook</h6>
                </div>
                <div class="card-body p-4 small">
                    <label class="form-label fw-bold">Pilih Jenis Pekerjaan dari Pembimbing Industri:</label>
                    <select id="pklTask" class="form-select form-select-sm mb-3" onchange="generateLogbook()">
                        <option value="bugfix">Memperbaiki bug validasi form register yang lolos input kosong</option>
                        <option value="api">Integrasi endpoint JSON daftar produk ke tampilan frontend / Flutter</option>
                        <option value="ui">Slicing halaman dashboard admin responsif menggunakan Bootstrap / Tailwind</option>
                    </select>
                    <label class="form-label fw-bold">Ringkasan Logbook Otomatis (Siap Salin ke Jurnal PKL):</label>
                    <textarea id="pklLogOutput" class="form-control font-monospace small mb-2" rows="6" readonly></textarea>
                    <div class="text-muted">Prinsip komunikasi PKL: tulis <strong>masalahnya apa &rarr; file apa yang diubah &rarr; bagaimana cara mengetesnya</strong>.</div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-list-check text-primary me-2"></i>Checklist Kesiapan Siswa Sebelum Terjun PKL</h6>
                </div>
                <div class="card-body p-4 small">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item px-0">✅ Mampu <code>git pull</code>, membuat branch kerja, dan commit rapi tanpa menimpa kerjaan rekan tim.</li>
                        <li class="list-group-item px-0">✅ Tidak panik melihat error merah — terbiasa membaca pesan error, file, dan nomor baris.</li>
                        <li class="list-group-item px-0">✅ Mengerti keamanan dasar: tidak pernah meng-upload file <code>.env</code> atau password DB ke GitHub publik.</li>
                        <li class="list-group-item px-0">✅ Memahami alur CRUD, validasi input, relasi database, dan Role Management (Level 1–5).</li>
                        <li class="list-group-item px-0">✅ Proaktif melapor blocker setelah mencoba debugging mandiri selama 20–30 menit.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    @include('belajar.kurikulum._footer')
</div>
@endsection

@push('scripts')
<script>
    const pklTemplates = {
        bugfix: `[KEGIATAN PKL HARI INI]\nTugas: Memperbaiki bug validasi form.\nLangkah Kerja:\n1. Pull update terbaru dari branch main & buat branch fix/validasi-form.\n2. Menambahkan aturan $request->validate() di Controller dan pesan @@error di Blade.\n3. Menguji input kosong & memastikan tidak terjadi Error 500 SQL.\nStatus: Selesai & siap review mentor.`,
        api: `[KEGIATAN PKL HARI INI]\nTugas: Integrasi endpoint REST JSON.\nLangkah Kerja:\n1. Memeriksa format payload JSON pada endpoint API tim backend.\n2. Menguji response HTTP 200 & 404 lalu menampilkan daftar item ke komponen UI.\n3. Menambahkan loading & empty state agar aplikasi tidak crash saat data kosong.\nStatus: Terintegrasi & diuji.`,
        ui: `[KEGIATAN PKL HARI INI]\nTugas: Slicing halaman dashboard responsif.\nLangkah Kerja:\n1. Menyusun grid 12-kolom agar tampilan rapi di layar mobile maupun desktop.\n2. Memisahkan komponen layout master agar kode mudah dirawat.\n3. Commit perubahan rapi & ajukan Pull Request ke pembimbing.\nStatus: Lolos cek tampilan.`
    };

    function generateLogbook() {
        const key = document.getElementById('pklTask').value;
        document.getElementById('pklLogOutput').value = pklTemplates[key] || '';
    }

    document.addEventListener('DOMContentLoaded', generateLogbook);
</script>
@endpush
