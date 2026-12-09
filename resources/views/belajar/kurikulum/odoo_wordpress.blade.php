@extends('layouts.belajar')

@section('title', $module['title'] . ' — Portal Belajar RPL')

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum._header')

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-compass-fill text-warning me-2"></i>Kapan Pakai WordPress, Odoo, atau Custom Laravel?</h6>
                </div>
                <div class="card-body p-4">
                    <div class="btn-group w-100 mb-3" role="group">
                        <button type="button" class="btn btn-sm btn-outline-primary active fw-semibold" onclick="showPlatform('wp', this)">WordPress (CMS)</button>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="showPlatform('odoo', this)">Odoo (ERP)</button>
                        <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="showPlatform('laravel', this)">Custom Laravel</button>
                    </div>
                    <div id="platformDetail" class="p-3 bg-light border rounded-3 small"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-puzzle-fill text-primary me-2"></i>Anatomi Pengembangan Modul Plugin / Addons</h6>
                </div>
                <div class="card-body p-4 small">
                    <div class="mb-3">
                        <div class="fw-bold text-primary mb-1">1. WordPress (PHP — Hook <code>add_action</code> &amp; <code>add_filter</code>)</div>
                        <div class="code-box p-2 font-monospace">
                            &lt;?php<br>
                            /* Plugin Name: Pengumuman Sekolah */<br>
                            add_action(<span class="token-string">'wp_footer'</span>, function() {<br>
                            &nbsp;&nbsp;echo <span class="token-string">'&lt;div&gt;Portal Resmi SMK&lt;/div&gt;'</span>;<br>
                            });
                        </div>
                    </div>
                    <div>
                        <div class="fw-bold text-success mb-1">2. Odoo ERP (Python Model + XML View)</div>
                        <div class="code-box p-2 font-monospace">
                            <span class="token-keyword">class</span> <span class="token-class">SekolahSiswa</span>(models.Model):<br>
                            &nbsp;&nbsp;_name = <span class="token-string">'sekolah.siswa'</span><br>
                            &nbsp;&nbsp;name = fields.Char(string=<span class="token-string">'Nama'</span>, required=True)
                        </div>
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
    const platforms = {
        wp: {
            title: 'WordPress — CMS Publikasi & Toko Cepat',
            stack: 'PHP + MySQL (Tema & Plugin Hook)',
            when: 'Website profil perusahaan/sekolah, blog berita, landing page produk, atau WooCommerce dengan waktu rilis cepat.',
            notes: ['Kelola konten lewat wp-admin tanpa coding ulang CRUD.', 'Kustomisasi lewat Child Theme & Custom Plugin (Hooks).', 'Wajib rutin update plugin demi keamanan.']
        },
        odoo: {
            title: 'Odoo — ERP Bisnis Terintegrasi',
            stack: 'Python + PostgreSQL + XML Views',
            when: 'Sistem internal perusahaan: Akuntansi, Gudang/Inventory, HRD/Absensi, Point of Sale (POS), dan Purchasing.',
            notes: ['Puluhan modul siap pakai saling terhubung ke 1 database.', 'Kustomisasi dilakukan dengan membuat Custom Addons (inherit Model & XML view).']
        },
        laravel: {
            title: 'Laravel — Aplikasi Bisnis Custom Penuh',
            stack: 'PHP MVC + Eloquent + Blade / API',
            when: 'Ketika alur bisnis unik tidak cocok dipaksa ke template CMS/ERP, butuh kontrol penuh arsitektur, API mobile, & performa tinggi.',
            notes: ['Bebas mendesain database, RBAC, hingga API untuk Flutter.', 'Standar utama proyek portofolio UKK RPL & tim developer.']
        }
    };

    function showPlatform(key, btn) {
        btn.parentElement.querySelectorAll('button').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const p = platforms[key];
        document.getElementById('platformDetail').innerHTML = `
            <div class="fw-bold text-dark fs-6 mb-1">${p.title}</div>
            <div class="badge bg-primary mb-2">${p.stack}</div>
            <p class="mb-2"><strong>Cocok digunakan saat:</strong> ${p.when}</p>
            <ul class="mb-0 ps-3">${p.notes.map(n => `<li>${n}</li>`).join('')}</ul>
        `;
    }

    document.addEventListener('DOMContentLoaded', () => showPlatform('wp', document.querySelector('.btn-group button')));
</script>
@endpush
