<?php

namespace App\Services;

use App\Models\SentryApiContract;
use App\Models\SentryDivision;
use App\Models\SentryHistory;
use App\Models\SentryProject;
use App\Models\SentryTask;

class ObsidianExportService
{
    public function generateProjectMarkdown(SentryProject $project, SentryWorkspaceService $workspace): string
    {
        $sprints = $project->sprints()->get();
        $activeSprint = $sprints->firstWhere('status', 'ACTIVE') ?? $sprints->first();
        $weekNum = $activeSprint?->week_number ?? 1;
        $dateStr = now()->format('Y-m-d');

        $tasks = SentryTask::with(['assignee', 'division'])
            ->where('project_id', $project->id)
            ->get();

        $doneCount = $tasks->where('status', 'DONE')->count();
        $reviewCount = $tasks->where('status', 'REVIEW')->count();
        $blockedTasks = $tasks->where('status', 'BLOCKED')->values();
        $staleTasks = $tasks->filter->isStale()->values();
        $guardrailWarnings = $tasks->filter(
            fn ($t) => in_array($t->integrity_check['status'] ?? '', ['WARNING', 'FAILED'], true)
        )->values();

        $lines = [];
        $lines[] = '---';
        $lines[] = 'type: monthly-weekly-sprint-review';
        $lines[] = "project: \"{$project->name}\"";
        $lines[] = "project_status: {$project->status}";
        $lines[] = "sprint_week: {$weekNum}";
        $lines[] = 'sprint_mode: ' . ($activeSprint?->mode ?? 'ONLINE');
        $lines[] = "exported_at: {$dateStr}";
        $lines[] = 'tags: [majastic-sentry, sprint-review, project-history]';
        $lines[] = '---';
        $lines[] = '';
        $lines[] = "# Rekap Progres & Estafet Project — {$project->name} (Sprint {$weekNum})";
        $lines[] = '';
        $lines[] = '> [!info] Ringkasan Eksekutif Project';
        $lines[] = '> - Total Task Aktif: **' . $tasks->count() . '**';
        $lines[] = "> - Selesai (Approved): **{$doneCount}** | Butuh Review: **{$reviewCount}**";
        $lines[] = '> - Terkendala (Blocked): **' . $blockedTasks->count() . '** | Stale (>48 jam): **' . $staleTasks->count() . '** | Auto-Guardrail Alert: **' . $guardrailWarnings->count() . '**';
        $lines[] = '';

        $divisions = SentryDivision::where('project_id', $project->id)->get();
        if ($divisions->isNotEmpty()) {
            $lines[] = '## Progres Project & API Contract Per Divisi / Sub-Website';
            $lines[] = '';

            foreach ($divisions as $div) {
                $gs = $workspace->computeDivisionStats($div, $project);
                $subwebLabel = $div->subweb_name ?: $div->focus;
                $dbName = $div->database_name ?: 'db_subweb';
                $lines[] = "### {$div->name} (`{$div->code}` — {$subwebLabel})";
                $lines[] = "- DB Operasional: `{$dbName}` • API LIVE: **{$gs['contracts_live']}/{$gs['contracts_total']}** • Dummy Siap (`MOCK_READY`): **{$gs['contracts_mock_ready']}**";
                $lines[] = "- Task Selesai: **{$gs['done']} / {$gs['total']}** • Verifikasi Divisi: **{$gs['div_verified_count']}** • PR Disetor: **{$gs['pr_count']} PR**";
                $lines[] = "- Review: {$gs['review']} • In Progress: {$gs['in_progress']} • Blocked: {$gs['blocked']} • Stale >48h: {$gs['stale']} • Auto-Guardrail Alert: {$gs['guardrail_warnings']}";
                $lines[] = '';
            }
        }

        $contracts = SentryApiContract::with('providerDivision')->where('project_id', $project->id)->get();
        if ($contracts->isNotEmpty()) {
            $lines[] = '## Status Estafet API Contract Lintas Sub-Website';
            foreach ($contracts as $c) {
                $providerCode = $c->providerDivision?->code ?? '-';
                $lines[] = "- **[{$c->status}]** `{$c->method} {$c->path}` ({$providerCode}) — {$c->name}";
            }
            $lines[] = '';
        }

        $lines[] = '## Histori Perkembangan Project Terbaru';
        $recentHistory = SentryHistory::where('project_id', $project->id)->latest('id')->limit(12)->get();
        if ($recentHistory->isEmpty()) {
            $lines[] = '- Belum ada catatan histori.';
        } else {
            foreach ($recentHistory as $item) {
                $timeStr = $item->created_at?->format('d M H:i') ?? '-';
                $lines[] = "- **[{$timeStr}] {$item->title}** — {$item->detail}";
            }
        }

        $lines[] = '';
        $lines[] = '## Daftar Blocker & Tugas Menggantung (Stale >48 Jam)';
        if ($blockedTasks->isEmpty() && $staleTasks->isEmpty()) {
            $lines[] = '- Tidak ada blocker maupun tugas macet pada siklus saat ini.';
        } else {
            foreach ($blockedTasks as $bt) {
                $assignee = $bt->assignee?->displayName() ?? 'Belum ditugaskan';
                $divName = $bt->division?->name ?? '-';
                $lines[] = "- **[BLOCKED]** `{$bt->title}` ({$divName} / {$assignee}): {$bt->blocker_note}";
            }
            foreach ($staleTasks as $st) {
                $assignee = $st->assignee?->displayName() ?? 'Belum ditugaskan';
                $divName = $st->division?->name ?? '-';
                $lines[] = "- **[STALE >48H]** `{$st->title}` ({$divName} / {$assignee})";
            }
        }

        $lines[] = '';
        $lines[] = '## Peringatan Guardrail PR (AI-Diff Alert)';
        if ($guardrailWarnings->isEmpty()) {
            $lines[] = '- Seluruh PR yang diperiksa aman dari pelanggaran file arsitektur terproteksi.';
        } else {
            foreach ($guardrailWarnings as $gw) {
                $divName = $gw->division?->name ?? '-';
                $st = $gw->integrity_check['status'] ?? 'WARNING';
                $msg = $gw->integrity_check['message'] ?? '';
                $lines[] = "- **[{$st}]** `{$gw->title}` ({$divName}) — PR #{$gw->pr_number}: {$msg}";
            }
        }

        $lines[] = '';
        $lines[] = '## Prompt AI Siap Pakai (Untuk Evaluasi & Estafet di Obsidian)';
        $lines[] = '```text';
        $lines[] = 'Bertindaklah sebagai Engineering Lead & Project Manager.';
        $lines[] = 'Berdasarkan histori perkembangan project dan rekap sprint di atas:';
        $lines[] = '1. Evaluasi laju penyelesaian Use Case & API Contract tiap divisi serta identifikasi bottleneck utama.';
        $lines[] = '2. Susun agenda evaluasi offline akhir bulan (60 menit) berdasarkan daftar blocker, tugas stale >48h, dan peringatan Guardrail AI-Diff.';
        $lines[] = '3. Tentukan catatan estafet backlog untuk siklus berikutnya.';
        $lines[] = '```';

        return implode("\n", $lines);
    }
}
