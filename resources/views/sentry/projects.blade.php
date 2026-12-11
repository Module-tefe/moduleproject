@extends('layouts.sentry')

@section('title', 'Kelola Semua Projek — Majastic Sentry')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded-full mb-1">
                Otoritas .internal • Multi-Project Workspace
            </div>
            <h1 class="text-xl font-bold text-slate-900">Manajemen Projek &amp; Skala Tim</h1>
            <p class="text-xs text-slate-500 mt-1">
                Buat projek baru per batch/angkatan, tentukan Mentor penanggung jawab (boleh sama antar projek), dan isolasi tim <code class="font-mono">.tefa</code> di tiap projek.
            </p>
        </div>
        <button type="button" onclick="document.getElementById('newProjectModal').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shrink-0 cursor-pointer shadow-xs">
            + Buat Projek Baru
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @foreach($projects as $proj)
            @php
                $isActive = $activeProject && $activeProject->id === $proj->id;
                $stBadge = match ($proj->status) {
                    'ACTIVE' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'PLANNING' => 'bg-sky-50 text-sky-700 border-sky-200',
                    default => 'bg-slate-100 text-slate-600 border-slate-200',
                };
            @endphp
            <div class="bg-white border {{ $isActive ? 'border-slate-900 ring-1 ring-slate-900/15' : 'border-slate-200' }} rounded-2xl p-5 shadow-xs flex flex-col justify-between space-y-4">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-bold {{ $stBadge }}">
                            {{ $proj->status }}
                        </span>
                        <span class="font-mono text-[10px] text-slate-400">ID: #{{ $proj->id }} • {{ $proj->multi_division_mode ? 'Multi Divisi' : 'Tim Tunggal' }}</span>
                    </div>

                    <h2 class="text-base font-bold text-slate-900">{{ $proj->name }}</h2>
                    <p class="text-xs text-slate-600 leading-relaxed">{{ $proj->description ?: 'Belum ada deskripsi projek.' }}</p>

                    <div class="text-[11px] text-slate-500">
                        Mentor PJ: <strong class="text-slate-900">{{ $proj->mentor?->displayName() ?? 'Mentor .internal' }}</strong>
                        <span class="font-mono text-slate-400">({{ $proj->mentor?->email ?? '-' }})</span>
                    </div>

                    <div class="grid grid-cols-4 gap-2 pt-1 text-center text-[11px]">
                        <div class="p-2 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="font-mono font-bold text-slate-900">{{ $proj->divisions_count }}</div>
                            <div class="text-[10px] text-slate-500">Divisi</div>
                        </div>
                        <div class="p-2 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="font-mono font-bold text-slate-900">{{ $proj->memberships_count }}</div>
                            <div class="text-[10px] text-slate-500">Anggota</div>
                        </div>
                        <div class="p-2 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="font-mono font-bold text-slate-900">{{ $proj->use_cases_count }}</div>
                            <div class="text-[10px] text-slate-500">Use Case</div>
                        </div>
                        <div class="p-2 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="font-mono font-bold text-slate-900">{{ $proj->tasks_count }}</div>
                            <div class="text-[10px] text-slate-500">Task</div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                    <span class="text-[10px] font-mono text-slate-400 truncate">{{ $proj->github_repo }}</span>
                    <form action="{{ route('eskul.projects.switch', $proj->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold cursor-pointer {{ $isActive ? 'bg-emerald-600 text-white' : 'bg-slate-900 hover:bg-slate-800 text-white' }}">
                            {{ $isActive ? 'Sedang Dibuka ✓' : 'Masuk ke Projek →' }}
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- MODAL BUAT PROJEK BARU -->
<div id="newProjectModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <form action="{{ route('eskul.projects.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-6 space-y-3.5 max-h-[90vh] overflow-y-auto">
        @csrf
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-sm text-slate-900">Buat Projek Baru (Skala Multi-Projek)</h3>
            <button type="button" onclick="document.getElementById('newProjectModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700 font-bold">&times;</button>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Projek *</label>
            <input type="text" name="name" placeholder="Contoh: Ekosistem ERP Sekolah Batch 2027" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs" required>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Singkat</label>
            <textarea name="description" rows="2" placeholder="Tujuan & ruang lingkup projek..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs"></textarea>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Mentor Penanggung Jawab (.internal)</label>
                <select name="mentor_user_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                    @foreach($internalUsers as $iu)
                        <option value="{{ $iu->id }}">{{ $iu->displayName() }} ({{ $iu->email }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Awal</label>
                <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold">
                    <option value="ACTIVE" selected>ACTIVE</option>
                    <option value="PLANNING">PLANNING</option>
                    <option value="ARCHIVED">ARCHIVED</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Repo GitHub Resmi Projek *</label>
                <input type="text" name="github_repo" placeholder="Module-tefe/nama-repo atau URL GitHub" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Repo Vault Obsidian Bersama (Opsional)</label>
                <input type="text" name="obsidian_github_repo" placeholder="Module-tefe/obsidian-vault" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Daftar Role Dev Onboarding (pisahkan koma)</label>
            <input type="text" name="dev_roles_csv" value="FULLSTACK, UI_FE, QA_SUPPORT" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
        </div>

        <label class="flex items-center gap-2 text-xs text-slate-700 pt-1">
            <input type="checkbox" name="multi_division_mode" value="1" checked class="rounded border-slate-300">
            <span>Aktifkan Mode Multi Divisi / Sub-Web &amp; API Contract</span>
        </label>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="document.getElementById('newProjectModal').classList.add('hidden')" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700">Batal</button>
            <button type="submit" class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white cursor-pointer">Buat &amp; Masuk Projek</button>
        </div>
    </form>
</div>
@endsection
