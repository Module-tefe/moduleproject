@extends('layouts.sentry')

@section('title', 'Aturan Auto-Guardrail PR — ' . $project->name)

@section('content')
@php
    $isInternal = $currentUser->isInternal();
    $divisionsById = $divisions->keyBy('id');
@endphp

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <!-- HEADER -->
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="space-y-1.5">
            <div class="inline-flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wider text-indigo-600">
                <span>Pengaturan Auto-Guardrail Hybrid 2 Lapisan</span>
                @if ($groupFilter !== 'ALL' && isset($divisionsById[$groupFilter]))
                    <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700">
                        Filter: {{ $divisionsById[$groupFilter]->code }} — {{ $divisionsById[$groupFilter]->name }}
                    </span>
                @endif
            </div>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Aturan Auto-Guardrail Integritas PR</h1>
            <p class="text-xs text-slate-600 max-w-3xl leading-relaxed">
                Pemeriksaan Guardrail berjalan otomatis saat siswa menekan <strong>Setor PR</strong> di Papan Tugas. Di halaman pengaturan ini Mentor / Guru (<code class="font-mono">.internal</code> / <code class="font-mono">.smk</code>) mengelola file fondasi global &amp; pengecualian per divisi.
            </p>
        </div>
        <div class="shrink-0 flex flex-col items-start lg:items-end gap-1.5">
            <span class="font-mono text-xs bg-slate-50 border border-slate-200 text-slate-700 px-3 py-1.5 rounded-xl">
                Repo Resmi Projek: {{ $project->github_repo }}
            </span>
        </div>
    </div>

    <!-- KONEKTIVITAS REPOSITORI RESMI GITHUB (PARITAS MAJASTIC SENTRY ASLI) -->
    @if ($isInternal)
        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-900">Konektivitas Repositori Resmi GitHub</h2>
                        <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700">
                            {{ $project->github_repo }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">
                        Menguji koneksi live ke repositori GitHub default projek maupun token <code class="font-mono text-slate-700">GITHUB_PAT</code>.
                    </p>
                </div>

                <form action="{{ route('eskul.guardrail.test-connection') }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl transition shadow-xs cursor-pointer">
                        <span>Uji Koneksi GitHub</span>
                    </button>
                </form>
            </div>

            @if ($connectionResult)
                @php
                    $connCls = !empty($connectionResult['success'])
                        ? 'bg-emerald-50 border-emerald-200 text-emerald-950'
                        : (!empty($connectionResult['is_simulated'])
                            ? 'bg-amber-50 border-amber-200 text-amber-950'
                            : 'bg-rose-50 border-rose-200 text-rose-950');
                @endphp
                <div class="rounded-xl border {{ $connCls }} p-4 text-xs space-y-1.5">
                    <div class="font-bold">
                        @if(!empty($connectionResult['success']))
                            ✅ Koneksi Live GitHub Berhasil
                        @elseif(!empty($connectionResult['is_simulated']))
                            ⚠️ Mode Simulasi Aktif
                        @else
                            ❌ Koneksi GitHub Gagal
                        @endif
                    </div>
                    <p>{{ $connectionResult['message'] ?? $connectionResult['error'] ?? '' }}</p>
                    @if(empty($connectionResult['success']))
                        <p class="text-[11px] opacity-80 pt-1">
                            <strong>Cara setting:</strong> Pasang <code class="font-mono bg-white/70 px-1 rounded">GITHUB_PAT=ghp_...</code> (scope <code class="font-mono">repo</code>) di <code class="font-mono bg-white/70 px-1 rounded">.env</code> atau Environment Variables Vercel.
                        </p>
                    @endif
                </div>
            @endif
        </div>
    @endif

    @if ($isInternal)
        <!-- FILTER KELOMPOK -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs flex flex-wrap items-center gap-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 mr-2">Filter Kelompok:</span>
            <a href="{{ route('eskul.guardrail', ['group' => 'ALL']) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border transition {{ $groupFilter === 'ALL' ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                Semua Kelompok
            </a>
            @foreach ($divisions as $div)
                <a href="{{ route('eskul.guardrail', ['group' => $div->id]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-semibold border transition {{ (string) $groupFilter === (string) $div->id ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                    <span class="font-mono">{{ $div->code }}</span>
                    <span>{{ $div->name }}</span>
                </a>
            @endforeach
        </div>
    @endif

    <!-- MONITORING PR PER DIVISI -->
    <section class="space-y-4">
        @forelse ($visibleDivisions as $div)
            @php
                $summary = $groupSummaries[$div->id] ?? ['total' => 0, 'passed' => 0, 'warning' => 0, 'failed' => 0];
                $prTasks = $prTasksByGroup[$div->id] ?? collect();
                $ruleInfo = $effectiveRulesByGroup[$div->id] ?? ['repo' => $project->github_repo];
            @endphp

            <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
                <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md bg-indigo-50 border border-indigo-200 text-indigo-700 font-mono text-xs font-bold">{{ $div->code }}</span>
                        <span class="text-sm font-bold text-slate-900">{{ $div->name }}</span>
                        <span class="font-mono text-[11px] px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-600">
                            {{ $ruleInfo['repo'] }} ({{ $div->repo_branch }})
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">{{ $summary['passed'] }} Passed</span>
                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200">{{ $summary['warning'] }} Warning</span>
                        @if ($summary['failed'] > 0)
                            <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200">{{ $summary['failed'] }} Failed</span>
                        @endif
                        <a href="{{ route('eskul.index', ['group' => $div->id]) }}" class="ml-1 px-2.5 py-0.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700">
                            Papan {{ $div->code }} &rarr;
                        </a>
                    </div>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($prTasks as $t)
                        @php
                            $ic = $t->integrity_check ?? [];
                            $icStatus = $ic['status'] ?? 'PASSED';
                            $icBadge = match ($icStatus) {
                                'PASSED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'WARNING' => 'bg-amber-50 text-amber-800 border-amber-200',
                                default => 'bg-rose-50 text-rose-700 border-rose-200',
                            };
                        @endphp
                        <div class="px-5 py-3.5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-full border text-[11px] font-bold {{ $icBadge }}">{{ $icStatus }}</span>
                                    @if ($t->pr_number)
                                        <a href="{{ $t->github_pr_url ?? '#' }}" target="_blank" rel="noopener noreferrer" class="font-mono text-xs font-bold text-indigo-600 hover:underline">
                                            PR #{{ $t->pr_number }} ↗
                                        </a>
                                    @endif
                                    <span class="text-sm font-semibold text-slate-900">{{ $t->title }}</span>
                                </div>
                                @if (!empty($ic['message']))
                                    <p class="text-xs text-slate-600">{{ $ic['message'] }}</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0 text-xs">
                                <span class="text-slate-500">PIC: <strong class="text-slate-800">{{ $t->assignee?->displayName() ?? '-' }}</strong></span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-700 font-mono text-[11px]">{{ $t->status }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-4 text-xs text-slate-500">Belum ada PR yang disetor pada {{ $div->code }}.</div>
                    @endforelse
                </div>
            </div>
        @empty
            <div class="bg-white border border-dashed border-slate-200 rounded-2xl p-6 text-center text-xs text-slate-500">
                Belum ada divisi terdaftar. PR yang disetor akan tampil per divisi di sini setelah divisi dibuat di <a href="{{ route('eskul.kelompok') }}" class="text-indigo-600 font-semibold hover:underline">Tim &amp; Projek</a>.
            </div>
        @endforelse
    </section>

    <!-- INSPEKTOR PR & PROTEKSI GLOBAL -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl p-5 shadow-xs space-y-4">
            <h2 class="text-sm font-bold text-slate-900">Uji Pemeriksaan Pull Request</h2>
            <form action="{{ route('eskul.guardrail.check') }}" method="POST" class="space-y-2.5">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <select name="group_id" class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800">
                        <option value="">Aturan Global Proyek</option>
                        @foreach ($divisions as $div)
                            <option value="{{ $div->id }}" {{ (string) ($checkResult['group_id'] ?? '') === (string) $div->id ? 'selected' : '' }}>
                                {{ $div->code }} — {{ $div->name }}
                            </option>
                        @endforeach
                    </select>
                    <input type="text" name="pr_input" placeholder="Nomor PR (18, 19) atau URL PR..." class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-2 text-xs font-mono" required>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl cursor-pointer">
                        Periksa PR
                    </button>
                </div>
            </form>

            @if($checkResult)
                @php
                    $st = $checkResult['status'];
                    $boxCls = match ($st) {
                        'PASSED' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                        'WARNING' => 'bg-amber-50 border-amber-200 text-amber-900',
                        default => 'bg-rose-50 border-rose-200 text-rose-900',
                    };
                @endphp
                <div class="rounded-xl border {{ $boxCls }} p-4 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold uppercase tracking-wider">Hasil Inspeksi: {{ $st }} ({{ $checkResult['group_label'] ?? '' }})</span>
                        <span class="font-mono text-[10px] opacity-75">{{ $checkResult['repo'] ?? '' }}</span>
                    </div>
                    <p>{{ $checkResult['message'] }}</p>
                    @if(!empty($checkResult['exempted_files']))
                        <div class="text-[11px] font-mono">Diizinkan via Allowlist Divisi: {{ implode(', ', $checkResult['exempted_files']) }}</div>
                    @endif
                </div>
            @endif
        </div>

        <div class="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-5 shadow-xs space-y-4">
            <h2 class="text-sm font-bold text-slate-900">Lapisan 1: File Fondasi Terproteksi</h2>
            <div class="space-y-1.5">
                @foreach($project->protected_files ?? [] as $file)
                    <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-mono text-slate-800">
                        <span class="truncate">{{ $file }}</span>
                        @if($isInternal)
                            <form action="{{ route('eskul.guardrail.files.remove') }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="filename" value="{{ $file }}">
                                <button type="submit" class="text-slate-400 hover:text-rose-600 font-sans font-bold ml-2 cursor-pointer">&times;</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>

            @if($isInternal)
                <form action="{{ route('eskul.guardrail.files.add') }}" method="POST" class="flex gap-2 pt-2 border-t border-slate-100">
                    @csrf
                    <input type="text" name="filename" placeholder="config/cors.php" class="flex-1 rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-mono" required>
                    <button type="submit" class="px-3 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-xl cursor-pointer">+ Proteksi</button>
                </form>
            @endif
        </div>
    </div>

    <!-- LAPISAN 2 PER KELOMPOK -->
    <section class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs space-y-5">
        <div>
            <h2 class="text-base font-bold text-slate-900">Lapisan 2: Pengecualian &amp; Kunci File per Kelompok</h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Setiap kelompok menggunakan repositori GitHub masing-masing (atau fallback ke repo default projek jika belum diisi) dengan aturan guardrail khusus di bawah.
            </p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse ($visibleDivisions as $div)
                @php $rules = $effectiveRulesByGroup[$div->id]; @endphp
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-3.5">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-indigo-700 font-mono text-xs font-bold">{{ $div->code }}</span>
                            <h3 class="text-sm font-bold text-slate-900">{{ $div->name }}</h3>
                        </div>
                        <div class="text-[11px] text-slate-500 mt-1 font-mono">Repo: <strong>{{ $rules['repo'] }}</strong></div>
                    </div>

                    @if ($isInternal)
                        <form action="{{ route('eskul.guardrail.group.rules', $div->id) }}" method="POST" class="flex gap-1.5">
                            @csrf
                            <input type="hidden" name="action" value="add_allowed">
                            <input type="text" name="filename" placeholder="Izinkan: package.json" class="flex-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-mono" required>
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-700 text-white text-[11px] font-semibold cursor-pointer">+ Izinkan</button>
                        </form>

                        <form action="{{ route('eskul.guardrail.group.rules', $div->id) }}" method="POST" class="flex gap-1.5">
                            @csrf
                            <input type="hidden" name="action" value="add_extra">
                            <input type="text" name="filename" placeholder="Kunci ekstra: routes/web.php" class="flex-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-mono" required>
                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-700 text-white text-[11px] font-semibold cursor-pointer">+ Kunci</button>
                        </form>
                    @endif

                    <div class="flex flex-wrap gap-1.5 text-[11px]">
                        @foreach ($rules['allowed_files'] as $af)
                            <span class="px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-800 font-mono">Allow: {{ $af }}</span>
                        @endforeach
                        @foreach ($rules['extra_protected'] as $ef)
                            <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 font-mono">Lock: {{ $ef }}</span>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 bg-white border border-dashed border-slate-200 rounded-xl p-6 text-center text-xs text-slate-500">
                    Belum ada divisi di projek ini. Pengecualian file per divisi akan tersedia setelah divisi dibuat.
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
