@extends('layouts.belajar')

@section('title', $module['title'] . ' — Portal Belajar RPL')

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum._header')

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-layout-three-columns text-primary me-2"></i>Simulator Grid 12-Kolom Bootstrap</h6>
                </div>
                <div class="card-body p-4">
                    <p class="small text-muted">Bootstrap membagi baris (<code>.row</code>) menjadi <strong>12 kolom</strong>. Pilih pembagian kolom di bawah ini:</p>
                    <div class="btn-group w-100 mb-3" role="group">
                        <button type="button" class="btn btn-sm btn-outline-primary active" onclick="setBsGrid([4,4,4], this)">3 Kolom (4+4+4)</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="setBsGrid([8,4], this)">Konten + Sidebar (8+4)</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="setBsGrid([6,6], this)">2 Kolom Sejajar (6+6)</button>
                    </div>
                    <div id="bsGridDemo" class="row g-2 p-2 bg-light rounded-3 border mb-3"></div>
                    <pre id="bsGridCode" class="code-box p-3 small mb-0"></pre>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-palette-fill text-danger me-2"></i>Live Component Builder &amp; Jembatan Blade</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-2 mb-3 small">
                        <div class="col-6">
                            <label class="form-label fw-bold">Warna Tema:</label>
                            <select id="bsTheme" class="form-select form-select-sm" onchange="updateBsCard()">
                                <option value="primary">primary (Biru)</option>
                                <option value="success">success (Hijau)</option>
                                <option value="warning">warning (Kuning)</option>
                                <option value="danger">danger (Merah)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">Teks Judul Card:</label>
                            <input type="text" id="bsTitle" class="form-control form-control-sm" value="Pengumuman Eskul" oninput="updateBsCard()">
                        </div>
                    </div>

                    <div id="bsCardPreview" class="mb-3"></div>
                    <div class="d-flex justify-content-between align-items-center bg-light border rounded-3 p-2 small">
                        <span>Bootstrap inilah bahan dasar <strong>Template Statis</strong> Modul 3!</span>
                        <a href="{{ route('template.index') }}" target="_blank" class="btn btn-xs btn-outline-dark btn-sm py-0">Lihat Template Statis</a>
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
    function setBsGrid(cols, btn) {
        btn.parentElement.querySelectorAll('button').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const container = document.getElementById('bsGridDemo');
        container.innerHTML = cols.map((c, idx) => `
            <div class="col-${c}">
                <div class="p-3 bg-primary text-white rounded-3 text-center fw-bold small">.col-md-${c}<br><span class="opacity-75 fw-normal">Box ${idx + 1}</span></div>
            </div>
        `).join('');

        const code = `<div class="row g-2">\n` + cols.map(c => `  <div class="col-md-${c}">...</div>`).join('\n') + `\n</div>`;
        document.getElementById('bsGridCode').textContent = code;
    }

    function updateBsCard() {
        const theme = document.getElementById('bsTheme').value;
        const title = document.getElementById('bsTitle').value || 'Judul Card';
        document.getElementById('bsCardPreview').innerHTML = `
            <div class="card border-${theme} shadow-sm">
                <div class="card-header bg-${theme} ${theme === 'warning' ? 'text-dark' : 'text-white'} fw-bold small">
                    ${title}
                </div>
                <div class="card-body small">
                    Komponen jadi tanpa menulis CSS manual — cukup pakai class <code>card</code>, <code>badge</code>, dan <code>btn-${theme}</code>.
                    <div class="mt-2"><button type="button" class="btn btn-${theme} btn-sm">Tombol Aksi</button></div>
                </div>
            </div>
        `;
    }

    document.addEventListener('DOMContentLoaded', () => {
        setBsGrid([4,4,4], document.querySelector('.btn-group button'));
        updateBsCard();
    });
</script>
@endpush
