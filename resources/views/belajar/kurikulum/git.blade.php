@extends('layouts.belajar')

@section('title', $module['title'] . ' — Portal Belajar RPL')

@push('styles')
<style>
    .git-node { width: 42px; height: 42px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.78rem; transition: all 0.25s ease; }
</style>
@endpush

@section('content')
<div class="container py-4">
    @include('belajar.kurikulum._header')

    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-terminal-fill text-dark me-2"></i>Panel Perintah Git</h6>
                </div>
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <p class="small text-muted">Klik tombol perintah berurutan untuk menyimulasikan alur kerja Git tim modern:</p>
                        <div class="d-grid gap-2 mb-3">
                            <button type="button" class="btn btn-outline-dark btn-sm text-start font-monospace" onclick="gitStep('commit-main')">
                                1. git add . && git commit -m "setup awal"
                            </button>
                            <button type="button" class="btn btn-outline-primary btn-sm text-start font-monospace" onclick="gitStep('branch')">
                                2. git checkout -b fitur-login
                            </button>
                            <button type="button" class="btn btn-outline-primary btn-sm text-start font-monospace" onclick="gitStep('commit-feat')">
                                3. git commit -m "buat form login"
                            </button>
                            <button type="button" class="btn btn-outline-success btn-sm text-start font-monospace" onclick="gitStep('merge')">
                                4. git checkout main && git merge fitur-login
                            </button>
                            <button type="button" class="btn btn-light btn-sm text-muted border" onclick="gitStep('reset')">
                                Reset Simulasi
                            </button>
                        </div>
                    </div>
                    <div id="gitConsole" class="bg-dark text-success p-3 rounded-3 font-monospace small" style="min-height: 110px;">
                        $ git status -> On branch main (C1 ready)
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="bi bi-diagram-3-fill text-primary me-2"></i>Visualisasi Graf Commit &amp; Branch</h6>
                    <span id="activeBranchBadge" class="badge bg-dark font-monospace">HEAD &rarr; main</span>
                </div>
                <div class="card-body p-4">
                    <div class="p-3 bg-light rounded-4 border mb-3">
                        <div class="mb-3">
                            <div class="small fw-bold text-dark mb-2 font-monospace">Branch: main</div>
                            <div id="mainTrack" class="d-flex align-items-center gap-2 flex-wrap">
                                <div class="git-node bg-dark text-white shadow-sm">C1</div>
                            </div>
                        </div>
                        <div id="featTrackWrap" class="d-none pt-2 border-top">
                            <div class="small fw-bold text-primary mb-2 font-monospace">Branch: fitur-login</div>
                            <div id="featTrack" class="d-flex align-items-center gap-2 flex-wrap"></div>
                        </div>
                    </div>
                    <div class="alert alert-warning border-0 small mb-0">
                        <strong>Aturan Emas Eskul &amp; Industri:</strong> Jangan ngoding fitur baru langsung di branch <code>main</code>. Selalu buat branch terpisah, commit berkala dengan pesan jelas, lalu gabungkan lewat Pull Request!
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
    let gitState = { branch: 'main', mainCount: 1, featCreated: false, featCount: 0, merged: false };

    function renderGitGraph(logMsg) {
        const mainTrack = document.getElementById('mainTrack');
        const featWrap = document.getElementById('featTrackWrap');
        const featTrack = document.getElementById('featTrack');
        document.getElementById('activeBranchBadge').textContent = `HEAD → ${gitState.branch}`;
        document.getElementById('gitConsole').textContent = logMsg;

        let mainHtml = '';
        for (let i = 1; i <= gitState.mainCount; i++) {
            mainHtml += (i > 1 ? '<span class="text-muted fw-bold">&rarr;</span>' : '') +
                `<div class="git-node ${i === gitState.mainCount && gitState.merged ? 'bg-success' : 'bg-dark'} text-white shadow-sm">C${i}${i === gitState.mainCount && gitState.merged ? '✓' : ''}</div>`;
        }
        mainTrack.innerHTML = mainHtml;

        if (gitState.featCreated) {
            featWrap.classList.remove('d-none');
            let featHtml = '<span class="text-primary small font-monospace">cabang &rarr;</span>';
            for (let j = 1; j <= gitState.featCount; j++) {
                featHtml += `<div class="git-node bg-primary text-white shadow-sm">F${j}</div>`;
            }
            if (gitState.featCount === 0) {
                featHtml += '<span class="badge bg-primary-subtle text-primary border">Menunggu commit...</span>';
            }
            featTrack.innerHTML = featHtml;
        } else {
            featWrap.classList.add('d-none');
        }
    }

    function gitStep(action) {
        if (action === 'reset') {
            gitState = { branch: 'main', mainCount: 1, featCreated: false, featCount: 0, merged: false };
            renderGitGraph('$ git status -> On branch main (C1 ready)');
            return;
        }
        if (action === 'commit-main') {
            gitState.branch = 'main';
            gitState.mainCount++;
            renderGitGraph(`$ git commit -m "setup awal"\n[main C${gitState.mainCount}] Tersimpan snapshot baru di main.`);
        } else if (action === 'branch') {
            gitState.branch = 'fitur-login';
            gitState.featCreated = true;
            renderGitGraph('$ git checkout -b fitur-login\nSwitched to a new branch "fitur-login". Branch main tetap aman!');
        } else if (action === 'commit-feat') {
            gitState.featCreated = true;
            gitState.branch = 'fitur-login';
            gitState.featCount++;
            renderGitGraph(`$ git commit -m "buat form login"\n[fitur-login F${gitState.featCount}] Perubahan terisolasi di branch fitur.`);
        } else if (action === 'merge') {
            if (!gitState.featCreated || gitState.featCount === 0) {
                renderGitGraph('Buat branch & commit fitur dulu (langkah 2 & 3) sebelum merge!');
                return;
            }
            gitState.branch = 'main';
            gitState.mainCount++;
            gitState.merged = true;
            renderGitGraph(`$ git merge fitur-login\nMerge made cleanly -> main sekarang punya seluruh commit dari fitur-login!`);
        }
    }
</script>
@endpush
