@extends('layouts.sentry')

@section('title', 'Tim & Projek — ' . $project->name)

@section('content')
@php $isInternal = $currentUser->isInternal(); @endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-200">
        <div>
            <h1 class="text-lg font-bold text-slate-900 tracking-tight">Tim, Divisi Sub-Website &amp; Pengaturan Projek</h1>
            <p class="text-xs text-slate-500 mt-1">
                Hanya akun <code class="font-mono">.internal</code> / <code class="font-mono">.smk</code> (Mentor / Guru) yang dapat mengatur projek, divisi, pilihan role dev onboarding, dan penempatan akun <code class="font-mono">.tefa</code>.
            </p>
        </div>

        @if($isInternal)
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('eskul.projects.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-indigo-50 border border-indigo-200 text-indigo-700 hover:bg-indigo-100">
                    Semua Projek &rarr;
                </a>
                <button type="button" onclick="openSentryModal('addGroupModal')" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-300 text-slate-800 hover:bg-slate-50 cursor-pointer">
                    + Buat Divisi / Sub-Web
                </button>
                <button type="button" onclick="openSentryModal('addAccountModal')" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-900 hover:bg-slate-800 text-white shadow-xs cursor-pointer">
                    + Rekrut / Tautkan Akun
                </button>
            </div>
        @endif
    </div>

    <!-- KARTU INFO PROJEK AKTIF & KONFIGURASI ROLE ONBOARDING -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded">
                        {{ $project->status }} • {{ $project->multi_division_mode ? 'Multi Divisi / Sub-Web' : 'Tim Tunggal' }}
                    </span>
                    <h2 class="text-base font-bold text-slate-900 pt-1">{{ $project->name }}</h2>
                    <p class="text-xs text-slate-600">{{ $project->description }}</p>
                </div>
                @if($isInternal)
                    <button type="button" onclick="openSentryModal('editProjectModal')" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800 shrink-0 cursor-pointer">
                        Edit Projek
                    </button>
                @endif
            </div>

            <div class="flex flex-wrap gap-2 text-[11px] font-mono pt-1">
                <span class="bg-slate-100 text-slate-700 px-2.5 py-1 rounded-lg border border-slate-200">
                    Mentor PJ: {{ $project->mentor?->displayName() ?? '-' }} ({{ $project->mentor?->email ?? '-' }})
                </span>
                <span class="bg-slate-100 text-slate-700 px-2.5 py-1 rounded-lg border border-slate-200">
                    Repo: {{ $project->github_repo }}
                </span>
                @if($project->obsidian_github_repo)
                    <span class="bg-purple-50 text-purple-700 px-2.5 py-1 rounded-lg border border-purple-200">
                        Vault: {{ $project->obsidian_github_repo }}
                    </span>
                @endif
            </div>

            @if($isInternal)
                <div class="pt-1">
                    <a href="{{ route('eskul.guardrail') }}" class="text-[11px] font-semibold text-slate-500 hover:text-slate-900 underline">
                        Kelola Aturan Auto-Guardrail PR &amp; File Terproteksi &rarr;
                    </a>
                </div>
            @endif
        </div>

        <!-- PANEL PILIHAN ROLE DEV ONBOARDING (KONFIGURABLE OLEH .internal) -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Opsi Role Dev Onboarding (.tefa)</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Role di bawah menjadi penanda spesialisasi tugas &amp; muncul di halaman onboarding akun <code class="font-mono">.tefa</code> yang belum memilih role.
                </p>
            </div>

            <div class="flex flex-wrap gap-1.5">
                @foreach($devRoles as $dr)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-800 font-mono text-xs font-semibold">
                        <span>{{ $dr }}</span>
                        @if($isInternal && count($devRoles) > 1)
                            <form action="{{ route('eskul.project.dev-roles') }}" method="POST" class="inline">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="role_name" value="{{ $dr }}">
                                <button type="submit" class="text-indigo-500 hover:text-rose-600 font-bold cursor-pointer">&times;</button>
                            </form>
                        @endif
                    </span>
                @endforeach
            </div>

            @if($isInternal)
                <form action="{{ route('eskul.project.dev-roles') }}" method="POST" class="flex gap-2 pt-2 border-t border-slate-100">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="action" value="add">
                    <input type="text" name="role_name" placeholder="Misal: MOBILE_DEV atau UI_UX" class="flex-1 rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-mono" required>
                    <button type="submit" class="px-3 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-xl cursor-pointer">+ Tambah Role</button>
                </form>
            @endif
        </div>
    </div>

    <!-- ANGGOTA .tefa MENUNGGU PENEMPATAN DIVISI -->
    @if($unassignedMemberships->isNotEmpty())
        <div class="bg-amber-50/70 border border-amber-200 rounded-2xl p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-amber-900">Anggota Menunggu Penempatan Divisi ({{ $unassignedMemberships->count() }})</h3>
                    <p class="text-xs text-amber-800">Akun <code class="font-mono">.tefa</code> berikut terdaftar di proyek ini tetapi belum ditempatkan ke salah satu divisi.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($unassignedMemberships as $um)
                    <div class="bg-white border border-amber-200 rounded-xl p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate">{{ $um->user->avatar }} {{ $um->user->displayName() }}</div>
                                <div class="text-[10px] font-mono text-slate-500 truncate">{{ $um->user->email }}</div>
                            </div>
                            <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded {{ $um->role ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-500' }}">
                                {{ $um->role ?: 'BELUM ONBOARDING' }}
                            </span>
                        </div>

                        @if($isInternal)
                            <form action="{{ route('eskul.accounts.assign', $um->user->id) }}" method="POST" class="space-y-1.5 pt-2 border-t border-slate-100">
                                @csrf
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($divisions->isNotEmpty())
                                        <select name="group_id" class="flex-1 min-w-[120px] rounded-lg border border-slate-300 px-2 py-1 text-[10px]">
                                            <option value="">-- Pilih Divisi --</option>
                                            @foreach($divisions as $dOpt)
                                                <option value="{{ $dOpt->id }}">{{ $dOpt->code }} — {{ $dOpt->name }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                    <select name="role" class="rounded-lg border border-slate-300 px-2 py-1 text-[10px] font-mono">
                                        <option value="">{{ $um->role ? '(Reset Onboarding)' : '-- Role --' }}</option>
                                        @foreach($devRoles as $dr)
                                            <option value="{{ $dr }}" {{ $um->role === $dr ? 'selected' : '' }}>{{ $dr }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-[10px] font-semibold cursor-pointer">Simpan</button>
                                </div>
                                <div class="flex justify-end">
                                    <button type="button" data-user-id="{{ $um->user->id }}" data-user-email="{{ $um->user->email }}" onclick="openResetPwdModal(this)" class="text-[10px] text-indigo-600 hover:underline font-semibold cursor-pointer">
                                        Reset Password
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- KARTU DIVISI & ANGGOTA -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse($divisions as $div)
            @php
                $divMembers = $membersByDivision[$div->id] ?? collect();
                $stats = $divisionStats[$div->id] ?? ['done' => 0, 'total' => 0, 'contracts_live' => 0, 'contracts_total' => 0];
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs flex flex-col overflow-hidden">
                <div class="p-4 bg-slate-50/70 border-b border-slate-200 flex items-start justify-between gap-2">
                    <div class="space-y-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono text-[10px] font-bold bg-slate-900 text-white px-2 py-0.5 rounded">{{ $div->code }}</span>
                            <h3 class="font-bold text-sm text-slate-900">{{ $div->name }}</h3>
                        </div>
                        <div class="text-xs font-semibold text-indigo-700">{{ $div->subweb_name ?: $div->name }}</div>
                        <div class="text-[11px] text-slate-500">{{ $div->focus }}</div>
                        <div class="flex flex-wrap gap-1 pt-1 text-[10px] font-mono">
                            @if($div->subweb_domain)
                                <span class="bg-white border border-slate-200 text-slate-600 px-1.5 py-0.5 rounded">{{ $div->subweb_domain }}</span>
                            @endif
                            @if($div->database_name)
                                <span class="bg-amber-50 border border-amber-200 text-amber-800 px-1.5 py-0.5 rounded">{{ $div->database_name }}</span>
                            @endif
                        </div>
                    </div>
                    <span class="text-[11px] font-mono font-bold text-slate-600 bg-white border border-slate-200 px-2 py-0.5 rounded-lg shrink-0">
                        {{ $divMembers->count() }} Org
                    </span>
                </div>

                <div class="p-4 space-y-2.5 flex-1">
                    @forelse($divMembers as $m)
                        @php $u = $m->user; @endphp
                        @if($u)
                            <div class="p-2.5 rounded-xl border border-slate-200 bg-white space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="text-base">{{ $u->avatar }}</span>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-semibold text-xs text-slate-900 truncate">{{ $u->displayName() }}</span>
                                                @if($m->can_verify_division)
                                                    <span class="text-[9px] font-mono font-bold px-1 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">VERIFIER</span>
                                                @endif
                                            </div>
                                            <div class="text-[10px] font-mono text-slate-400 truncate">{{ $u->email }}</div>
                                        </div>
                                    </div>
                                    <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200 shrink-0">
                                        {{ $m->role ?: 'ONBOARDING' }}
                                    </span>
                                </div>

                                @if($isInternal && $u->isTefa())
                                    <form action="{{ route('eskul.accounts.assign', $u->id) }}" method="POST" class="space-y-1.5 pt-1.5 border-t border-slate-100">
                                        @csrf
                                        <div class="flex flex-wrap items-center gap-1">
                                            <select name="group_id" class="flex-1 min-w-[90px] rounded-lg border border-slate-200 bg-slate-50 px-1.5 py-1 text-[10px]">
                                                <option value="">Tanpa Divisi</option>
                                                @foreach($divisions as $dOpt)
                                                    <option value="{{ $dOpt->id }}" {{ (int) $m->division_id === (int) $dOpt->id ? 'selected' : '' }}>{{ $dOpt->code }}</option>
                                                @endforeach
                                            </select>
                                            <select name="role" class="rounded-lg border border-slate-200 bg-slate-50 px-1.5 py-1 text-[10px] font-mono">
                                                <option value="">(Reset Onboarding)</option>
                                                @foreach($devRoles as $dr)
                                                    <option value="{{ $dr }}" {{ $m->role === $dr ? 'selected' : '' }}>{{ $dr }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-slate-900 text-white text-[10px] font-semibold cursor-pointer">Simpan</button>
                                        </div>
                                        <div class="flex items-center justify-between text-[10px] text-slate-600">
                                            <label class="inline-flex items-center gap-1">
                                                <input type="checkbox" name="can_verify_division" value="1" {{ $m->can_verify_division ? 'checked' : '' }} class="rounded border-slate-300">
                                                <span>Izinkan Verifikasi PR Divisi</span>
                                            </label>
                                            <button type="button" data-user-id="{{ $u->id }}" data-user-email="{{ $u->email }}" onclick="openResetPwdModal(this)" class="text-indigo-600 hover:underline font-semibold cursor-pointer">
                                                Reset Password
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        @endif
                    @empty
                        <div class="text-xs text-slate-400 text-center py-6 border-2 border-dashed border-slate-200 rounded-xl">
                            Belum ada anggota di divisi ini.
                        </div>
                    @endforelse
                </div>

                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-[11px]">
                    <span class="text-slate-500">
                        Task: <strong>{{ $stats['done'] }}/{{ $stats['total'] }}</strong> • API LIVE: <strong class="text-emerald-700">{{ $stats['contracts_live'] }}/{{ $stats['contracts_total'] }}</strong>
                    </span>
                    <a href="{{ route('eskul.index', ['group' => $div->id]) }}" class="font-semibold text-indigo-600 hover:underline">
                        Buka Papan &rarr;
                    </a>
                </div>
            </div>
        @empty
            <div class="md:col-span-2 xl:col-span-3 bg-white border-2 border-dashed border-slate-200 rounded-2xl p-8 text-center text-xs text-slate-500 space-y-2">
                <div class="font-bold text-slate-700">Belum ada divisi / sub-website di projek ini</div>
                <p>Klik tombol <strong>+ Buat Divisi / Sub-Web</strong> di atas untuk membentuk kelompok, lalu tempatkan akun siswa dari daftar tunggu.</p>
            </div>
        @endforelse
    </div>
</div>

@if($isInternal)
    <!-- MODAL EDIT PROJECT -->
    <div id="editProjectModal" data-sentry-modal class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
        <form action="{{ route('eskul.project.update') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-5 space-y-3.5 max-h-[90vh] overflow-y-auto">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-bold text-sm text-slate-900">Pengaturan Projek</h3>
                <button type="button" onclick="closeSentryModal('editProjectModal')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">&times;</button>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Projek</label>
                <input type="text" name="name" value="{{ $project->name }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi</label>
                <textarea name="description" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">{{ $project->description }}</textarea>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Projek</label>
                    <select name="status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold">
                        <option value="ACTIVE" {{ $project->status === 'ACTIVE' ? 'selected' : '' }}>ACTIVE</option>
                        <option value="PLANNING" {{ $project->status === 'PLANNING' ? 'selected' : '' }}>PLANNING</option>
                        <option value="ARCHIVED" {{ $project->status === 'ARCHIVED' ? 'selected' : '' }}>ARCHIVED</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mentor PJ (.internal / .smk)</label>
                    <select name="mentor_user_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
                        @foreach($internalUsers as $iu)
                            <option value="{{ $iu->id }}" {{ (int) $project->mentor_user_id === (int) $iu->id ? 'selected' : '' }}>{{ $iu->displayName() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Repo GitHub Resmi Projek (1 Repo/Projek)</label>
                <input type="text" name="github_repo" value="{{ $project->github_repo }}" placeholder="owner/repo atau https://github.com/..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Repo Vault Obsidian Bersama</label>
                <input type="text" name="obsidian_github_repo" value="{{ $project->obsidian_github_repo }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeSentryModal('editProjectModal')" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>

    <!-- MODAL BUAT KELOMPOK BARU -->
    <div id="addGroupModal" data-sentry-modal class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
        <form action="{{ route('eskul.groups.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-5 space-y-3 max-h-[90vh] overflow-y-auto">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-bold text-sm text-slate-900">Buat Kelompok Baru</h3>
                <button type="button" onclick="closeSentryModal('addGroupModal')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">&times;</button>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kelompok *</label>
                <input type="text" name="name" placeholder="Contoh: Kelompok 1 — Tim Alpha" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Branch Git *</label>
                <input type="text" name="repo_branch" placeholder="kelompok-1" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan / Fokus Kelompok (Opsional)</label>
                <input type="text" name="focus" placeholder="Contoh: Tim kompetisi website LabCare" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
            </div>
            <details class="rounded-xl border border-slate-200 bg-slate-50/70 p-3">
                <summary class="text-xs font-semibold text-slate-600 cursor-pointer select-none">Detail Opsional (Sub-Web / DB / Prefix API)</summary>
                <div class="mt-3 space-y-2.5">
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Sub-Web</label>
                            <input type="text" name="subweb_name" placeholder="LabCare Tim 1" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Domain / Preview</label>
                            <input type="text" name="subweb_domain" placeholder="tim1.labcare.local" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Database</label>
                            <input type="text" name="database_name" placeholder="db_labcare_tim1" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Prefix API</label>
                            <input type="text" name="api_prefix" placeholder="/api/v1" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-mono">
                        </div>
                    </div>
                </div>
            </details>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeSentryModal('addGroupModal')" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white cursor-pointer">Buat Kelompok</button>
            </div>
        </form>
    </div>

    <!-- MODAL REKRUT / TAUTKAN AKUN KE PROJEK -->
    <div id="addAccountModal" data-sentry-modal class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
        <form action="{{ route('eskul.accounts.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-5 space-y-3.5 max-h-[90vh] overflow-y-auto">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-bold text-sm text-slate-900">Rekrut / Tautkan Akun ke Projek Ini</h3>
                <button type="button" onclick="closeSentryModal('addAccountModal')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">&times;</button>
            </div>
            <p class="text-[11px] text-slate-500">Jika email sudah ada di database, akun otomatis ditautkan ke proyek ini. Jika baru, password awal langsung disimpan aman (nama tampilan diambil otomatis dari prefix email).</p>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Akun (.tefa / .internal / .smk) *</label>
                <input type="email" name="email" placeholder="nama@majastic.tefa" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Password Awal (untuk akun baru)</label>
                <input type="text" name="password" placeholder="majastic123" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Role Dev Awal</label>
                    <select name="role" class="w-full rounded-xl border border-slate-300 px-2 py-2 text-xs font-mono">
                        <option value="">Biarkan Kosong (Onboarding)</option>
                        @foreach($devRoles as $dr)
                            <option value="{{ $dr }}">{{ $dr }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Penempatan Divisi</label>
                    <select name="group_id" class="w-full rounded-xl border border-slate-300 px-2 py-2 text-xs">
                        <option value="">Belum Ditempatkan</option>
                        @forelse($divisions as $div)
                            <option value="{{ $div->id }}">{{ $div->code }} — {{ $div->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-700">
                <input type="checkbox" name="can_verify_division" value="1" class="rounded border-slate-300">
                <span>Beri izin Verifikasi PR tahap Divisi</span>
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeSentryModal('addAccountModal')" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white cursor-pointer">Simpan ke Projek</button>
            </div>
        </form>
    </div>

    <!-- MODAL RESET PASSWORD (.internal / .smk) -->
    <div id="resetPwdModal" data-sentry-modal class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
        <form id="resetPwdForm" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-sm p-5 space-y-3.5 max-h-[90vh] overflow-y-auto">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-bold text-sm text-slate-900">Reset Password Akun</h3>
                <button type="button" onclick="closeSentryModal('resetPwdModal')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">&times;</button>
            </div>
            <p class="text-xs font-mono text-slate-600" id="resetPwdTargetEmail"></p>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Password Baru *</label>
                <input type="text" name="new_password" placeholder="Minimal 4 karakter" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" required minlength="4">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeSentryModal('resetPwdModal')" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white cursor-pointer">Reset Password</button>
            </div>
        </form>
    </div>
@endif
@endsection

@push('scripts')
<script>
    function openResetPwdModal(btn) {
        const userId = btn.dataset.userId;
        const email = btn.dataset.userEmail || '';
        document.getElementById('resetPwdForm').action = `/eskul/accounts/${userId}/reset-password`;
        document.getElementById('resetPwdTargetEmail').textContent = email;
        openSentryModal('resetPwdModal');
    }
</script>
@endpush
