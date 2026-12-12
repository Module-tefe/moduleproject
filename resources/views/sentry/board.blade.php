@extends('layouts.sentry')

@section('title', 'Papan Tugas — ' . $project->name)

@section('content')
@php
    $isInternal = $currentUser->isInternal();
    $canAddAnyTask = $isInternal || ($membership && ! $membership->needsOnboarding() && (! $project->multi_division_mode || $membership->division_id !== null));
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-6 space-y-5">

    <!-- ACTIVE SPRINT BANNER -->
    @if($activeSprint)
        <div class="bg-white border border-slate-200 rounded-2xl px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 shadow-xs">
            <div class="flex items-center gap-2.5 flex-wrap text-xs">
                <span class="px-2 py-0.5 rounded-md font-mono font-bold {{ $activeSprint->mode === 'OFFLINE_EVALUATION' ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-sky-50 text-sky-700 border border-sky-200' }}">
                    {{ $activeSprint->mode === 'OFFLINE_EVALUATION' ? 'OFFLINE EVALUASI' : 'SPRINT ONLINE' }}
                </span>
                <span class="font-bold text-slate-900">{{ $activeSprint->title }}</span>
                @if($activeSprint->mentor_note)
                    <span class="text-slate-400">•</span>
                    <span class="text-slate-500">{{ $activeSprint->mentor_note }}</span>
                @endif
            </div>
            <a href="{{ route('eskul.sprint') }}" class="text-xs font-semibold text-indigo-600 hover:underline shrink-0">
                Sprint &amp; Histori Progres &rarr;
            </a>
        </div>
    @endif

    <!-- TOP FILTER & ACTION BAR -->
    <div class="bg-white border border-slate-200 rounded-2xl p-3.5 sm:p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 shadow-xs">
        <form method="GET" action="{{ route('eskul.index') }}" class="flex flex-wrap items-center gap-2">
            <button
                type="submit"
                name="mine"
                value="{{ $onlyMine ? '0' : '1' }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border transition-all cursor-pointer {{ $onlyMine ? 'bg-slate-900 border-slate-900 text-white shadow-xs' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100' }}"
            >
                <span>Fokus Tugas Saya</span>
                @if($onlyMine) <span>✓</span> @endif
            </button>

            @if($isInternal && $divisions->isNotEmpty())
                <select name="group" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 text-slate-800 text-xs font-semibold rounded-xl px-3 py-1.5 max-w-[175px] truncate">
                    <option value="ALL" {{ $groupFilter === 'ALL' ? 'selected' : '' }}>Semua Kelompok</option>
                    @foreach($divisions as $div)
                        <option value="{{ $div->id }}" {{ (string) $groupFilter === (string) $div->id ? 'selected' : '' }}>{{ $div->code }} • {{ $div->name }}</option>
                    @endforeach
                </select>
            @elseif($membership?->division)
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-800 text-xs font-semibold">
                    <span class="font-mono font-bold">{{ $membership->division->code }}</span>
                    <span class="max-w-[140px] truncate">{{ $membership->division->name }}</span>
                </span>
            @endif

            <select name="role_hint" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium rounded-xl px-3 py-1.5 max-w-[165px] truncate">
                <option value="ALL" {{ $roleFilter === 'ALL' ? 'selected' : '' }}>Semua Penanda Role</option>
                @foreach($devRoles as $dr)
                    <option value="{{ $dr }}" {{ $roleFilter === $dr ? 'selected' : '' }}>{{ $dr }}</option>
                @endforeach
            </select>

            <select name="type" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium rounded-xl px-3 py-1.5 max-w-[155px] truncate">
                <option value="ALL" {{ $typeFilter === 'ALL' ? 'selected' : '' }}>Semua Jenis</option>
                <option value="ENDPOINT" {{ $typeFilter === 'ENDPOINT' ? 'selected' : '' }}>Endpoint API</option>
                <option value="UI_SLICING" {{ $typeFilter === 'UI_SLICING' ? 'selected' : '' }}>UI Slicing</option>
                <option value="GENERAL" {{ $typeFilter === 'GENERAL' ? 'selected' : '' }}>QA &amp; Docs</option>
            </select>

            @if($useCases->isNotEmpty())
                <select name="use_case" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium rounded-xl px-3 py-1.5 max-w-[175px] truncate">
                    <option value="ALL" {{ $useCaseFilter === 'ALL' ? 'selected' : '' }}>Semua Use Case</option>
                    @foreach($useCases as $uc)
                        <option value="{{ $uc->id }}" {{ (string) $useCaseFilter === (string) $uc->id ? 'selected' : '' }}>{{ $uc->code }} • {{ \Illuminate\Support\Str::limit($uc->title, 22) }}</option>
                    @endforeach
                </select>
            @endif

            <select name="user" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium rounded-xl px-3 py-1.5 max-w-[175px] truncate">
                <option value="ALL" {{ $userFilter === 'ALL' ? 'selected' : '' }}>Semua Anggota</option>
                @foreach($members as $mem)
                    @if($mem->user)
                        <option value="{{ $mem->user->id }}" {{ (string) $userFilter === (string) $mem->user->id ? 'selected' : '' }}>
                            {{ $mem->user->displayName() }} ({{ $mem->role ?: 'Belum Onboarding' }})
                        </option>
                    @endif
                @endforeach
            </select>

            @if($onlyMine || ($isInternal && $groupFilter !== 'ALL') || $roleFilter !== 'ALL' || $typeFilter !== 'ALL' || $useCaseFilter !== 'ALL' || $userFilter !== 'ALL')
                <a href="{{ route('eskul.index') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition-colors">
                    <span>&times;</span>
                    <span>Reset Filter</span>
                </a>
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('eskul.obsidian') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200 hover:bg-purple-100 transition-colors">
                <span>Buka Vault Obsidian</span>
            </a>

            @if($canAddAnyTask)
                <button type="button" onclick="openSentryModal('addTaskModal')" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 hover:bg-slate-800 text-white shadow-xs transition-colors cursor-pointer">
                    <span>+ Tambah Tugas</span>
                </button>
            @elseif(!$isInternal)
                <span class="px-3 py-1.5 rounded-xl text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200">
                    Menunggu Penempatan Divisi untuk Tambah Tugas
                </span>
            @endif
        </div>
    </div>

    <!-- 4-COLUMN KANBAN BOARD -->
    @php
        $colConfig = [
            'TODO' => ['title' => 'To Do', 'pill' => 'bg-slate-100 text-slate-700'],
            'IN_PROGRESS' => ['title' => 'Sedang Dikerjakan', 'pill' => 'bg-sky-100 text-sky-800'],
            'REVIEW' => ['title' => 'Butuh Review Mentor', 'pill' => 'bg-amber-100 text-amber-800'],
            'DONE' => ['title' => 'Selesai (Approved)', 'pill' => 'bg-emerald-100 text-emerald-800'],
        ];
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 items-start">
        @foreach($colConfig as $colId => $cfg)
            @php $cards = $columns[$colId] ?? collect(); @endphp
            <div class="flex flex-col bg-slate-100/70 rounded-2xl p-3.5 min-h-[500px] border border-slate-200/60">
                <div class="flex items-center justify-between px-1 mb-3">
                    <div class="flex items-center gap-2">
                        <h3 class="font-bold text-xs text-slate-800 tracking-tight">{{ $cfg['title'] }}</h3>
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-full {{ $cfg['pill'] }}">{{ $cards->count() }}</span>
                    </div>
                </div>

                <div class="space-y-3 flex-1">
                    @forelse($cards as $task)
                        @php
                            $uc = $task->useCase;
                            $assignee = $task->assignee;
                            $div = $task->division;
                            $isStale = $task->isStale();
                            $isBlocked = $task->status === 'BLOCKED';
                            $canTouchDivision = $isInternal
                                || ($membership && ! $membership->needsOnboarding() && (! $project->multi_division_mode || ($membership->division_id !== null && (int) $membership->division_id === (int) $task->division_id)));
                            $canVerifyDivision = $isInternal
                                || ($membership && $membership->can_verify_division && (int) $membership->division_id === (int) $task->division_id);
                        @endphp

                        <div class="bg-white rounded-xl p-3.5 sm:p-4 border transition-all shadow-xs hover:shadow-md {{ $isBlocked ? 'border-rose-300 bg-rose-50/20' : 'border-slate-200/80 hover:border-slate-300' }}">
                            <div class="flex items-start justify-between gap-2 mb-1.5">
                                <div class="text-[10px] font-semibold uppercase tracking-wider flex items-center gap-1 flex-wrap min-w-0">
                                    @if($uc)
                                        <span class="text-slate-400 font-mono shrink-0">{{ $uc->code }}</span>
                                        <span class="text-slate-300">•</span>
                                    @endif
                                    @if($div && $groupFilter === 'ALL')
                                        <span class="bg-slate-100 text-slate-700 px-1.5 py-0.2 rounded font-mono">{{ $div->code }}</span>
                                    @endif
                                    @if($task->role_hint)
                                        <span class="bg-indigo-50 text-indigo-700 px-1.5 py-0.2 rounded font-mono">{{ $task->role_hint }}</span>
                                    @endif
                                </div>

                                @if($isInternal)
                                    <form action="{{ route('eskul.tasks.delete', $task->id) }}" method="POST" onsubmit="return confirm('Hapus tugas ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-slate-300 hover:text-rose-600 text-xs px-1 cursor-pointer" title="Hapus Tugas">&times;</button>
                                    </form>
                                @endif
                            </div>

                            <h4 class="font-semibold text-xs text-slate-900 leading-snug mb-2">
                                {{ $task->title }}
                            </h4>

                            <div class="flex flex-wrap items-center gap-1.5 mb-2.5">
                                @if($task->type === 'ENDPOINT' && $task->endpoint_route)
                                    <div class="font-mono text-[10px] bg-slate-100 text-slate-700 px-2 py-1 rounded-md max-w-full truncate">
                                        <span class="font-bold text-sky-700 mr-1">{{ $task->endpoint_method }}</span>
                                        <span>{{ $task->endpoint_route }}</span>
                                    </div>
                                @elseif($task->type === 'UI_SLICING')
                                    <span class="text-[10px] font-semibold text-indigo-700 bg-indigo-50 border border-indigo-100 px-2 py-0.5 rounded-md">
                                        UI Slicing
                                    </span>
                                @else
                                    <span class="text-[10px] font-semibold text-slate-600 bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-md">
                                        QA / Umum
                                    </span>
                                @endif

                                @if($uc?->obsidian_note)
                                    <a href="{{ route('eskul.obsidian', ['note' => $uc->obsidian_note]) }}" class="text-[10px] font-semibold text-purple-700 bg-purple-50 border border-purple-200/70 px-1.5 py-0.5 rounded-md hover:bg-purple-100">
                                        Vault .md ↗
                                    </a>
                                @endif

                                @if($task->apiContract)
                                    @php
                                        $cSt = $task->apiContract->status ?? 'DRAFT';
                                        $cCls = $cSt === 'LIVE' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($cSt === 'MOCK_READY' ? 'bg-violet-50 text-violet-700 border-violet-200' : 'bg-slate-100 text-slate-600 border-slate-200');
                                    @endphp
                                    <a href="{{ route('eskul.use-cases', ['group' => $div?->id ?? 'ALL']) }}" class="text-[10px] font-mono font-semibold px-1.5 py-0.5 rounded-md border {{ $cCls }}">
                                        API: {{ $cSt }}
                                    </a>
                                @endif
                            </div>

                            @if($isBlocked)
                                <div class="bg-rose-50 border border-rose-200 text-rose-800 text-[11px] p-2 rounded-lg mb-2 leading-snug">
                                    <span class="font-bold">Terkendala:</span> {{ $task->blocker_note }}
                                </div>
                            @endif

                            @if($isStale)
                                <div class="text-[10px] text-orange-700 bg-orange-50 border border-orange-200 px-2 py-0.5 rounded mb-2 font-medium">
                                    ⏱️ Tidak ada update &gt; 48 jam (Stale)
                                </div>
                            @endif

                            @if(!empty($task->github_pr_url))
                                <div class="pt-2 pb-2 border-t border-slate-100 my-1 space-y-1.5 text-[11px]">
                                    <div class="flex flex-wrap items-center justify-between gap-1">
                                        <a href="{{ $task->github_pr_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 font-mono text-[10px] text-slate-600 hover:text-sky-600 bg-slate-100 px-1.5 py-0.5 rounded">
                                            PR #{{ $task->pr_number }} ↗
                                        </a>
                                        @if(!empty($task->integrity_check))
                                            @php $st = $task->integrity_check['status'] ?? 'PASSED'; @endphp
                                            <a href="{{ route('eskul.guardrail', ['group' => $div?->id ?? 'ALL']) }}" class="text-[10px] font-semibold px-1.5 py-0.5 rounded hover:opacity-85 transition {{ $st === 'PASSED' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($st === 'WARNING' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200') }}" title="Lihat detail inspeksi di Guardrail PR">
                                                {{ $st === 'PASSED' ? 'Guardrail PASSED' : ($st === 'WARNING' ? 'AI-Diff Alert!' : 'Guardrail FAILED') }}
                                            </a>
                                        @endif
                                    </div>

                                    @if(!empty($task->integrity_check['violated_files']))
                                        <div class="text-[10px] font-mono text-amber-800 bg-amber-50 border border-amber-200 px-2 py-1 rounded">
                                            Sentuh: {{ implode(', ', $task->integrity_check['violated_files']) }}
                                        </div>
                                    @endif

                                    @if(!empty($task->pr_summary))
                                        <div class="text-[10px] text-slate-600 bg-slate-50 border border-slate-200/80 px-2 py-1 rounded leading-snug">
                                            <strong class="text-slate-700">Ringkas PR:</strong> {{ $task->pr_summary }}
                                        </div>
                                    @endif

                                    @if(!empty($task->division_verified_by_user_id))
                                        <div class="inline-flex items-center gap-1 text-[10px] font-semibold text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded-md">
                                            ✓ Lolos Cek Divisi ({{ $task->divisionVerifier?->displayName() ?? 'Verifikator' }})
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 mt-1">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="text-xs">{{ $assignee?->avatar ?? '👤' }}</span>
                                    <span class="text-[11px] font-medium text-slate-700 truncate">{{ $assignee?->displayName() ?? 'Tanpa PIC' }}</span>
                                </div>

                                <div class="flex items-center gap-1 shrink-0">
                                    @if(! $canTouchDivision)
                                        <span class="text-[10px] text-slate-400 font-mono">{{ $div?->code ?? 'Read-Only' }}</span>
                                    @elseif($task->status === 'TODO')
                                        <form action="{{ route('eskul.tasks.status', $task->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status" value="IN_PROGRESS">
                                            <button type="submit" class="px-2 py-1 text-[10px] font-semibold bg-slate-900 hover:bg-slate-800 text-white rounded-lg cursor-pointer">
                                                Kerjakan
                                            </button>
                                        </form>
                                    @elseif($task->status === 'IN_PROGRESS')
                                        <button type="button" data-task-id="{{ $task->id }}" data-task-title="{{ $task->title }}" onclick="openBlockerModal(this)" class="px-2 py-1 text-[10px] font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg cursor-pointer">
                                            Blocked
                                        </button>
                                        @php $hasFailedPr = ($task->integrity_check['status'] ?? '') === 'FAILED'; @endphp
                                        <button type="button" data-task-id="{{ $task->id }}" data-task-title="{{ $task->title }}" data-pr-url="{{ $task->github_pr_url ?? '' }}" data-pr-summary="{{ $task->pr_summary ?? '' }}" onclick="openSubmitPrModal(this)" class="px-2 py-1 text-[10px] font-semibold {{ $hasFailedPr ? 'bg-rose-600 hover:bg-rose-700' : 'bg-amber-500 hover:bg-amber-600' }} text-white rounded-lg cursor-pointer">
                                            {{ $hasFailedPr ? 'Setor Ulang PR' : 'Setor PR' }}
                                        </button>
                                    @elseif($task->status === 'BLOCKED')
                                        <form action="{{ route('eskul.tasks.status', $task->id) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status" value="IN_PROGRESS">
                                            <button type="submit" class="px-2 py-1 text-[10px] font-semibold bg-sky-600 hover:bg-sky-700 text-white rounded-lg cursor-pointer">
                                                Lanjut Kerja
                                            </button>
                                        </form>
                                    @elseif($task->status === 'REVIEW')
                                        @if($isInternal)
                                            <form action="{{ route('eskul.tasks.status', $task->id) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="status" value="IN_PROGRESS">
                                                <button type="submit" class="px-2 py-1 text-[10px] font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg cursor-pointer">
                                                    Revisi ↩
                                                </button>
                                            </form>
                                            <form action="{{ route('eskul.tasks.status', $task->id) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="status" value="DONE">
                                                <button type="submit" class="px-2 py-1 text-[10px] font-semibold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg cursor-pointer">
                                                    Approve ✓
                                                </button>
                                            </form>
                                        @elseif($canVerifyDivision)
                                            <form action="{{ route('eskul.tasks.status', $task->id) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="status" value="IN_PROGRESS">
                                                <button type="submit" class="px-2 py-1 text-[10px] font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg cursor-pointer">
                                                    Revisi ↩
                                                </button>
                                            </form>
                                            @if(empty($task->division_verified_by_user_id))
                                                <form action="{{ route('eskul.tasks.verify-division', $task->id) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="px-2 py-1 text-[10px] font-semibold bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg cursor-pointer">
                                                        Verifikasi Divisi ✓
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                            <span class="text-[10px] text-amber-700 font-medium">
                                                {{ !empty($task->division_verified_by_user_id) ? 'Menunggu Mentor' : 'Dalam Review' }}
                                            </span>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="h-32 border-2 border-dashed border-slate-200 rounded-xl flex items-center justify-center text-xs text-slate-400">
                            Tidak ada tugas
                        </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- MODAL: SETOR PULL REQUEST + AUTO-GUARDRAIL -->
