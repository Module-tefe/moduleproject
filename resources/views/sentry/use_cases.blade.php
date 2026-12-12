@extends('layouts.sentry')

@section('title', 'Use Case & Endpoint — ' . $project->name)

@section('content')
@php
    $isInternal = $currentUser->isInternal();
    $divisionsById = $divisions->keyBy('id');
    $useCasesById = $useCases->keyBy('id');
    $sharedUseCases = $useCases->whereNull('division_id')->values();
    $masterTables = $project->master_tables ?? [];

    $contractStatusBadge = [
        'DRAFT' => 'bg-slate-100 text-slate-700 border-slate-200',
        'MOCK_READY' => 'bg-violet-50 text-violet-700 border-violet-200',
        'LIVE' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    ];

    $contractStatusLabel = [
        'DRAFT' => 'DRAFT',
        'MOCK_READY' => 'MOCK READY (Dummy Siap)',
        'LIVE' => 'LIVE (API Terverifikasi)',
    ];

    $methodBadgeMap = [
        'GET' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'POST' => 'bg-sky-50 text-sky-700 border-sky-200',
        'PUT' => 'bg-amber-50 text-amber-700 border-amber-200',
        'PATCH' => 'bg-violet-50 text-violet-700 border-violet-200',
        'DELETE' => 'bg-rose-50 text-rose-700 border-rose-200',
    ];
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    {{-- HEADER --}}
    <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="space-y-1.5">
            <div class="inline-flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wider text-indigo-600">
                <span>{{ $project->name }}</span>
                @if ($groupFilter !== 'ALL' && isset($divisionsById[$groupFilter]))
                    <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700">
                        Kelompok: {{ $divisionsById[$groupFilter]->code }} — {{ $divisionsById[$groupFilter]->name }}
                    </span>
                @endif
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                Use Case &amp; Endpoint Registry
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 max-w-3xl leading-relaxed">
                Mentor menetapkan <strong>Use Case kebutuhan sistem</strong> yang berlaku sama untuk semua kelompok. Selanjutnya, setiap kelompok merancang dan mendaftarkan <strong>Endpoint API</strong> mereka sendiri untuk menyelesaikan Use Case tersebut.
            </p>
        </div>
    </div>

    {{-- HUB MASTER DATA --}}
    @if(!empty($masterTables))
        <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <div class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-700 bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-full mb-1">
                        Single Source of Truth • Read-Only untuk Semua Sub-Web
                    </div>
                    <h2 class="text-sm font-bold text-slate-900">Master Tabel Bersama Proyek</h2>
                    <p class="text-xs text-slate-500">Setiap Sub-Website membaca identitas &amp; referensi master secara read-only tanpa membuat ulang tabel induk.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach ($masterTables as $mt)
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <code class="font-mono text-xs font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded-md">
                                {{ $mt['table_name'] }}
                            </code>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-900 text-white">READ-ONLY</span>
                        </div>
                        <div class="text-[11px] font-mono text-emerald-700 bg-white border border-slate-200 px-2.5 py-1 rounded-lg truncate">
                            {{ $mt['endpoint'] }}
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">{{ $mt['purpose'] }}</p>
                        <div class="flex flex-wrap gap-1 pt-1">
                            @foreach ($mt['columns'] ?? [] as $col)
                                <span class="font-mono text-[10px] bg-white border border-slate-200 text-slate-700 px-1.5 py-0.5 rounded">{{ $col }}</span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- BLOK 1: USE CASE BERSAMA PROJEK --}}
    <section class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <div class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-indigo-700 bg-indigo-50 border border-indigo-200 px-2 py-0.5 rounded-full mb-1">
                    Shared Requirement • Berlaku untuk Semua Kelompok
                </div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900">
                    Daftar Use Case Resmi Projek ({{ $sharedUseCases->count() }})
                </h2>
                <p class="text-xs text-slate-500">
                    Semua kelompok wajib memenuhi Use Case di bawah ini dengan merancang endpoint dan arsitektur database mereka masing-masing.
                </p>
            </div>
            @if ($isInternal)
                <button
                    type="button"
                    onclick="openModal('modal-use-case')"
                    class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shrink-0 cursor-pointer"
                >
                    + Tambah Use Case
                </button>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @forelse ($sharedUseCases as $uc)
                @php
                    $ucEndpointCount = $allContracts->where('use_case_id', $uc->id)->count();
                @endphp
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 flex flex-col justify-between gap-3">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-indigo-700 font-mono text-[11px] font-bold shrink-0">{{ $uc->code }}</span>
                                <span class="font-bold text-sm text-slate-900">{{ $uc->title }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-white border border-slate-200 text-[10px] font-semibold text-slate-600 shrink-0">
                                {{ $ucEndpointCount }} Endpoint terdaftar
                            </span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line">{{ $uc->business_goal }}</p>
                    </div>

                    @if ($isInternal)
                        <div class="flex items-center justify-end pt-2 border-t border-slate-200/70">
                            <form action="{{ route('eskul.use-cases.destroy', $uc->id) }}" method="POST" onsubmit="return confirm('Hapus Use Case {{ $uc->code }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2 py-1 rounded-lg text-[11px] font-semibold text-rose-600 hover:bg-rose-50 border border-transparent hover:border-rose-200 cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="md:col-span-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/50 p-6 text-center text-xs text-slate-500">
                    Belum ada Use Case bersama pada projek ini. @if($isInternal) Klik <strong>+ Tambah Use Case</strong> di kanan atas blok ini untuk menambahkan kebutuhan sistem pertama. @else Mentor sedang menyiapkan daftar Use Case. @endif
                </div>
            @endforelse
        </div>
    </section>

    {{-- FILTER KELOMPOK & STATUS ENDPOINT --}}
    <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        @if ($isInternal)
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 mr-1">Kelompok:</span>
                <a
                    href="{{ route('eskul.use-cases', ['group' => 'ALL', 'contract_status' => $statusFilter]) }}"
                    class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition {{ $groupFilter === 'ALL' ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}"
                >
                    Semua Kelompok
                </a>
                @foreach ($divisions as $div)
                    @php
                        $isActive = (string) $groupFilter === (string) $div->id;
                    @endphp
                    <a
                        href="{{ route('eskul.use-cases', ['group' => $div->id, 'contract_status' => $statusFilter]) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border transition {{ $isActive ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}"
                    >
                        <span class="font-mono {{ $isActive ? 'text-indigo-200' : 'text-indigo-600' }}">{{ $div->code }}</span>
                        <span>{{ $div->name }}</span>
                    </a>
                @endforeach
            </div>
        @elseif($membership?->division)
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Ruang Kerja:</span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-800 text-xs font-semibold">
                    <span class="font-mono font-bold">{{ $membership->division->code }}</span>
                    <span>{{ $membership->division->name }}</span>
                </span>
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 mr-1">Status Endpoint:</span>
            @foreach (['ALL' => 'Semua', 'DRAFT' => 'DRAFT', 'MOCK_READY' => 'MOCK READY', 'LIVE' => 'LIVE'] as $stKey => $stText)
                <a
                    href="{{ route('eskul.use-cases', ['group' => $groupFilter, 'contract_status' => $stKey]) }}"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition {{ $statusFilter === $stKey ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}"
                >
                    {{ $stText }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- BLOK 2: ENDPOINT RANCANGAN PER KELOMPOK --}}
    <div class="space-y-6">
        @forelse ($visibleDivisions as $div)
            @php
                $isMyDiv = $membership && (int) $membership->division_id === (int) $div->id;
                $canManageContracts = $isInternal
                    || ($membership && ! $membership->needsOnboarding() && (int) $membership->division_id === (int) $div->id);

                $divUseCases = $useCases->where('division_id', $div->id)->values();
                $availableUseCases = $sharedUseCases->concat($divUseCases)->values();
                $divContracts = $contracts->where('provider_division_id', $div->id)->values();
                $consumedContracts = $allContracts->filter(function ($c) use ($div) {
                    $consumers = array_map('intval', $c->consumer_division_ids ?? []);
                    return (int) $c->provider_division_id !== (int) $div->id && in_array((int) $div->id, $consumers, true);
                })->values();
            @endphp

            <section class="bg-white border {{ $isMyDiv ? 'border-emerald-300 ring-1 ring-emerald-200/70' : 'border-slate-200' }} rounded-2xl overflow-hidden shadow-xs">
                <div class="p-5 sm:p-6 bg-slate-50/80 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white font-mono text-xs font-bold">{{ $div->code }}</span>
                            <h2 class="text-lg font-bold text-slate-900">{{ $div->name }}</h2>
                            @if ($isMyDiv)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 border border-emerald-200 text-emerald-700 text-[11px] font-semibold">Kelompokmu</span>
                            @endif
                        </div>

                        @if($div->focus || $div->subweb_name)
                            <div class="text-xs text-slate-600">
                                @if($div->subweb_name)<strong class="text-slate-900">{{ $div->subweb_name }}</strong> @endif
                                @if($div->focus)— {{ $div->focus }}@endif
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center gap-2 text-[11px] font-mono">
                            @if($div->github_repo)
                                <a href="https://github.com/{{ $div->github_repo }}" target="_blank" rel="noopener noreferrer" class="px-2 py-0.5 rounded bg-white border border-slate-200 text-indigo-700 hover:underline">
                                    repo: {{ $div->github_repo }} ↗
                                </a>
                            @endif
                            @if($div->subweb_domain)
                                <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700">🌐 {{ $div->subweb_domain }}</span>
                            @endif
                            @if($div->database_name)
                                <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800">🗄️ DB: {{ $div->database_name }}</span>
                            @endif
                            @if($div->api_prefix)
                                <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-indigo-700">Prefix: {{ $div->api_prefix }}</span>
                            @endif
                            @if($div->repo_branch)
                                <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600">branch: {{ $div->repo_branch }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('eskul.index', ['group' => $div->id]) }}" class="px-3 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-slate-800 text-xs font-semibold transition">
                            Buka Papan {{ $div->code }} &rarr;
                        </a>
                        @if ($canManageContracts)
                            <button
                                type="button"
                                data-group-id="{{ $div->id }}"
                                data-group-label="{{ $div->code }} — {{ $div->name }}"
                                data-api-prefix="{{ $div->api_prefix ?: '/api/v1' }}"
                                data-use-cases="{{ json_encode($availableUseCases->map(fn ($u) => ['id' => $u->id, 'label' => $u->code . ' — ' . $u->title])->values()) }}"
                                onclick="openAddContractModalFromBtn(this)"
                                class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold transition cursor-pointer shadow-xs"
                            >
                                + Daftarkan Endpoint {{ $div->code }}
                            </button>
                        @endif
                    </div>
                </div>

                <div class="p-5 sm:p-6 space-y-5">
                    {{-- Use Case Khusus Kelompok (jika ada tambahan dari mentor) --}}
                    @if ($divUseCases->isNotEmpty())
                        <div class="space-y-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Use Case Tambahan {{ $div->code }}</h3>
                            <div class="grid grid-cols-1 gap-3">
                                @foreach ($divUseCases as $uc)
                                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2">
                                                <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 text-indigo-700 font-mono text-[11px] font-bold">{{ $uc->code }}</span>
                                                <span class="font-bold text-sm text-slate-900">{{ $uc->title }}</span>
                                            </div>
                                            <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line">{{ $uc->business_goal }}</p>
                                        </div>
                                        @if ($isInternal)
                                            <div class="flex items-center gap-2 shrink-0">
                                                <form action="{{ route('eskul.use-cases.destroy', $uc->id) }}" method="POST" onsubmit="return confirm('Hapus Use Case {{ $uc->code }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="px-2 py-1 rounded-lg text-[11px] font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus</button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- API Contracts / Endpoints --}}
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                                Endpoint &amp; API Contract {{ $div->code }} ({{ $divContracts->count() }})
                            </h3>
                            <span class="text-[11px] text-slate-400">JSON Dummy (<code class="font-mono">MOCK_READY</code>) siap dipakai FE sebelum backend selesai.</span>
                        </div>

                        @forelse ($divContracts as $contract)
                            @php
                                $cMethod = strtoupper($contract->method);
                                $cStatus = $contract->status;
                                $mCls = $methodBadgeMap[$cMethod] ?? 'bg-slate-100 text-slate-700 border-slate-200';
                                $sCls = $contractStatusBadge[$cStatus] ?? $contractStatusBadge['DRAFT'];
                                $sLabel = $contractStatusLabel[$cStatus] ?? $cStatus;
                                $consumers = array_map('intval', $contract->consumer_division_ids ?? []);
                            @endphp

                            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden shadow-2xs">
                                <div class="p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 bg-slate-50/40">
                                    <div class="space-y-1.5 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2 py-0.5 rounded border font-mono text-[11px] font-bold {{ $mCls }}">{{ $cMethod }}</span>
                                            <code class="text-xs font-mono font-semibold text-slate-900 bg-slate-100 px-2 py-0.5 rounded border border-slate-200 break-all">{{ $contract->path }}</code>
                                            <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold {{ $sCls }}">{{ $sLabel }}</span>
                                            <span class="font-mono text-[10px] bg-white border border-slate-200 text-slate-600 px-1.5 py-0.5 rounded">{{ $contract->version }}</span>
                                            @if ($contract->useCase)
                                                <span class="font-mono text-[10px] text-slate-400">{{ $contract->useCase->code }}</span>
                                            @endif
                                        </div>

                                        <div class="text-sm font-bold text-slate-900">{{ $contract->name }}</div>

                                        <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-600">
                                            <span>Auth: <code class="font-mono text-slate-800">{{ $contract->auth_type }}</code></span>
                                            <span class="text-slate-300">•</span>
                                            <span>Provider: <strong class="font-mono text-indigo-700">{{ $div->code }}</strong></span>
                                            <span class="text-slate-300">&rarr;</span>
                                            <span>Dikonsumsi:
                                                @forelse ($consumers as $cid)
                                                    @php $cDiv = $divisionsById[$cid] ?? null; @endphp
                                                    @if ($cDiv)
                                                        <span class="font-mono text-[10px] bg-indigo-50 text-indigo-700 border border-indigo-200 px-1.5 py-0.5 rounded">{{ $cDiv->code }}</span>
                                                    @endif
                                                @empty
                                                    <span class="text-slate-400">Internal UI/FE {{ $div->code }}</span>
                                                @endforelse
                                            </span>
                                        </div>

                                        @if (!empty($contract->breaking_note))
                                            <div class="text-[11px] text-amber-800 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-lg inline-block mt-1">
                                                ℹ️ {{ $contract->breaking_note }}
                                            </div>
                                        @endif
                                    </div>

                                    @if ($canManageContracts)
                                        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                            @foreach (['DRAFT' => 'Draft', 'MOCK_READY' => 'Mock Ready', 'LIVE' => 'Live'] as $targetSt => $btnLabel)
                                                @if ($cStatus !== $targetSt)
                                                    <form action="{{ route('eskul.contracts.status', $contract->id) }}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="status" value="{{ $targetSt }}">
                                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[11px] font-semibold text-slate-700 cursor-pointer">
                                                            Set {{ $btnLabel }}
                                                        </button>
                                                    </form>
                                                @endif
                                            @endforeach

                                            @php
                                                $contractPayload = [
                                                    'id' => $contract->id,
                                                    'name' => $contract->name,
                                                    'method' => $cMethod,
                                                    'path' => $contract->path,
                                                    'auth_type' => $contract->auth_type,
                                                    'status' => $cStatus,
                                                    'version' => $contract->version,
                                                    'consumer_group_ids' => $consumers,
                                                    'request_example' => $contract->request_example ?? '{}',
                                                    'response_success_example' => $contract->response_success_example ?? '{}',
                                                    'response_error_example' => $contract->response_error_example ?? '{}',
                                                    'breaking_note' => $contract->breaking_note ?? '',
                                                    'group_label' => $div->code . ' — ' . $div->name,
                                                ];
                                            @endphp
                                            <button
                                                type="button"
                                                data-contract="{{ json_encode($contractPayload) }}"
                                                onclick="openEditContractModalFromBtn(this)"
                                                class="px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-semibold cursor-pointer"
                                            >
                                                Edit Kontrak
                                            </button>
                                        </div>
                                    @endif
                                </div>

                                <details class="border-t border-slate-100" {{ $cStatus !== 'DRAFT' ? 'open' : '' }}>
                                    <summary class="px-4 py-2 text-[11px] font-semibold text-slate-600 bg-slate-50/70 hover:bg-slate-100/70 cursor-pointer select-none flex items-center justify-between">
                                        <span>Lihat Request &amp; Response JSON Contract</span>
                                        <span class="text-slate-400 font-mono">klik untuk buka/tutup</span>
                                    </summary>

                                    <div class="p-4 grid grid-cols-1 lg:grid-cols-2 gap-4 bg-white">
                                        <div class="space-y-1.5">
                                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Request Contract</div>
                                            <pre class="rounded-xl bg-slate-900 text-slate-100 p-3 text-[11px] font-mono overflow-x-auto leading-relaxed"><code>{{ $contract->request_example ?? '{}' }}</code></pre>
                                            <div class="text-[11px] font-bold uppercase tracking-wider text-rose-600 pt-2">Contoh Error Response</div>
                                            <pre class="rounded-xl bg-rose-950 text-rose-100 p-3 text-[11px] font-mono overflow-x-auto leading-relaxed"><code>{{ $contract->response_error_example ?? '{}' }}</code></pre>
                                        </div>

                                        <div class="space-y-1.5">
                                            <div class="flex items-center justify-between">
                                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Response 200 OK (JSON Dummy)</span>
                                                <button
                                                    type="button"
                                                    data-json="{{ $contract->response_success_example ?? '{}' }}"
                                                    onclick="copyDummyJson(this)"
                                                    class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-[11px] font-semibold cursor-pointer"
                                                >
                                                    Salin JSON Dummy
                                                </button>
                                            </div>
                                            <pre class="rounded-xl bg-slate-900 text-emerald-300 p-3 text-[11px] font-mono overflow-x-auto leading-relaxed"><code>{{ $contract->response_success_example ?? '{}' }}</code></pre>
                                        </div>
                                    </div>
                                </details>
                            </div>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-400">
                                Belum ada API Contract untuk {{ $div->code }}.
                            </div>
                        @endforelse
                    </div>

                    @if ($consumedContracts->isNotEmpty())
                        <div class="pt-3 border-t border-slate-100 space-y-2">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                                API Sub-Web Lain yang Dikonsumsi oleh {{ $div->code }} ({{ $consumedContracts->count() }})
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                @foreach ($consumedContracts as $cc)
                                    @php
                                        $prov = $cc->providerDivision;
                                        $ccStatusCls = $contractStatusBadge[$cc->status] ?? $contractStatusBadge['DRAFT'];
                                    @endphp
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                    Dari {{ $prov?->code ?? '-' }}
                                                </span>
                                                <code class="font-mono text-[11px] text-slate-900 font-semibold truncate">{{ $cc->method }} {{ $cc->path }}</code>
                                            </div>
                                            <div class="text-[11px] text-slate-600 truncate mt-0.5">{{ $cc->name }}</div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold shrink-0 {{ $ccStatusCls }}">
                                            {{ $cc->status }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        @empty
            <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center text-xs text-slate-500">
                Belum ada divisi atau kontrak API terdaftar pada proyek ini. Mentor (<code class="font-mono">.internal</code>) dapat menambahkannya di menu <a href="{{ route('eskul.kelompok') }}" class="text-indigo-600 font-semibold hover:underline">Tim &amp; Projek</a>.
            </div>
        @endforelse
    </div>
</div>

{{-- MODAL: TAMBAH USE CASE (.internal) --}}
@if ($isInternal)
<div id="modal-use-case" data-sentry-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="w-full max-w-lg bg-white border border-slate-200 rounded-2xl shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">Tambah Use Case Projek</h3>
            <button type="button" onclick="closeModal('modal-use-case')" class="text-slate-500 hover:text-slate-900 text-xs font-semibold cursor-pointer">Tutup</button>
        </div>
        <form method="POST" action="{{ route('eskul.use-cases.store') }}" class="p-6 space-y-3.5">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Berlaku Untuk</label>
                    <select name="group_id" class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs">
                        <option value="">Semua Kelompok (Use Case Bersama)</option>
                        @foreach ($divisions as $div)
                            <option value="{{ $div->id }}">Khusus {{ $div->code }} — {{ $div->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Use Case</label>
                    <input type="text" name="code" required placeholder="Contoh: UC-ASET-02" class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Use Case</label>
                <input type="text" name="title" required placeholder="Contoh: Audit Stok & Mutasi Gudang" class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Target Bisnis &amp; Aturan Logika / Perhitungan</label>
                <textarea name="business_goal" rows="3" required placeholder="Jelaskan kebutuhan sistem beserta rumus/batasan logika yang wajib dihitung oleh kelompok..." class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs"></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-use-case')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Simpan Use Case</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- MODAL: BUAT API CONTRACT BARU --}}
<div id="modal-add-contract" data-sentry-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="w-full max-w-2xl bg-white border border-slate-200 rounded-2xl shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
            <h3 class="text-sm font-bold text-slate-900">Daftarkan Endpoint &amp; API Contract (<span id="add-contract-group-label" class="text-indigo-700"></span>)</h3>
            <button type="button" onclick="closeModal('modal-add-contract')" class="text-slate-500 hover:text-slate-900 text-xs font-semibold cursor-pointer">Tutup</button>
        </div>
        <form method="POST" action="{{ route('eskul.contracts.store') }}" class="p-6 space-y-3.5 overflow-y-auto">
            @csrf
            <input type="hidden" name="provider_group_id" id="add-contract-provider-id">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Use Case Terkait</label>
                    <select name="use_case_id" id="add-contract-uc-select" class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs"></select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama API Contract</label>
                    <input type="text" name="name" required class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Method</label>
                    <select name="method" class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono">
                        <option value="GET">GET</option>
                        <option value="POST">POST</option>
                        <option value="PUT">PUT</option>
                        <option value="PATCH">PATCH</option>
                        <option value="DELETE">DELETE</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Endpoint Path</label>
                    <input type="text" name="path" id="add-contract-path" required class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status Awal</label>
                    <select name="status" class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-semibold">
                        <option value="DRAFT">DRAFT</option>
                        <option value="MOCK_READY" selected>MOCK_READY</option>
                        <option value="LIVE">LIVE</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Skema Auth</label>
                    <input type="text" name="auth_type" value="Bearer Token (Corpo SSO)" required class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Versi</label>
                    <input type="text" name="version" value="v1.0" class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
            </div>

            @if ($isInternal)
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Divisi Konsumen (Opsional)</label>
                    <div class="flex flex-wrap gap-3 pt-1">
                        @foreach ($divisions as $cg)
                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-700">
                                <input type="checkbox" name="consumer_group_ids[]" value="{{ $cg->id }}" class="rounded border-slate-300">
                                <span class="font-mono font-semibold">{{ $cg->code }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Request JSON Example</label>
                    <textarea name="request_example" rows="4" class="w-full rounded-xl bg-slate-900 text-slate-100 border border-slate-700 px-3 py-2 text-[11px] font-mono">{}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Response 200 OK (JSON Dummy) *</label>
                    <textarea name="response_success_example" rows="4" required class="w-full rounded-xl bg-slate-900 text-emerald-300 border border-slate-700 px-3 py-2 text-[11px] font-mono">{"status": "ok", "data": {}}</textarea>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Contoh Error Response</label>
                <textarea name="response_error_example" rows="2" class="w-full rounded-xl bg-rose-950 text-rose-100 border border-rose-800 px-3 py-2 text-[11px] font-mono">{"status": "error"}</textarea>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-add-contract')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Simpan Kontrak API</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: EDIT API CONTRACT --}}
<div id="modal-edit-contract" data-sentry-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="w-full max-w-2xl bg-white border border-slate-200 rounded-2xl shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between shrink-0">
            <h3 class="text-sm font-bold text-slate-900">Edit API Contract (<span id="edit-contract-group-label" class="text-indigo-700"></span>)</h3>
            <button type="button" onclick="closeModal('modal-edit-contract')" class="text-slate-500 hover:text-slate-900 text-xs font-semibold cursor-pointer">Tutup</button>
        </div>
        <form id="form-edit-contract" method="POST" action="" class="p-6 space-y-3.5 overflow-y-auto">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama API Contract</label>
                <input type="text" name="name" id="edit-c-name" required class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Method</label>
                    <select name="method" id="edit-c-method" class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono">
                        <option value="GET">GET</option>
                        <option value="POST">POST</option>
                        <option value="PUT">PUT</option>
                        <option value="PATCH">PATCH</option>
                        <option value="DELETE">DELETE</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Endpoint Path</label>
                    <input type="text" name="path" id="edit-c-path" required class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                    <select name="status" id="edit-c-status" class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-semibold">
                        <option value="DRAFT">DRAFT</option>
                        <option value="MOCK_READY">MOCK_READY</option>
                        <option value="LIVE">LIVE</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Skema Auth</label>
                    <input type="text" name="auth_type" id="edit-c-auth" required class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Versi</label>
                    <input type="text" name="version" id="edit-c-version" class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs font-mono">
                </div>
            </div>

            @if ($isInternal)
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Divisi Konsumen (Opsional)</label>
                    <div class="flex flex-wrap gap-3 pt-1">
                        @foreach ($divisions as $cg)
                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-700">
                                <input type="checkbox" name="consumer_group_ids[]" value="{{ $cg->id }}" class="rounded border-slate-300 edit-consumer-checkbox">
                                <span class="font-mono font-semibold">{{ $cg->code }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Request JSON Example</label>
                    <textarea name="request_example" id="edit-c-req" rows="4" class="w-full rounded-xl bg-slate-900 text-slate-100 border border-slate-700 px-3 py-2 text-[11px] font-mono"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Response 200 OK (JSON Dummy) *</label>
                    <textarea name="response_success_example" id="edit-c-res" rows="4" required class="w-full rounded-xl bg-slate-900 text-emerald-300 border border-slate-700 px-3 py-2 text-[11px] font-mono"></textarea>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Contoh Error Response</label>
                <textarea name="response_error_example" id="edit-c-err" rows="2" class="w-full rounded-xl bg-rose-950 text-rose-100 border border-rose-800 px-3 py-2 text-[11px] font-mono"></textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Perubahan (Opsional)</label>
                <input type="text" name="breaking_note" id="edit-c-note" class="w-full rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs">
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="closeModal('modal-edit-contract')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    const EDIT_CONTRACT_URL_TEMPLATE = @json(route('eskul.contracts.update', ['contractId' => '__CID__']));

    function openModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        el.classList.remove('flex');
    }

    function openAddContractModalFromBtn(btn) {
        document.getElementById('add-contract-provider-id').value = btn.dataset.groupId;
        document.getElementById('add-contract-group-label').textContent = btn.dataset.groupLabel;
        document.getElementById('add-contract-path').value = (btn.dataset.apiPrefix || '/api/v1') + '/';

        const select = document.getElementById('add-contract-uc-select');
        select.innerHTML = '<option value="">Umum / Tanpa Use Case</option>';
        const ucs = JSON.parse(btn.dataset.useCases || '[]');
        ucs.forEach((u) => {
            const opt = document.createElement('option');
            opt.value = u.id;
            opt.textContent = u.label;
            select.appendChild(opt);
        });
        openModal('modal-add-contract');
    }

    function openEditContractModalFromBtn(btn) {
        const c = JSON.parse(btn.dataset.contract || '{}');
        const form = document.getElementById('form-edit-contract');
        form.action = EDIT_CONTRACT_URL_TEMPLATE.replace('__CID__', encodeURIComponent(c.id));
        document.getElementById('edit-contract-group-label').textContent = c.group_label || '';
        document.getElementById('edit-c-name').value = c.name || '';
        document.getElementById('edit-c-method').value = c.method || 'GET';
        document.getElementById('edit-c-path').value = c.path || '';
        document.getElementById('edit-c-status').value = c.status || 'DRAFT';
        document.getElementById('edit-c-auth').value = c.auth_type || '';
        document.getElementById('edit-c-version').value = c.version || 'v1.0';
        document.getElementById('edit-c-req').value = c.request_example || '{}';
        document.getElementById('edit-c-res').value = c.response_success_example || '{}';
        document.getElementById('edit-c-err').value = c.response_error_example || '{}';
        document.getElementById('edit-c-note').value = c.breaking_note || '';

        const selectedConsumers = (c.consumer_group_ids || []).map(Number);
        document.querySelectorAll('.edit-consumer-checkbox').forEach((cb) => {
            cb.checked = selectedConsumers.includes(Number(cb.value));
        });
        openModal('modal-edit-contract');
    }

    function copyDummyJson(btn) {
        const txt = btn.dataset.json || '{}';
        const markDone = () => {
            const old = btn.textContent;
            btn.textContent = 'JSON Tersalin ✓';
            setTimeout(() => { btn.textContent = old; }, 1600);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(txt).then(markDone).catch(() => {});
            return;
        }
        const ta = document.createElement('textarea');
        ta.value = txt;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); markDone(); } finally { ta.remove(); }
    }
</script>
@endsection
