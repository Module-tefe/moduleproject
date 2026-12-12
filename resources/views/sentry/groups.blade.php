@extends('layouts.sentry')

@section('title', 'Tim & Projek — ' . $project->name)

@section('content')
@php
    $isInternal = $currentUser->isInternal();
    $unplacedCount = $studentDirectory->where('is_placed', false)->count();
    $placedCount = $studentDirectory->where('is_placed', true)->count();
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-200">
        <div>
            <h1 class="text-lg font-bold text-slate-900 tracking-tight">
                {{ $isInternal ? 'Kelompok, Penempatan Siswa & Pengaturan Projek' : 'Tim & Kelompok Saya' }}
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                @if($isInternal)
                    Kelola kelompok projek, daftar role developer, dan penempatan akun siswa (<code class="font-mono">.tefa</code>) langsung dalam satu halaman.
                @else
                    Informasi projek aktif dan anggota kelompokmu saat ini.
                @endif
            </p>
        </div>

        @if($isInternal)
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('eskul.projects.index') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-indigo-50 border border-indigo-200 text-indigo-700 hover:bg-indigo-100">
                    Semua Projek &rarr;
                </a>
                <button type="button" onclick="openSentryModal('addAccountModal')" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-900 hover:bg-slate-800 text-white shadow-xs cursor-pointer">
                    + Tambah Akun Baru
                </button>
            </div>
        @endif
    </div>

    <!-- KARTU INFO PROJEK AKTIF & DAFTAR ROLE (KHUSUS MENTOR) -->
    <div class="grid grid-cols-1 {{ $isInternal ? 'lg:grid-cols-12' : '' }} gap-5">
        <div class="{{ $isInternal ? 'lg:col-span-7' : '' }} bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div class="space-y-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded">
                        {{ $project->status }}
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
            </div>
        </div>

        @if($isInternal)
            <!-- PANEL DAFTAR ROLE DEVELOPER (DIKELOLA MENTOR) -->
            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Daftar Role Developer Projek</h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Role dipakai Mentor saat memasukkan siswa ke kelompok serta sebagai penanda spesialisasi tugas di Papan Tugas.
                    </p>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    @foreach($devRoles as $dr)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-800 font-mono text-xs font-semibold">
                            <span>{{ $dr }}</span>
                            @if(count($devRoles) > 1)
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

                <form action="{{ route('eskul.project.dev-roles') }}" method="POST" class="flex gap-2 pt-2 border-t border-slate-100">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="action" value="add">
                    <input type="text" name="role_name" placeholder="Misal: MOBILE_DEV atau UI_UX" class="flex-1 rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-mono" required>
                    <button type="submit" class="px-3 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-xl cursor-pointer">+ Tambah Role</button>
                </form>
            </div>
        @endif
    </div>

    @if($isInternal)
        <!-- DIREKTORI SEMUA SISWA TERDAFTAR (.tefa) & PENEMPATAN CEPAT -->
        <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 border-b border-slate-100 pb-3.5">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-sm sm:text-base font-bold text-slate-900">
                            Daftar Siswa Terdaftar &amp; Penempatan Kelompok
                        </h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $unplacedCount > 0 ? 'bg-amber-100 text-amber-900 border border-amber-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' }}">
                            {{ $unplacedCount }} Belum Masuk Kelompok
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Seluruh akun siswa (<code class="font-mono">.tefa</code>) yang terdaftar di database muncul di sini. Pilih kelompok &amp; role lalu simpan untuk menempatkan langsung.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 max-w-full">
                    <div class="flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1 text-[11px] font-semibold max-w-full">
                        <button type="button" data-student-tab="unplaced" onclick="filterStudentsTab('unplaced')" class="student-tab-btn px-2.5 py-1 rounded-lg bg-white text-slate-900 shadow-xs cursor-pointer">
                            Belum Punya Tim ({{ $unplacedCount }})
                        </button>
                        <button type="button" data-student-tab="placed" onclick="filterStudentsTab('placed')" class="student-tab-btn px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer">
                            Sudah Masuk Tim ({{ $placedCount }})
                        </button>
                        <button type="button" data-student-tab="all" onclick="filterStudentsTab('all')" class="student-tab-btn px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer">
                            Semua ({{ $studentDirectory->count() }})
                        </button>
                    </div>
                    <input
                        type="search"
                        id="studentSearchInput"
                        oninput="applyStudentFilter()"
                        placeholder="Cari nama / email siswa..."
                        class="rounded-xl border border-slate-300 bg-slate-50 px-3 py-1.5 text-xs w-full sm:w-56"
                    >
                </div>
            </div>

            @if($divisions->isEmpty())
                <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs text-amber-900">
                    Buat minimal satu kelompok pada bagian <strong>Daftar Kelompok Projek</strong> di bawah agar siswa bisa ditempatkan.
                </div>
            @endif

            <div id="studentDirectoryGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                @forelse($studentDirectory as $sd)
                    @php
                        $su = $sd->user;
                        $searchBlob = strtolower($su->displayName() . ' ' . $su->email . ' ' . ($sd->division?->name ?? '') . ' ' . ($sd->role ?? ''));
                    @endphp
                    <div
                        class="student-dir-card rounded-xl border p-3.5 space-y-2.5 {{ $sd->is_placed ? 'bg-slate-50/50 border-slate-200' : 'bg-amber-50/40 border-amber-200' }}"
                        data-placed="{{ $sd->is_placed ? '1' : '0' }}"
                        data-search="{{ $searchBlob }}"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate">{{ $su->avatar }} {{ $su->displayName() }}</div>
                                <div class="text-[10px] font-mono text-slate-500 truncate">{{ $su->email }}</div>
                            </div>
                            @if($sd->is_placed)
                                <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                                    {{ $sd->division->code }}{{ $sd->role ? ' • ' . $sd->role : '' }}
                                </span>
                            @else
                                <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-200 shrink-0">
                                    BELUM MASUK TIM
                                </span>
                            @endif
                        </div>

                        <form action="{{ route('eskul.accounts.assign', $su->id) }}" method="POST" class="space-y-1.5 pt-2 border-t border-slate-200/70">
                            @csrf
                            <div class="flex flex-wrap items-center gap-1.5">
                                <select name="group_id" class="flex-1 min-w-[115px] rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px]">
                                    <option value="">-- Lepas / Tanpa Kelompok --</option>
                                    @foreach($divisions as $dOpt)
                                        <option value="{{ $dOpt->id }}" {{ (int) ($sd->division?->id ?? 0) === (int) $dOpt->id ? 'selected' : '' }}>
                                            {{ $dOpt->code }} — {{ $dOpt->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <select name="role" class="rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] font-mono">
                                    @foreach($devRoles as $dr)
                                        <option value="{{ $dr }}" {{ ($sd->role ?: ($devRoles[0] ?? 'FULLSTACK')) === $dr ? 'selected' : '' }}>{{ $dr }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-semibold cursor-pointer">
                                    Simpan
                                </button>
                            </div>
                            <div class="flex items-center justify-between text-[10px] text-slate-600">
                                <label class="inline-flex items-center gap-1">
                                    <input type="checkbox" name="can_verify_division" value="1" {{ $sd->can_verify_division ? 'checked' : '' }} class="rounded border-slate-300">
                                    <span>Verifikator PR Tim</span>
                                </label>
                                <button type="button" data-user-id="{{ $su->id }}" data-user-email="{{ $su->email }}" onclick="openResetPwdModal(this)" class="text-indigo-600 hover:underline font-semibold cursor-pointer">
                                    Reset Password
                                </button>
                            </div>
                        </form>
                    </div>
                @empty
                    <div class="md:col-span-2 xl:col-span-3 rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">
                        Belum ada akun siswa (<code class="font-mono">.tefa</code>) terdaftar di database.
                    </div>
                @endforelse
            </div>
        </section>
    @endif

    <!-- KARTU KELOMPOK & ANGGOTA -->
    <div class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900">Daftar Kelompok Projek ({{ $divisions->count() }})</h2>
                <p class="text-xs text-slate-500">Setiap kelompok memiliki repositori GitHub dan daftar anggota masing-masing.</p>
            </div>
            @if($isInternal)
                <button type="button" onclick="openSentryModal('addGroupModal')" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-900 hover:bg-slate-800 text-white shadow-xs shrink-0 cursor-pointer">
                    + Buat Kelompok
                </button>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @forelse($divisions as $div)
                @php
                    $divMembers = $membersByDivision[$div->id] ?? collect();
                    $stats = $divisionStats[$div->id] ?? ['done' => 0, 'total' => 0, 'contracts_live' => 0, 'contracts_total' => 0];
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200 shadow-xs flex flex-col overflow-hidden">
                    <div class="p-4 bg-slate-50/70 border-b border-slate-200 flex items-start justify-between gap-2">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-[10px] font-bold bg-slate-900 text-white px-2 py-0.5 rounded">{{ $div->code }}</span>
                                <h3 class="font-bold text-sm text-slate-900">{{ $div->name }}</h3>
                            </div>
                            @if($div->github_repo)
                                <a href="https://github.com/{{ $div->github_repo }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-mono text-indigo-700 hover:underline break-all">
                                    <span>repo: {{ $div->github_repo }}</span>
                                    <span>↗</span>
                                </a>
                            @endif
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
                                        {{ $m->role ?: 'ANGGOTA' }}
                                    </span>
                                </div>

                                @if($isInternal && $u->isTefa())
                                    <form action="{{ route('eskul.accounts.assign', $u->id) }}" method="POST" class="space-y-1.5 pt-1.5 border-t border-slate-100">
                                        @csrf
                                        <div class="flex flex-wrap items-center gap-1">
                                            <select name="group_id" class="flex-1 min-w-[90px] rounded-lg border border-slate-200 bg-slate-50 px-1.5 py-1 text-[10px]">
                                                <option value="">Keluarkan dari Kelompok</option>
                                                @foreach($divisions as $dOpt)
                                                    <option value="{{ $dOpt->id }}" {{ (int) $m->division_id === (int) $dOpt->id ? 'selected' : '' }}>{{ $dOpt->code }}</option>
                                                @endforeach
                                            </select>
                                            <select name="role" class="rounded-lg border border-slate-200 bg-slate-50 px-1.5 py-1 text-[10px] font-mono">
                                                <option value="">(Tanpa Role)</option>
                                                @foreach($devRoles as $dr)
                                                    <option value="{{ $dr }}" {{ $m->role === $dr ? 'selected' : '' }}>{{ $dr }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-slate-900 text-white text-[10px] font-semibold cursor-pointer">Simpan</button>
                                        </div>
                                        <div class="flex items-center justify-between text-[10px] text-slate-600">
                                            <label class="inline-flex items-center gap-1">
                                                <input type="checkbox" name="can_verify_division" value="1" {{ $m->can_verify_division ? 'checked' : '' }} class="rounded border-slate-300">
                                                <span>Verifikator PR Tim</span>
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
                            Belum ada anggota di kelompok ini.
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
                <div class="font-bold text-slate-700">Belum ada kelompok di projek ini</div>
                <p>Klik tombol <strong>+ Buat Kelompok</strong> di kanan atas bagian ini untuk membentuk kelompok baru, lalu tempatkan akun siswa dari daftar di atas.</p>
            </div>
        @endforelse
        </div>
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
        <form action="{{ route('eskul.groups.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-5 space-y-3.5 max-h-[90vh] overflow-y-auto">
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
                <label class="block text-xs font-semibold text-slate-700 mb-1">Link Repositori GitHub Kelompok *</label>
                <input type="text" name="github_repo" placeholder="https://github.com/Module-tefe/labcare-tim1" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" required>
                <p class="text-[11px] text-slate-400 mt-1">Bisa berupa URL lengkap GitHub atau format <code class="font-mono">owner/repo</code>.</p>
            </div>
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
    let activeStudentTab = 'unplaced';

    function filterStudentsTab(tab) {
        activeStudentTab = tab;
        document.querySelectorAll('.student-tab-btn').forEach(btn => {
            const isSelected = btn.dataset.studentTab === tab;
            btn.className = isSelected
                ? 'student-tab-btn px-2.5 py-1 rounded-lg bg-white text-slate-900 shadow-xs cursor-pointer'
                : 'student-tab-btn px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer';
        });
        applyStudentFilter();
    }

    function applyStudentFilter() {
        const searchEl = document.getElementById('studentSearchInput');
        const q = (searchEl ? searchEl.value : '').trim().toLowerCase();
        document.querySelectorAll('.student-dir-card').forEach(card => {
            const placed = card.dataset.placed === '1';
            const tabOk = activeStudentTab === 'all'
                || (activeStudentTab === 'unplaced' && !placed)
                || (activeStudentTab === 'placed' && placed);
            const searchOk = q === '' || (card.dataset.search || '').includes(q);
            card.style.display = (tabOk && searchOk) ? '' : 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', applyStudentFilter);

    function openResetPwdModal(btn) {
        const userId = btn.dataset.userId;
        const email = btn.dataset.userEmail || '';
        document.getElementById('resetPwdForm').action = `/eskul/accounts/${userId}/reset-password`;
        document.getElementById('resetPwdTargetEmail').textContent = email;
        openSentryModal('resetPwdModal');
    }
</script>
@endpush
