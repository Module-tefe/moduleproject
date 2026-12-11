@extends('layouts.sentry')

@section('title', 'Vault Obsidian — ' . $project->name)

@section('content')
@php $isInternal = $currentUser->isInternal(); @endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">

    <!-- HEADER -->
    <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs space-y-3">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-purple-100 text-purple-800 border border-purple-200">
                        OBSIDIAN VAULT READER
                    </span>
                    <span class="text-[11px] font-mono px-2 py-0.5 rounded-md {{ $vaultIndex['source'] === 'github' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-600 border border-slate-200' }}">
                        {{ $vaultIndex['source'] === 'github' ? 'Live GitHub: ' . $vaultIndex['repo'] : 'Vault Standar (' . $vaultIndex['repo'] . ')' }}
                    </span>
                </div>
                <h1 class="text-base font-bold text-slate-900 mt-1">Vault Pengetahuan Standar — Proses Bisnis &amp; Aturan Koding</h1>
                <p class="text-xs text-slate-500">
                    Arsitektur <strong>Satu Vault untuk Semua Projek</strong> berisi SOP proses bisnis, alur Git/PR, standar koding Laravel, dan estafet tim (detail Use Case &amp; API Contract dikelola di tab masing-masing projek).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('eskul.obsidian', ['note' => $activeFile['path'] ?? '', 'sync' => 1]) }}" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-50">
                    ↻ Sync dari GitHub
                </a>
                @if($isInternal)
                    <a href="{{ route('eskul.export-obsidian') }}" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-purple-50 border border-purple-200 text-purple-700 hover:bg-purple-100">
                        Tarik Rekap .md &rarr;
                    </a>
                    <button type="button" onclick="document.getElementById('vaultConfigBox').classList.toggle('hidden')" class="px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-900 text-white cursor-pointer">
                        Atur Repo GitHub Vault
                    </button>
                @endif
            </div>
        </div>

        @if(!empty($vaultIndex['error']))
            <div class="bg-amber-50 border border-amber-200 text-amber-800 text-xs px-3 py-2 rounded-xl">
                {{ $vaultIndex['error'] }}
            </div>
        @endif

        @if($isInternal)
            <form id="vaultConfigBox" action="{{ route('eskul.obsidian.config') }}" method="POST" class="hidden pt-3 border-t border-slate-100 grid grid-cols-1 md:grid-cols-12 gap-2 items-end">
                @csrf
                @method('PUT')
                <div class="md:col-span-5">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Repo GitHub Vault Bersama (owner/repo atau URL)</label>
                    <input type="text" name="obsidian_github_repo" value="{{ $project->obsidian_github_repo }}" class="w-full rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-mono" required>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Branch</label>
                    <input type="text" name="obsidian_branch" value="{{ $project->obsidian_branch ?? 'main' }}" class="w-full rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-mono" required>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Subfolder Vault</label>
                    <input type="text" name="obsidian_root_path" value="{{ $project->obsidian_root_path ?? '' }}" class="w-full rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-mono">
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="w-full bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold py-1.5 rounded-xl cursor-pointer">
                        Hubungkan
                    </button>
                </div>
                <div class="md:col-span-12 pt-1">
                    <input type="hidden" name="apply_all_projects" value="0">
                    <label class="inline-flex items-center gap-2 text-[11px] text-slate-600 cursor-pointer">
                        <input type="checkbox" name="apply_all_projects" value="1" checked class="rounded border-slate-300 text-purple-600">
                        <span>Terapkan ke <strong>semua projek</strong> (Arsitektur Satu Vault untuk Semua)</span>
                    </label>
                </div>
            </form>
        @endif
    </div>

    <!-- READER SPLIT LAYOUT -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <aside class="lg:col-span-4 xl:col-span-3 bg-white border border-slate-200 rounded-2xl p-4 shadow-xs space-y-3 lg:sticky lg:top-20">
            <form method="GET" action="{{ route('eskul.obsidian') }}">
                @if($activeFile)
                    <input type="hidden" name="note" value="{{ $activeFile['path'] }}">
                @endif
                <div class="flex gap-1.5">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari catatan .md..." class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-purple-500">
                    @if($search !== '')
                        <a href="{{ route('eskul.obsidian') }}" class="px-2.5 py-1.5 rounded-xl bg-slate-100 text-slate-600 text-xs">Reset</a>
                    @endif
                </div>
            </form>

            <div class="space-y-3 max-h-[65vh] overflow-y-auto pr-1">
                @forelse($folders as $folderName => $items)
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 px-2 mb-1 flex items-center gap-1">
                            <span>📁</span>
                            <span class="truncate">{{ $folderName }}</span>
                        </div>
                        <div class="space-y-0.5">
                            @foreach($items as $item)
                                @php $isActive = $activeFile && $activeFile['path'] === $item['path']; @endphp
                                <a href="{{ route('eskul.obsidian', ['note' => $item['path'], 'q' => $search]) }}" class="block px-2.5 py-1.5 rounded-lg text-xs transition-colors {{ $isActive ? 'bg-purple-50 text-purple-800 font-semibold border border-purple-200' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                    <span class="text-[11px] mr-1 opacity-60">📄</span>{{ $item['title'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="text-xs text-slate-400 py-4 text-center">Catatan tidak ditemukan.</div>
                @endforelse
            </div>
        </aside>

        <article class="lg:col-span-8 xl:col-span-9 bg-white border border-slate-200 rounded-2xl p-6 sm:p-8 shadow-xs min-h-[520px]">
            @if($activeFile)
                <div class="pb-4 mb-5 border-b border-slate-100 space-y-2.5">
                    <div class="flex items-center justify-between flex-wrap gap-2 text-[11px] text-slate-400 font-mono">
                        <span>{{ $activeFile['path'] }}</span>
                        @if($vaultIndex['source'] === 'github')
                            <a href="https://github.com/{{ $vaultIndex['repo'] }}/blob/{{ $vaultIndex['branch'] }}/{{ $activeFile['path'] }}" target="_blank" rel="noopener" class="text-sky-600 hover:underline">
                                Lihat di GitHub ↗
                            </a>
                        @endif
                    </div>

                    @if(!empty($rendered['frontmatter']))
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($rendered['frontmatter'] as $key => $val)
                                <span class="inline-flex items-center gap-1 text-[10px] font-mono bg-slate-100 border border-slate-200 text-slate-700 px-2 py-0.5 rounded-md">
                                    <span class="text-slate-400">{{ $key }}:</span>
                                    <span class="font-semibold">{{ $val }}</span>
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="obsidian-prose">
                    {!! $rendered['html'] !!}
                </div>
            @endif
        </article>
    </div>
</div>
@endsection
