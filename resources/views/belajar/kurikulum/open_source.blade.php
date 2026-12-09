@extends('layouts.belajar')

@section('title', $module['title'] . ' — Portal Belajar RPL')

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum._header')

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-file-earmark-text-fill text-primary me-2"></i>Pembanding Lisensi Open Source Interaktif</h6>
                </div>
                <div class="card-body p-4">
                    <p class="small text-muted">Pilih jenis lisensi di bawah untuk memahami aturan pakai di industri (tanpa menyentuh konfigurasi DNS/Server):</p>
                    <div class="btn-group w-100 mb-3" role="group">
                        <button type="button" class="btn btn-outline-primary active fw-semibold" onclick="showLicense('mit', this)">MIT License</button>
                        <button type="button" class="btn btn-outline-primary fw-semibold" onclick="showLicense('apache', this)">Apache 2.0</button>
                        <button type="button" class="btn btn-outline-primary fw-semibold" onclick="showLicense('gpl', this)">GNU GPLv3</button>
                    </div>
                    <div id="licenseBox" class="p-3 rounded-3 bg-light border small">
                        <div class="fw-bold text-primary fs-6 mb-1">MIT License (Paling Bebas / Permisif)</div>
                        <p class="mb-2">Contoh nyata: <strong>Laravel, Bootstrap, Vue, Tailwind</strong>.</p>
                        <ul class="mb-0 ps-3">
                            <li>Boleh dipakai gratis untuk proyek sekolah maupun komersial (dijual).</li>
                            <li>Kode modifikasi boleh dijadikan tertutup (*closed-source*).</li>
                            <li>Syarat utama: cantumkan hak cipta asli pada lisensi proyek.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-dark text-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-terminal me-2 text-warning"></i>Simulator CLI &amp; Ekosistem Tooling Developer</h6>
                    <span class="badge bg-secondary">Non-Server CLI</span>
                </div>
                <div class="card-body p-4 bg-dark text-light rounded-bottom-4">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <button type="button" class="btn btn-sm btn-outline-info font-monospace" onclick="runOsCmd('git --version')">git --version</button>
                        <button type="button" class="btn btn-sm btn-outline-info font-monospace" onclick="runOsCmd('php -v')">php -v</button>
                        <button type="button" class="btn btn-sm btn-outline-info font-monospace" onclick="runOsCmd('composer -V')">composer -V</button>
                        <button type="button" class="btn btn-sm btn-outline-info font-monospace" onclick="runOsCmd('npm -v')">npm -v</button>
                    </div>
                    <pre id="osCliOutput" class="bg-black text-success p-3 rounded-3 font-monospace small mb-0" style="min-height: 155px;">$ # Klik salah satu perintah open source CLI di atas untuk melihat perannya...</pre>
                </div>
            </div>
        </div>
    </div>

    @include('belajar.kurikulum._footer')
</div>
@endsection

@push('scripts')
<script>
    const licenses = {
        mit: {
            title: 'MIT License (Paling Bebas / Permisif)',
            examples: 'Laravel, Bootstrap, Vue, Tailwind CSS',
            points: [
                'Boleh dipakai gratis untuk proyek pribadi maupun komersial.',
                'Boleh memodifikasi kode dan menjual produknya tanpa wajib membuka source code.',
                'Wajib menyertakan teks copyright dan lisensi MIT asli.'
            ]
        },
        apache: {
            title: 'Apache License 2.0 (Permisif + Perlindungan Paten)',
            examples: 'Flutter SDK, Android AOSP, Kubernetes',
            points: [
                'Sangat ramah industri & enterprise karena menyertakan hak paten kontributor.',
                'Boleh dipakai secara komersial dan dimodifikasi secara tertutup.',
                'Harus mencatat perubahan signifikan jika file asli dimodifikasi.'
            ]
        },
        gpl: {
            title: 'GNU GPLv3 (Copyleft Ketat)',
            examples: 'WordPress Core, Linux Kernel, Git',
            points: [
                'Software turunan yang didistribusikan ulang WAJIB tetap bersifat open source (lisensi GPL juga).',
                'Mencegah kode komunitas dikunci menjadi software tertutup berbayar.',
                'Plugin & tema WordPress secara ekosistem mengikuti semangat GPL.'
            ]
        }
    };

    function showLicense(key, btn) {
        btn.parentElement.querySelectorAll('button').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const d = licenses[key];
        document.getElementById('licenseBox').innerHTML = `
            <div class="fw-bold text-primary fs-6 mb-1">${d.title}</div>
            <p class="mb-2">Contoh nyata: <strong>${d.examples}</strong>.</p>
            <ul class="mb-0 ps-3">${d.points.map(p => `<li>${p}</li>`).join('')}</ul>
        `;
    }

    const cliOutputs = {
        'git --version': '$ git --version\ngit version 2.47.0\n\n[Fungsi] Software open source kontrol versi kode sumber.\nDigunakan di Level 1 Step #5 dan proyek kolaborasi tim.',
        'php -v': '$ php -v\nPHP 8.5.x (cli)\n\n[Fungsi] Mesin eksekusi bahasa PHP sisi server (open source).\nMenjalankan skrip PHP native maupun framework Laravel.',
        'composer -V': '$ composer -V\nComposer version 2.8.x\n\n[Fungsi] Package manager resmi PHP.\nMengunduh pustaka komunitas dari Packagist (vendor/).',
        'npm -v': '$ npm -v\n10.9.x\n\n[Fungsi] Package manager Node.js.\nMengelola bundler frontend seperti Vite & Tailwind CSS.'
    };

    function runOsCmd(cmd) {
        document.getElementById('osCliOutput').textContent = cliOutputs[cmd] || '';
    }
</script>
@endpush
