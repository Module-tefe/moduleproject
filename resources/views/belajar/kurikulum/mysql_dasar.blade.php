@extends('layouts.belajar')

@section('title', $module['title'] . ' — Portal Belajar RPL')

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum._header')

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-diagram-2 text-success me-2"></i>Skema Relasi Tabel (PK &amp; FK)</h6>
                </div>
                <div class="card-body p-4 small">
                    <div class="p-3 bg-light border rounded-3 mb-3">
                        <div class="fw-bold text-primary mb-1">Tabel: <code>kelas</code> (Master)</div>
                        <div class="font-monospace">🔑 id (PK) &bull; nama_kelas &bull; wali_kelas</div>
                    </div>
                    <div class="text-center text-success fw-bold mb-2">1 Kelas &rarr; Banyak Siswa (1 : N via <code>kelas_id</code>)</div>
                    <div class="p-3 bg-light border rounded-3 mb-3">
                        <div class="fw-bold text-success mb-1">Tabel: <code>siswa</code></div>
                        <div class="font-monospace">🔑 id (PK) &bull; 🔗 kelas_id (FK) &bull; nama &bull; nilai</div>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-sm btn-outline-success text-start font-monospace" onclick="runSqlPreset('all')">
                            SELECT * FROM siswa;
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success text-start font-monospace" onclick="runSqlPreset('high')">
                            SELECT nama, nilai FROM siswa WHERE nilai &gt;= 85;
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success text-start font-monospace" onclick="runSqlPreset('join')">
                            SELECT siswa.nama, kelas.nama_kelas FROM siswa JOIN kelas ON siswa.kelas_id = kelas.id;
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-database-fill text-warning me-2"></i>Hasil Eksekusi Query MySQL</h6>
                    <span class="badge bg-success">MySQL / InnoDB</span>
                </div>
                <div class="card-body p-4">
                    <div id="sqlQueryBar" class="p-2 bg-dark text-info rounded-3 font-monospace small mb-3">
                        SELECT * FROM siswa;
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped table-bordered small mb-2">
                            <thead id="sqlThead" class="table-dark"></thead>
                            <tbody id="sqlTbody"></tbody>
                        </table>
                    </div>
                    <div id="sqlExplain" class="alert alert-light border small mb-0"></div>
                </div>
            </div>
        </div>
    </div>

    @include('belajar.kurikulum._footer')
</div>
@endsection

@push('scripts')
<script>
    const dbRows = [
        { id: 1, nama: 'Hanan', kelas_id: 1, kelas: '11 RPL 1', nilai: 90 },
        { id: 2, nama: 'Fardan', kelas_id: 1, kelas: '11 RPL 1', nilai: 78 },
        { id: 3, nama: 'Algifari', kelas_id: 2, kelas: '11 RPL 2', nilai: 88 },
        { id: 4, nama: 'Nova', kelas_id: 2, kelas: '11 RPL 2', nilai: 72 },
    ];

    function runSqlPreset(mode) {
        let sql = '', cols = [], rows = [], note = '';
        if (mode === 'all') {
            sql = 'SELECT * FROM siswa;';
            cols = ['id', 'kelas_id', 'nama', 'nilai'];
            rows = dbRows.map(r => [r.id, r.kelas_id, r.nama, r.nilai]);
            note = 'Mengambil seluruh kolom (*) dan seluruh baris dari tabel siswa.';
        } else if (mode === 'high') {
            sql = 'SELECT nama, nilai FROM siswa WHERE nilai >= 85 ORDER BY nilai DESC;';
            cols = ['nama', 'nilai'];
            rows = dbRows.filter(r => r.nilai >= 85).sort((a, b) => b.nilai - a.nilai).map(r => [r.nama, r.nilai]);
            note = 'Klausa WHERE menyaring baris di level database sehingga PHP tidak terbebani data berlebih.';
        } else {
            sql = 'SELECT siswa.nama, kelas.nama_kelas, siswa.nilai FROM siswa JOIN kelas ON siswa.kelas_id = kelas.id;';
            cols = ['nama', 'nama_kelas', 'nilai'];
            rows = dbRows.map(r => [r.nama, r.kelas, r.nilai]);
            note = 'INNER JOIN menggabungkan tabel siswa dan kelas melalui Foreign Key (kelas_id = kelas.id).';
        }

        document.getElementById('sqlQueryBar').textContent = sql;
        document.getElementById('sqlThead').innerHTML = '<tr>' + cols.map(c => `<th>${c}</th>`).join('') + '</tr>';
        document.getElementById('sqlTbody').innerHTML = rows.map(r => '<tr>' + r.map(v => `<td>${v}</td>`).join('') + '</tr>').join('');
        document.getElementById('sqlExplain').textContent = note;
    }

    document.addEventListener('DOMContentLoaded', () => runSqlPreset('all'));
</script>
@endpush
