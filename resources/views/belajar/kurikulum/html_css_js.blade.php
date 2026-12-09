@extends('layouts.belajar')

@section('title', $module['title'] . ' — Portal Belajar RPL')

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum._header')

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-code-slash text-primary me-2"></i>Editor Mini HTML + CSS + JavaScript</h6>
                    <button type="button" class="btn btn-sm btn-primary fw-bold" onclick="renderHtmlSandbox()">
                        <i class="bi bi-play-fill"></i> Terapkan Kode
                    </button>
                </div>
                <div class="card-body p-3">
                    <label class="form-label small fw-bold">1. Struktur HTML + Tombol Aksi JS:</label>
                    <textarea id="htmlInput" class="form-control font-monospace small mb-3" rows="5"><div class="kartu">
  <h4>Kartu Produk SMK</h4>
  <p id="statusPromo">Harga: Rp 25.000</p>
  <button onclick="aktifkanPromo()">Klik Promo JS</button>
</div></textarea>

                    <label class="form-label small fw-bold">2. Aturan Styling CSS (Atur Padding &amp; Warna):</label>
                    <div class="row g-2 align-items-center mb-2 small">
                        <div class="col-6">
                            Padding: <strong id="padVal">18px</strong>
                            <input type="range" id="cssPad" class="form-range" min="6" max="36" value="18" oninput="renderHtmlSandbox()">
                        </div>
                        <div class="col-6">
                            Radius Sudut: <strong id="radVal">12px</strong>
                            <input type="range" id="cssRad" class="form-range" min="0" max="28" value="12" oninput="renderHtmlSandbox()">
                        </div>
                    </div>
                    <textarea id="cssInput" class="form-control font-monospace small" rows="3">.kartu { background: #eff6ff; border: 2px solid #2563eb; color: #1e3a8a; }
.kartu button { background: #2563eb; color: #fff; border: 0; padding: 6px 12px; border-radius: 6px; cursor: pointer; }</textarea>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-light py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-window text-success me-2"></i>Hasil Render Browser (Live DOM &amp; Box Model)</h6>
                </div>
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <style id="dynamicPreviewStyle"></style>
                    <div id="htmlPreviewArea" class="p-4 border rounded-3 bg-white"></div>

                    <div class="alert alert-info border-0 small mt-3 mb-0">
                        <strong>Peran 3 Pilar Web:</strong>
                        <ul class="mb-0 ps-3 mt-1">
                            <li><strong>HTML:</strong> Kerangka elemen (judul, paragraf, tombol).</li>
                            <li><strong>CSS:</strong> Tata letak, warna, Box Model (margin/padding/border).</li>
                            <li><strong>JavaScript:</strong> Logika interaksi di browser (<code>onclick</code> mengubah teks DOM secara langsung).</li>
                        </ul>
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
    function renderHtmlSandbox() {
        const pad = document.getElementById('cssPad').value;
        const rad = document.getElementById('cssRad').value;
        document.getElementById('padVal').textContent = pad + 'px';
        document.getElementById('radVal').textContent = rad + 'px';

        const extraCss = `#htmlPreviewArea .kartu { padding: ${pad}px; border-radius: ${rad}px; transition: all 0.2s ease; }\n`;
        document.getElementById('dynamicPreviewStyle').textContent = extraCss + document.getElementById('cssInput').value;
        document.getElementById('htmlPreviewArea').innerHTML = document.getElementById('htmlInput').value;
    }

    function aktifkanPromo() {
        const el = document.querySelector('#htmlPreviewArea #statusPromo');
        if (el) {
            el.innerHTML = '<strong style="color:#15803d;">DISKON 50%! Hanya Rp 12.500 (Diubah JS!)</strong>';
        }
    }

    document.addEventListener('DOMContentLoaded', renderHtmlSandbox);
</script>
@endpush
