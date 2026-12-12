@extends('layouts.sentry')

@section('title', 'Sprint & Histori — ' . $project->name)

@section('content')
@php $isInternal = $currentUser->isInternal(); @endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-200">
        <div>
            <h1 class="text-lg font-bold text-slate-900 tracking-tight">Sprint Mingguan, Evaluasi Bulanan &amp; Histori Progres</h1>
            <p class="text-xs text-slate-500 mt-1">
                Jadwal sprint dikendalikan Mentor / Guru (<code class="font-mono">.internal</code> / <code class="font-mono">.smk</code>) — minimal <strong>2 Sprint Online</strong> dan maksimal <strong>1 Sprint Offline Akhir Bulan</strong>.
            </p>
        </div>

        <div class="flex items-center gap-2 text-xs shrink-0">
            <span class="px-2.5 py-1 rounded-xl font-semibold {{ $onlineCount >= 2 ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                Online: {{ $onlineCount }}/bln (Min 2)
            </span>
            <span class="px-2.5 py-1 rounded-xl font-semibold {{ $offlineCount <= 1 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                Offline Evaluasi: {{ $offlineCount }}/bln (Maks 1)
            </span>
        </div>
    </div>

    <!-- JADWAL SPRINT -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach($sprints as $spr)
            @php
                $isOffline = $spr->mode === 'OFFLINE_EVALUATION';
                $isActive = $spr->status === 'ACTIVE';
            @endphp
            <div class="bg-white rounded-2xl border {{ $isActive ? 'border-slate-900 ring-1 ring-slate-900/10' : 'border-slate-200' }} p-4 shadow-xs flex flex-col justify-between space-y-3">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded {{ $isOffline ? 'bg-amber-100 text-amber-900 border border-amber-200' : 'bg-sky-50 text-sky-700 border border-sky-200' }}">
                            {{ $isOffline ? 'OFFLINE AKHIR BULAN' : 'SPRINT ONLINE' }}
                        </span>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $isActive ? 'bg-emerald-100 text-emerald-700' : ($spr->status === 'COMPLETED' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600') }}">
                            {{ $spr->status }}
                        </span>
                    </div>

                    <h3 class="font-bold text-xs text-slate-900">{{ $spr->title }}</h3>
                    <div class="text-[11px] font-mono text-slate-400 mt-0.5">Jadwal: {{ $spr->date_label }}</div>
                    <p class="text-xs text-slate-600 mt-2 leading-relaxed">{{ $spr->mentor_note }}</p>
                </div>

                @if($isInternal)
                    @php
                        $sprPayload = [
                            'id' => $spr->id,
                            'title' => $spr->title,
                            'mode' => $spr->mode,
                            'status' => $spr->status,
                            'date_label' => $spr->date_label,
                            'mentor_note' => $spr->mentor_note,
                        ];
                    @endphp
                    <button type="button" data-sprint="{{ json_encode($sprPayload) }}" onclick="openSprintMarkModal(this)" class="w-full py-1.5 rounded-xl text-[11px] font-semibold bg-slate-100 hover:bg-slate-200 text-slate-800 transition-colors cursor-pointer">
                        Ubah Tanda Mentor
                    </button>
                @endif
            </div>
        @endforeach
    </div>

    <!-- REKAP PROGRES PER DIVISI -->
    <div class="space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Evaluasi Bulanan &amp; Estafet — Progres per Divisi / Sub-Website</h2>
                <p class="text-xs text-slate-500">Ringkasan kesiapan API Contract, penyelesaian task, verifikasi divisi, blocker, stale &gt;48 jam, dan Auto-Guardrail PR.</p>
            </div>
        </div>

        <div class="space-y-4">
            @forelse($divisionReports as $rep)
                @php
                    $div = $rep['division'];
                    $st = $rep['stats'];
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                    <div class="p-4 sm:p-5 bg-slate-50/70 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="space-y-2 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-xs font-bold bg-slate-900 text-white px-2 py-0.5 rounded">{{ $div->code }}</span>
                                <h3 class="font-bold text-sm text-slate-900">{{ $div->name }}</h3>
                                <span class="text-xs text-indigo-700 font-semibold">{{ $div->subweb_name ?: $div->focus }}</span>
                                @if($div->database_name)
                                    <span class="font-mono text-[10px] bg-white border border-slate-200 text-slate-600 px-1.5 py-0.5 rounded">{{ $div->database_name }}</span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold">
                                    API LIVE: {{ $st['contracts_live'] }}/{{ $st['contracts_total'] }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-violet-50 border border-violet-200 text-violet-800 font-semibold">
                                    Mock Ready: {{ $st['contracts_mock_ready'] }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-800 font-semibold">
                                    Task DONE: {{ $st['done'] }}/{{ $st['total'] }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-800 font-semibold">
                                    Verifikasi Divisi: {{ $st['div_verified_count'] }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-800 font-semibold">
                                    PR: {{ $st['pr_count'] }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full border font-semibold {{ $st['blocked'] > 0 ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-white border-slate-200 text-slate-600' }}">
                                    Blocked: {{ $st['blocked'] }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full border font-semibold {{ $st['guardrail_warnings'] > 0 ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-white border-slate-200 text-emerald-700' }}">
                                    Auto-Guardrail Alert: {{ $st['guardrail_warnings'] }}
                                </span>
                            </div>
                        </div>

                        <a href="{{ route('eskul.index', ['group' => $div->id]) }}" class="px-3 py-1.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 shrink-0 self-start">
                            Lihat Papan &rarr;
                        </a>
                    </div>

                    <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5">
                        @foreach($rep['members'] as $mp)
                            @php
                                $m = $mp['user'];
                                $mem = $mp['membership'];
                                $ms = $mp['stats'];
                            @endphp
                            <div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="text-lg">{{ $m->avatar }}</span>
                                        <div class="min-w-0">
                                            <div class="font-bold text-xs text-slate-900 truncate">{{ $m->displayName() }}</div>
                                            <div class="text-[10px] font-mono text-slate-500">{{ $mem->role ?: 'ONBOARDING' }}</div>
                                        </div>
                                    </div>
                                    <span class="font-mono text-[11px] font-bold bg-slate-100 text-slate-800 border border-slate-200 px-2 py-0.5 rounded-md shrink-0">
                                        {{ $ms['done_tasks'] }}/{{ $ms['total_tasks'] }} DONE
                                    </span>
                                </div>

                                <div class="grid grid-cols-3 gap-1.5 text-center text-[10px] pt-1">
                                    <div class="p-1.5 rounded-lg bg-slate-50 border border-slate-100">
                                        <div class="font-mono font-bold text-slate-800">{{ $ms['pr_submitted'] }}</div>
                                        <div class="text-slate-400">PR</div>
                                    </div>
                                    <div class="p-1.5 rounded-lg bg-slate-50 border border-slate-100">
                                        <div class="font-mono font-bold {{ $ms['blocked_count'] > 0 ? 'text-rose-600' : 'text-slate-800' }}">{{ $ms['blocked_count'] }}</div>
                                        <div class="text-slate-400">Blocked</div>
                                    </div>
                                    <div class="p-1.5 rounded-lg bg-slate-50 border border-slate-100">
                                        <div class="font-mono font-bold {{ $ms['guardrail_warnings'] > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ $ms['guardrail_warnings'] }}</div>
                                        <div class="text-slate-400">Alert</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="bg-white border border-dashed border-slate-200 rounded-2xl p-6 text-center text-xs text-slate-500">
                    Belum ada divisi yang terbentuk pada projek ini. Rekap progres per divisi akan muncul otomatis setelah divisi &amp; anggota ditambahkan.
                </div>
            @endforelse
        </div>
    </div>

    <!-- TIMELINE HISTORI -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-base font-bold text-slate-900">Timeline Histori Perkembangan Project</h2>
                <p class="text-xs text-slate-500">Catatan kronologis status task, pengajuan PR, API Contract, verifikasi divisi, dan approval Mentor.</p>
            </div>

            <form method="GET" action="{{ route('eskul.sprint') }}" class="flex flex-wrap items-center gap-2">
                @if($isInternal)
                    <select name="group" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium rounded-xl px-3 py-1.5">
                        <option value="ALL" {{ $historyGroupFilter === 'ALL' ? 'selected' : '' }}>Semua Kelompok</option>
                        @foreach($divisions as $div)
                            <option value="{{ $div->id }}" {{ (string) $historyGroupFilter === (string) $div->id ? 'selected' : '' }}>{{ $div->code }} • {{ $div->name }}</option>
                        @endforeach
                    </select>
                @endif
                <select name="event_type" onchange="this.form.submit()" class="bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium rounded-xl px-3 py-1.5">
                    <option value="ALL" {{ $historyTypeFilter === 'ALL' ? 'selected' : '' }}>Semua Aktivitas</option>
                    <option value="TASK_CREATED" {{ $historyTypeFilter === 'TASK_CREATED' ? 'selected' : '' }}>Tugas Dibuat</option>
                    <option value="STATUS_CHANGED" {{ $historyTypeFilter === 'STATUS_CHANGED' ? 'selected' : '' }}>Perubahan Status</option>
                    <option value="CONTRACT_UPDATED" {{ $historyTypeFilter === 'CONTRACT_UPDATED' ? 'selected' : '' }}>Update API Contract</option>
                    <option value="PR_DIV_VERIFIED" {{ $historyTypeFilter === 'PR_DIV_VERIFIED' ? 'selected' : '' }}>Verifikasi Divisi</option>
                    <option value="TASK_APPROVED" {{ $historyTypeFilter === 'TASK_APPROVED' ? 'selected' : '' }}>Disetujui Mentor (DONE)</option>
                    <option value="PR_SUBMITTED" {{ $historyTypeFilter === 'PR_SUBMITTED' ? 'selected' : '' }}>Pengajuan PR &amp; Guardrail</option>
                    <option value="TASK_BLOCKED" {{ $historyTypeFilter === 'TASK_BLOCKED' ? 'selected' : '' }}>Kendala (BLOCKED)</option>
                    <option value="MEMBER_ONBOARDED" {{ $historyTypeFilter === 'MEMBER_ONBOARDED' ? 'selected' : '' }}>Onboarding Anggota</option>
                    <option value="SPRINT_MARKED" {{ $historyTypeFilter === 'SPRINT_MARKED' ? 'selected' : '' }}>Tanda Sprint Mentor</option>
                    <option value="PROJECT_CREATED" {{ $historyTypeFilter === 'PROJECT_CREATED' ? 'selected' : '' }}>Inisiasi Projek</option>
                </select>
            </form>
        </div>

        <div class="space-y-3">
            @forelse($historyFeed as $item)
                @php
                    $badgeCls = match ($item->event_type) {
                        'TASK_APPROVED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'TASK_BLOCKED' => 'bg-rose-50 text-rose-700 border-rose-200',
                        'CONTRACT_UPDATED' => 'bg-violet-50 text-violet-700 border-violet-200',
                        'PR_DIV_VERIFIED' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                        'PR_SUBMITTED' => in_array($item->meta, ['WARNING', 'FAILED'], true)
                            ? 'bg-amber-50 text-amber-800 border-amber-200'
                            : 'bg-sky-50 text-sky-700 border-sky-200',
                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                    };
                @endphp
                <div class="p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/40 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono text-[10px] font-bold px-2 py-0.5 rounded border {{ $badgeCls }}">
                                {{ $item->event_type }}
                            </span>
                            @if($item->division)
                                <span class="font-mono text-[10px] bg-white border border-slate-200 text-slate-700 px-1.5 py-0.5 rounded">
                                    {{ $item->division->name }}
                                </span>
                            @endif
                            <h3 class="font-semibold text-xs text-slate-900">{{ $item->title }}</h3>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">{{ $item->detail }}</p>
                    </div>

                    <div class="text-left sm:text-right shrink-0 text-[11px] text-slate-400">
                        <div class="font-mono">{{ $item->created_at?->format('d M Y, H:i') }}</div>
                        @if($item->actor)
                            <div class="text-slate-600 font-medium mt-0.5">{{ $item->actor->avatar }} {{ $item->actor->displayName() }}</div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-8 text-xs text-slate-400 border-2 border-dashed border-slate-200 rounded-xl">
                    Belum ada histori progres pada filter yang dipilih.
                </div>
            @endforelse
        </div>
    </div>
</div>

@if($isInternal)
    <div id="sprintMarkModal" data-sentry-modal class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs items-center justify-center p-4">
        <form id="sprintMarkForm" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-5 space-y-3.5 max-h-[90vh] overflow-y-auto">
            @csrf
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="font-bold text-sm text-slate-900">Atur Tanda Sprint (<span id="sprintModalTitle"></span>)</h3>
                <button type="button" onclick="closeSentryModal('sprintMarkModal')" class="text-slate-400 hover:text-slate-700 font-bold cursor-pointer">&times;</button>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mode Pertemuan</label>
                    <select name="mode" id="sprintModeInput" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <option value="ONLINE">SPRINT ONLINE</option>
                        <option value="OFFLINE_EVALUATION">OFFLINE EVALUASI</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                    <select name="status" id="sprintStatusInput" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                        <option value="PLANNED">PLANNED</option>
                        <option value="ACTIVE">ACTIVE</option>
                        <option value="COMPLETED">COMPLETED</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal / Pekan</label>
                <input type="text" name="date_label" id="sprintDateInput" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" required>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Fokus Sprint</label>
                <textarea name="mentor_note" id="sprintNoteInput" rows="2" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeSentryModal('sprintMarkModal')" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white cursor-pointer">Simpan Tanda</button>
            </div>
        </form>
    </div>
@endif
@endsection

@push('scripts')
<script>
    function openSprintMarkModal(btn) {
        const sprint = JSON.parse(btn.dataset.sprint || '{}');
        document.getElementById('sprintMarkForm').action = `/eskul/sprint/${sprint.id}/mark`;
        document.getElementById('sprintModalTitle').textContent = sprint.title || '';
        document.getElementById('sprintModeInput').value = sprint.mode || 'ONLINE';
        document.getElementById('sprintStatusInput').value = sprint.status || 'PLANNED';
        document.getElementById('sprintDateInput').value = sprint.date_label || '';
        document.getElementById('sprintNoteInput').value = sprint.mentor_note || '';
        openSentryModal('sprintMarkModal');
    }
</script>
@endpush
