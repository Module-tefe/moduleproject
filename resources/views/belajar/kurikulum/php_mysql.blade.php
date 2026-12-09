@extends('layouts.belajar')

@section('title', $module['title'] . ' — Portal Belajar RPL')

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum._header')

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-shield-exclamation text-danger me-2"></i>Simulator Koneksi PHP + MySQL (Raw Query vs PDO Prepared)</h6>
                </div>
                <div class="card-body p-4">
                    <label class="form-label small fw-bold">Masukkan Input Pencarian / Login Email Siswa:</label>
                    <div class="input-group input-group-sm mb-3">
                        <input type="text" id="pdoInput" class="form-control font-monospace" value="' OR '1'='1">
                        <button type="button" class="btn btn-outline-danger fw-bold" onclick="simulatePdo(false)">Cara Lama (Bahaya)</button>
                        <button type="button" class="btn btn-success fw-bold" onclick="simulatePdo(true)">PDO Prepared (Aman)</button>
                    </div>

                    <div id="pdoCodeCompare" class="code-box p-3 small mb-3"></div>
                    <div id="pdoResultBox" class="alert alert-secondary small mb-0">
                        Klik salah satu mode eksekusi di atas untuk melihat bagaimana MySQL memproses input user!
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-code-square text-primary me-2"></i>Pola Standar PDO Native Sebelum Masuk Laravel</h6>
                </div>
                <div class="card-body p-4">
                    <div class="code-box p-3 small mb-3">
                        <span class="token-comment">// 1. Koneksi PHP Native ke MySQL</span><br>
                        <span class="token-var">$pdo</span> = <span class="token-keyword">new</span> <span class="token-class">PDO</span>(<span class="token-string">'mysql:host=localhost;dbname=eskul'</span>, <span class="token-string">'root'</span>, <span class="token-string">''</span>);<br><br>
                        <span class="token-comment">// 2. Prepared Statement (Mencegah SQL Injection)</span><br>
                        <span class="token-var">$stmt</span> = <span class="token-var">$pdo</span>-&gt;prepare(<span class="token-string">'SELECT * FROM siswa WHERE email = ?'</span>);<br>
                        <span class="token-var">$stmt</span>-&gt;execute([<span class="token-var">$_POST</span>[<span class="token-string">'email'</span>]]);<br>
                        <span class="token-var">$data</span> = <span class="token-var">$stmt</span>-&gt;fetchAll(<span class="token-class">PDO</span>::FETCH_ASSOC);
                    </div>
                    <div class="alert alert-info border-0 small mb-0">
                        <strong>Jembatan ke Laravel:</strong> Di PHP Native Anda menulis <code>$pdo-&gt;prepare()</code> berulang kali untuk setiap fitur. Di Laravel nanti, Eloquent melakukan <em>PDO Prepared Statement</em> ini secara otomatis di balik layar!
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
    function simulatePdo(isSafe) {
        const val = document.getElementById('pdoInput').value;
        const codeEl = document.getElementById('pdoCodeCompare');
        const resEl = document.getElementById('pdoResultBox');

        if (!isSafe) {
            codeEl.innerHTML = `<span class="text-danger">// BAHAYA: String digabung langsung!</span><br>$sql = "SELECT * FROM users WHERE email = '${val}'";`;
            resEl.className = 'alert alert-danger small mb-0';
            resEl.innerHTML = `<strong>BOBOL (SQL Injection)!</strong> Jika input berisi <code>' OR '1'='1</code>, query berubah menjadi kondisi yang selalu TRUE sehingga seluruh data user terbongkar!`;
        } else {
            codeEl.innerHTML = `<span class="text-success">// AMAN: Placeholder (?) dipisah dari SQL syntax</span><br>$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");<br>$stmt->execute(["${val}"]);`;
            resEl.className = 'alert alert-success small mb-0';
            resEl.innerHTML = `<strong>AMAN!</strong> Database memperlakukan <code>${val}</code> murni sebagai teks nilai biasa, bukan perintah SQL. Serangan SQL Injection langsung gagal.`;
        }
    }

    document.addEventListener('DOMContentLoaded', () => simulatePdo(true));
</script>
@endpush
