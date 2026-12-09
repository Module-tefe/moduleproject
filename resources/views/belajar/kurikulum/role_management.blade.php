@extends('layouts.belajar')

@section('title', $module['title'] . ' — Portal Belajar RPL')

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum._header')

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-person-lock text-danger me-2"></i>Simulator Role Middleware &amp; Otorisasi Route</h6>
                </div>
                <div class="card-body p-4">
                    <div class="row g-2 mb-3 small">
                        <div class="col-6">
                            <label class="form-label fw-bold">1. Pilih Role User Login:</label>
                            <select id="rbacRole" class="form-select form-select-sm" onchange="testRbacGate()">
                                <option value="admin">admin (Administrator)</option>
                                <option value="petugas">petugas (Staf Operator)</option>
                                <option value="siswa" selected>siswa (User Biasa)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">2. Route Tujuan:</label>
                            <select id="rbacRoute" class="form-select form-select-sm" onchange="testRbacGate()">
                                <option value="admin">/admin/kelola-user [role:admin]</option>
                                <option value="petugas">/operator/laporan [role:admin,petugas]</option>
                                <option value="all">/dashboard [auth]</option>
                            </select>
                        </div>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mb-3 small">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-dark">Langkah 1: Middleware auth</span>
                            <span class="badge bg-success">Lolos (Sudah Login)</span>
                        </div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-primary">Langkah 2: CheckRoleMiddleware</span>
                            <span id="rbacGateBadge" class="badge bg-secondary">-</span>
                        </div>
                        <div id="rbacTraceMsg" class="mt-2 pt-2 border-top fw-semibold"></div>
                    </div>

                    <div class="small text-muted">
                        Menu di Blade juga disembunyikan otomatis memakai <code>&#64;if(in_array(auth()-&gt;user()-&gt;role, ['admin']))</code>, namun proteksi <strong>Middleware di Route/Controller</strong> tetap wajib agar URL tidak bisa ditembak langsung!
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-code-slash text-primary me-2"></i>Implementasi Nyata Role Management di Laravel</h6>
                </div>
                <div class="card-body p-4">
                    <div class="code-box p-3 small mb-3">
                        <span class="token-comment">// 1. Migration users: tambah kolom role</span><br>
                        <span class="token-var">$table</span>-&gt;string(<span class="token-string">'role'</span>)-&gt;default(<span class="token-string">'siswa'</span>);<br><br>
                        <span class="token-comment">// 2. CheckRoleMiddleware.php</span><br>
                        <span class="token-keyword">public function</span> handle(<span class="token-var">$request</span>, Closure <span class="token-var">$next</span>, string ...<span class="token-var">$roles</span>) {<br>
                        &nbsp;&nbsp;<span class="token-keyword">if</span> (! in_array(<span class="token-var">$request</span>-&gt;user()?-&gt;role, <span class="token-var">$roles</span>, <span class="token-keyword">true</span>)) {<br>
                        &nbsp;&nbsp;&nbsp;&nbsp;abort(403, <span class="token-string">'Akses ditolak untuk role Anda.'</span>);<br>
                        &nbsp;&nbsp;}<br>
                        &nbsp;&nbsp;<span class="token-keyword">return</span> <span class="token-var">$next</span>(<span class="token-var">$request</span>);<br>
                        }<br><br>
                        <span class="token-comment">// 3. routes/web.php</span><br>
                        Route::middleware([<span class="token-string">'auth'</span>, <span class="token-string">'role:admin,petugas'</span>])-&gt;group(...);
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
    function testRbacGate() {
        const role = document.getElementById('rbacRole').value;
        const target = document.getElementById('rbacRoute').value;
        const badge = document.getElementById('rbacGateBadge');
        const msg = document.getElementById('rbacTraceMsg');

        const allowed = target === 'all' ||
            (target === 'admin' && role === 'admin') ||
            (target === 'petugas' && (role === 'admin' || role === 'petugas'));

        if (allowed) {
            badge.className = 'badge bg-success';
            badge.textContent = 'HTTP 200 OK (Diizinkan)';
            msg.className = 'mt-2 pt-2 border-top fw-semibold text-success';
            msg.textContent = `✓ Role "${role}" diizinkan masuk ke route target -> Controller dieksekusi.`;
        } else {
            badge.className = 'badge bg-danger';
            badge.textContent = 'HTTP 403 Forbidden';
            msg.className = 'mt-2 pt-2 border-top fw-semibold text-danger';
            msg.textContent = `✕ Ditolak! Middleware mencegat role "${role}" sebelum menyentuh Controller.`;
        }
    }

    document.addEventListener('DOMContentLoaded', testRbacGate);
</script>
@endpush