<div id="submitPrModal" data-sentry-modal class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <form id="submitPrForm" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-5 space-y-4 max-h-[90vh] overflow-y-auto">
        @csrf
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-sm text-slate-900">Setor Pull Request ke Review Mentor</h3>
            <button type="button" onclick="closeSentryModal('submitPrModal')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">&times;</button>
        </div>
        <p class="text-xs text-slate-600" id="submitPrTitle"></p>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Link PR GitHub atau Nomor PR *</label>
            <input type="text" id="submitPrUrlInput" name="github_pr_url" placeholder="Contoh: #21 atau https://github.com/..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" required>
            <p class="text-[11px] text-slate-400 mt-1">Gunakan PR dari repositori GitHub resmi kelompok terkait. Auto-Guardrail memeriksa file fondasi &amp; sensitif.</p>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Ringkasan Perubahan &amp; Uji</label>
            <textarea id="submitPrSummaryInput" name="pr_summary" rows="2" placeholder="File/route apa yang diubah dan sudah dites dengan skenario apa?" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs"></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeSentryModal('submitPrModal')" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white cursor-pointer">Cek Auto-Guardrail &amp; Setor</button>
        </div>
    </form>
</div>

<!-- MODAL: LAPOR KENDALA / BLOCKED -->
<div id="blockerModal" data-sentry-modal class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <form id="blockerForm" method="POST" class="bg-white rounded-2xl border border-rose-200 shadow-xl w-full max-w-md p-5 space-y-4 max-h-[90vh] overflow-y-auto">
        @csrf
        <div class="flex items-center justify-between border-b border-rose-100 pb-3">
            <h3 class="font-bold text-sm text-rose-700">Laporkan Kendala (Blocked)</h3>
            <button type="button" onclick="closeSentryModal('blockerModal')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">&times;</button>
        </div>
        <p class="text-xs text-slate-600" id="blockerTitle"></p>
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Detail Error / Masalah yang Dihadapi *</label>
            <textarea name="blocker_note" rows="3" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs" placeholder="Jelaskan kendala atau pesan error..." required minlength="5"></textarea>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeSentryModal('blockerModal')" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-rose-600 text-white cursor-pointer">Tandai Blocked</button>
        </div>
    </form>
