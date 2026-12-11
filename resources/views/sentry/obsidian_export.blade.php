@extends('layouts.sentry')

@section('title', 'Tarik ke Obsidian — ' . $project->name)

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <h1 class="text-lg font-bold text-slate-900 tracking-tight">Tarik Rekap Sprint, API Contract &amp; Estafet ke Obsidian (.md)</h1>
            <p class="text-xs text-slate-500 mt-1">
                Ekspor rekap progres per divisi / Sub-Website, status API Contract, blocker, stale &gt;48 jam, dan Auto-Guardrail PR ke format Markdown terstruktur.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('eskul.obsidian') }}" class="px-3.5 py-2 bg-purple-50 border border-purple-200 text-purple-700 text-xs font-semibold rounded-xl hover:bg-purple-100">
                &larr; Baca Vault Obsidian
            </a>
            <button type="button" onclick="copyObsidianMarkdown(this)" class="px-4 py-2 bg-white border border-slate-300 text-slate-700 text-xs font-semibold rounded-xl hover:bg-slate-50 shadow-xs cursor-pointer">
                Salin Markdown
            </button>
            <a href="{{ route('eskul.export-obsidian.download') }}" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-xs font-semibold rounded-xl shadow-xs">
                Download File .md
            </a>
        </div>
    </div>

    <!-- WORKFLOW HINTS -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-2">
            <div class="text-xs font-bold text-slate-800">1. Simpan ke Folder Review di Vault Obsidian:</div>
            <div class="font-mono text-xs bg-slate-50 border border-slate-200 text-slate-700 p-2.5 rounded-xl">
                📁 {{ $project->obsidian_github_repo ?: 'obsidian-vault' }}/04_Weekly-Reviews/
            </div>
        </div>
        <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-2">
            <div class="text-xs font-bold text-slate-800">2. Sinkronisasi Balik ke Pembaca Vault Tim:</div>
            <p class="text-xs text-slate-600 leading-relaxed">
                Setelah file <code class="font-mono">.md</code> di-push ke repo vault, seluruh anggota proyek dapat membacanya di tab <a href="{{ route('eskul.obsidian') }}" class="text-purple-700 font-semibold hover:underline">Vault Obsidian</a>.
            </p>
        </div>
    </div>

    <!-- PREVIEW MARKDOWN -->
    <div class="bg-slate-950 rounded-2xl border border-slate-800 overflow-hidden shadow-sm">
        <div class="px-4 py-2.5 bg-slate-900 border-b border-slate-800 flex items-center justify-between text-xs font-mono text-slate-400">
            <span>{{ \Illuminate\Support\Str::slug($project->name) }}-Rekap-{{ now()->format('Y-m-d') }}.md</span>
            <span>Markdown + YAML Frontmatter</span>
        </div>
        <pre id="obsidianMarkdownPreview" class="p-5 overflow-x-auto text-xs font-mono text-slate-100 leading-relaxed">{{ $markdown }}</pre>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function copyObsidianMarkdown(btn) {
        const text = document.getElementById('obsidianMarkdownPreview')?.textContent || '';
        const markDone = () => {
            const old = btn.textContent;
            btn.textContent = 'Tersalin ✓';
            setTimeout(() => { btn.textContent = old; }, 1600);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(markDone).catch(() => fallbackCopyText(text, markDone));
            return;
        }
        fallbackCopyText(text, markDone);
    }

    function fallbackCopyText(text, cb) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
            cb();
        } finally {
            ta.remove();
        }
    }
</script>
@endpush
