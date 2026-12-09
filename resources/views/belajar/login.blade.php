@extends('layouts.belajar')

@section('title', 'Masuk Akun Terpadu — Portal Belajar Laravel SMK')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-10">

            <!-- LIVE SSO CACHE CHECK BANNER (AUTO-DETECT LINTAS TAB / SESI) -->
            <div id="belajarSsoCacheBanner" class="alert alert-info border border-info-subtle shadow-sm d-none align-items-center justify-content-between gap-2 mb-3 small" role="status">
                <div class="d-flex align-items-center gap-2">
                    <span class="spinner-border spinner-border-sm text-info flex-shrink-0" aria-hidden="true"></span>
                    <span id="belajarSsoCacheText">Memeriksa cache sesi aktif terpadu...</span>
                </div>
                <span class="badge bg-info text-dark font-monospace">SSO-CACHE</span>
            </div>

            <div class="card border-0 shadow-lg overflow-hidden rounded-4">
                <div class="row g-0">

                    <!-- KIRI: IDENTITAS VS CODE EDU & ARSITEKTUR 1 AKUN TERPADU -->
                    <div class="col-lg-5 text-white p-4 p-lg-5 d-flex flex-column justify-content-between" style="background: linear-gradient(160deg, #18181b 0%, #1e1b4b 58%, #0f172a 100%);">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="badge bg-primary bg-opacity-75 font-monospace px-2 py-1">PORTAL-BELAJAR</span>
                                <span class="badge bg-success bg-opacity-75 font-monospace px-2 py-1">SSO READY</span>
                            </div>

                            <h1 class="h4 fw-bold mb-2 text-white">Masuk ke Portal Belajar RPL</h1>
                            <p class="small text-light text-opacity-75 lh-base mb-4">
                                Gunakan akun <code class="text-info">.internal</code> atau <code class="text-warning">.tefa</code> milikmu. Satu kali masuk di sini akan otomatis mengaktifkan sesi di <strong>Majastic Sentry</strong> tanpa perlu login ulang.
                            </p>

                            <div class="rounded-3 p-3 border border-secondary border-opacity-25 mb-3" style="background: rgba(255, 255, 255, 0.04);">
                                <div class="d-flex align-items-start gap-2 mb-2">
                                    <i class="bi bi-diagram-3-fill text-info mt-1"></i>
                                    <div class="small">
                                        <div class="fw-semibold text-white">Sinkronisasi Lintas Workspace</div>
                                        <div class="text-light text-opacity-75" style="font-size: 0.78rem;">
                                            Login di Portal Belajar &rarr; langsung masuk ke Papan Tugas, API Contract &amp; Obsidian Vault di Majastic Sentry.
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-start gap-2">
                                    <i class="bi bi-hdd-network-fill text-warning mt-1"></i>
                                    <div class="small">
                                        <div class="fw-semibold text-white">Pengecekan Cache Otomatis</div>
                                        <div class="text-light text-opacity-75" style="font-size: 0.78rem;">
                                            Cookie terenkripsi 30 hari &amp; pengecekan cache aktif mengenali akun kamu saat berpindah tab maupun browser dibuka kembali.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-top border-secondary border-opacity-25 small text-light text-opacity-75 d-flex align-items-center justify-content-between gap-2 flex-wrap">
                            <span class="font-monospace" style="font-size: 0.72rem;">auth/unified-session.php</span>
                            <a href="{{ route('eskul.login') }}" class="text-info text-decoration-none fw-semibold" style="font-size: 0.78rem;">
                                Mode Login Sentry &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- KANAN: FORM LOGIN PORTAL BELAJAR -->
                    <div class="col-lg-7 bg-white p-4 p-lg-5">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <span class="text-uppercase fw-bold text-primary" style="font-size: 0.7rem; letter-spacing: 1px;">Autentikasi Terpadu</span>
                                <h2 class="h5 fw-bold text-dark mb-0">Masuk dengan Akun Belajar &amp; Ekskul</h2>
                            </div>
                            <span class="badge rounded-pill text-bg-light border text-secondary font-monospace d-none d-sm-inline-block">
                                1 Akun &bull; 2 Studio
                            </span>
                        </div>

                        @if(session('belajar_sso_error'))
                            <div class="alert alert-warning border-0 shadow-xs small py-2.5 mb-3" role="alert">
                                <i class="bi bi-lock-fill me-1"></i>{{ session('belajar_sso_error') }}
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="alert alert-danger border-0 shadow-xs small py-2.5 mb-3" role="alert">
                                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Autentikasi Gagal</div>
                                <ul class="mb-0 ps-3">
                                    @foreach($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('belajar.login.process') }}" method="POST" class="mt-3">
                            @csrf
                            @if(!empty($redirectTarget))
                                <input type="hidden" name="redirect" value="{{ $redirectTarget }}">
                            @endif

                            <div class="mb-3">
                                <label for="belajarEmailInput" class="form-label small fw-semibold text-dark">
                                    Email Akun Terdaftar
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-secondary"><i class="bi bi-envelope-at"></i></span>
                                    <input
                                        type="email"
                                        id="belajarEmailInput"
                                        name="email"
                                        value="{{ old('email') }}"
                                        placeholder="nama@majastic.tefa atau nama@majastic.internal"
                                        class="form-control font-monospace small"
                                        required
                                        autofocus
                                    >
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label for="belajarPasswordInput" class="form-label small fw-semibold text-dark mb-0">
                                        Password
                                    </label>
                                    <button
                                        type="button"
                                        id="belajarTogglePwdBtn"
                                        onclick="toggleBelajarPassword()"
                                        class="btn btn-link btn-sm p-0 text-decoration-none text-secondary fw-semibold"
                                        style="font-size: 0.78rem;"
                                    >
                                        <i class="bi bi-eye me-1"></i>Tampilkan
                                    </button>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-secondary"><i class="bi bi-shield-lock"></i></span>
                                    <input
                                        type="password"
                                        id="belajarPasswordInput"
                                        name="password"
                                        placeholder="Masukkan password akun kamu"
                                        class="form-control font-monospace small"
                                        required
                                    >
                                </div>
                            </div>

                            <div class="row g-2 align-items-center mb-3">
                                <div class="col-12 col-sm-7">
                                    <input type="hidden" name="remember" value="0">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="remember" value="1" id="belajarRememberCheck" checked>
                                        <label class="form-check-label small text-secondary" for="belajarRememberCheck">
                                            Simpan cache sesi 30 hari (auto-login lintas studio)
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12 col-sm-5">
                                    <select name="destination" class="form-select form-select-sm text-secondary fw-semibold" aria-label="Tujuan setelah login">
                                        <option value="belajar" @selected(old('destination', 'belajar') === 'belajar')>Masuk ke Portal Belajar</option>
                                        <option value="sentry" @selected(old('destination') === 'sentry')>Langsung ke Majastic Sentry</option>
                                    </select>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary fw-semibold py-2 shadow-sm">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Masuk &amp; Aktifkan Sesi Terpadu
                                </button>
                            </div>
                        </form>

                        <div class="mt-4 pt-3 border-top d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 small text-secondary">
                            <span style="font-size: 0.76rem;">
                                Akun dibuat oleh Mentor (<code class="text-dark">.internal</code>) tanpa registrasi publik.
                            </span>
                            <a href="{{ route('eskul.login') }}" class="text-decoration-none fw-semibold text-nowrap">
                                Masuk via Majastic Sentry &rarr;
                            </a>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