</div>

<!-- MODAL: TAMBAH TUGAS -->
@if($canAddAnyTask)
<div id="addTaskModal" data-sentry-modal class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
    <form action="{{ route('eskul.tasks.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg p-5 space-y-3.5 max-h-[90vh] overflow-y-auto">
        @csrf
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-sm text-slate-900">Tambah Tugas Baru</h3>
            <button type="button" onclick="closeSentryModal('addTaskModal')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">&times;</button>
        </div>

        @if($isInternal)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cakupan Tugas</label>
                    <select name="scope" id="taskScopeSelect" onchange="toggleGroupField()" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-semibold">
                        @if($divisions->isNotEmpty())
                            <option value="ALL_GROUPS">Standar (Semua Divisi)</option>
                        @endif
                        <option value="SINGLE_GROUP" selected>Khusus Divisi / Tugas Projek</option>
                    </select>
                </div>
                @if($divisions->isNotEmpty())
                    <div id="taskGroupWrapper">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Target Divisi</label>
                        <select name="group_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            @foreach($divisions as $div)
                                <option value="{{ $div->id }}" {{ ((string) $groupFilter === (string) $div->id) ? 'selected' : '' }}>
                                    {{ $div->code }} — {{ $div->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        @else
            <input type="hidden" name="scope" value="SINGLE_GROUP">
            <input type="hidden" name="group_id" value="{{ $membership?->division_id }}">
            @if($membership?->division)
                <div class="text-[11px] bg-slate-50 border border-slate-200 text-slate-700 px-3 py-2 rounded-xl flex items-center justify-between">
                    <span>Target Divisi Otomatis:</span>
                    <strong class="font-mono">{{ $membership->division->code }} — {{ $membership->division->name }}</strong>
                </div>
            @endif
        @endif

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Use Case (Opsional)</label>
                <select name="use_case_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                    <option value="">Umum / Tanpa UC</option>
                    @foreach($useCases as $uc)
                        <option value="{{ $uc->id }}">{{ $uc->code }} — {{ \Illuminate\Support\Str::limit($uc->title, 28) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Tugas *</label>
                <select name="type" id="taskTypeSelect" onchange="toggleEndpointFields()" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs" required>
                    <option value="ENDPOINT">ENDPOINT API / Controller</option>
                    <option value="UI_SLICING">UI_SLICING (Blade)</option>
                    <option value="GENERAL">GENERAL / QA</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Tugas *</label>
            <input type="text" name="title" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs" placeholder="Contoh: Endpoint Filter Status Barang" required>
        </div>

        <div id="endpointFields" class="grid grid-cols-3 gap-2">
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Method</label>
                <select name="http_method" class="w-full rounded-xl border border-slate-300 px-2.5 py-2 text-xs font-mono">
                    <option value="GET">GET</option>
                    <option value="POST">POST</option>
                    <option value="PUT">PUT</option>
                    <option value="DELETE">DELETE</option>
                </select>
            </div>
            <div class="col-span-2">
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Route Path</label>
                <input type="text" name="route_path" placeholder="/api/v1/..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Penanda Role</label>
                <select name="role_hint" class="w-full rounded-xl border border-slate-300 px-2 py-2 text-xs font-mono">
                    @foreach($devRoles as $dr)
                        <option value="{{ $dr }}">{{ $dr }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">API Contract</label>
                <select name="contract_id" class="w-full rounded-xl border border-slate-300 px-2 py-2 text-xs">
                    <option value="">Tanpa Kontrak</option>
                    @foreach($apiContracts as $ac)
                        <option value="{{ $ac->id }}">{{ $ac->method }} {{ \Illuminate\Support\Str::limit($ac->path, 22) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Target Sprint</label>
                <select name="sprint_id" class="w-full rounded-xl border border-slate-300 px-2 py-2 text-xs">
                    @foreach($sprints as $sp)
                        <option value="{{ $sp->id }}" {{ $sp->status === 'ACTIVE' ? 'selected' : '' }}>
                            Sprint {{ $sp->week_number }} ({{ $sp->mode === 'OFFLINE_EVALUATION' ? 'Offline' : 'Online' }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeSentryModal('addTaskModal')" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 cursor-pointer">Batal</button>
            <button type="submit" class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white cursor-pointer">Simpan Tugas</button>
        </div>
    </form>
</div>
@endif
@endsection

@push('scripts')
<script>
    function openSubmitPrModal(btn) {
        const taskId = btn.dataset.taskId;
        document.getElementById('submitPrForm').action = `/eskul/tasks/${taskId}/submit-pr`;
        document.getElementById('submitPrTitle').textContent = btn.dataset.taskTitle || '';
        document.getElementById('submitPrUrlInput').value = btn.dataset.prUrl || '';
        document.getElementById('submitPrSummaryInput').value = btn.dataset.prSummary || '';
        openSentryModal('submitPrModal');
    }
    function openBlockerModal(btn) {
        const taskId = btn.dataset.taskId;
        document.getElementById('blockerForm').action = `/eskul/tasks/${taskId}/blocker`;
        document.getElementById('blockerTitle').textContent = btn.dataset.taskTitle || '';
        openSentryModal('blockerModal');
    }
    function toggleGroupField() {
        const el = document.getElementById('taskScopeSelect');
        const wrap = document.getElementById('taskGroupWrapper');
        if (!el || !wrap) return;
        wrap.style.display = el.value === 'ALL_GROUPS' ? 'none' : 'block';
    }
    function toggleEndpointFields() {
        const el = document.getElementById('taskTypeSelect');
        if (!el) return;
        document.getElementById('endpointFields').style.display = el.value === 'ENDPOINT' ? 'grid' : 'none';
    }
    toggleGroupField();
    toggleEndpointFields();
</script>
@endpush