@push('scripts')
<script>
    function toggleBelajarPassword() {
        const input = document.getElementById('belajarPasswordInput');
        const btn = document.getElementById('belajarTogglePwdBtn');
        if (!input || !btn) return;
        const hidden = input.type === 'password';
        input.type = hidden ? 'text' : 'password';
        btn.innerHTML = hidden
            ? '<i class="bi bi-eye-slash me-1"></i>Sembunyikan'
            : '<i class="bi bi-eye me-1"></i>Tampilkan';
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!window.MajasticSSOCache) return;
        const banner = document.getElementById('belajarSsoCacheBanner');
        const text = document.getElementById('belajarSsoCacheText');

        window.MajasticSSOCache.probeActiveSession(
            'belajar',
            @json($redirectTarget ?? null),
            function (data, fromLocalHint) {
                if (!banner || !text) return;
                banner.classList.remove('d-none');
                banner.classList.add('d-flex');
                if (fromLocalHint) {
                    text.innerHTML = 'Cache sesi lokal terdeteksi (<strong>' + (data.email || '') + '</strong>) — memverifikasi ke server...';
                } else {
                    text.innerHTML = 'Sesi aktif terverifikasi sebagai <strong>' + (data.name || '') + '</strong> (<code>' + (data.email || '') + '</code>) — mengalihkan otomatis...';
                }
            },
            function () {
                if (banner) {
                    banner.classList.add('d-none');
                    banner.classList.remove('d-flex');
                }
            }
        );
    });
</script>
@endpush
@endsection
