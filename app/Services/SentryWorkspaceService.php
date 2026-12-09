<?php

namespace App\Services;

use App\Models\SentryApiContract;
use App\Models\SentryDivision;
use App\Models\SentryHistory;
use App\Models\SentryProject;
use App\Models\SentryProjectMembership;
use App\Models\SentrySprint;
use App\Models\SentryTask;
use App\Models\SentryUser;
use Database\Seeders\SentrySeeder;
use Illuminate\Support\Collection;

class SentryWorkspaceService
{
    public const AUTH_SESSION_KEY = 'sentry_auth_user_id';
    public const PROJECT_SESSION_KEY = 'sentry_active_project_id';

    public const DEFAULT_PROTECTED_FILES = [
        'bootstrap/app.php',
        'composer.json',
        'package.json',
        'vite.config.js',
        '.env.example',
        'routes/console.php',
    ];

    public const DEFAULT_DEV_ROLES = [
        'FULLSTACK',
        'UI_FE',
        'QA_SUPPORT',
    ];

    public function ensureBootstrapped(): void
    {
        if (request()->attributes->get('sentry_bootstrapped')) {
            return;
        }

        if (! app()->runningUnitTests() && session()->get('sentry_db_bootstrapped') === true) {
            request()->attributes->set('sentry_bootstrapped', true);
            return;
        }

        if (! SentryUser::exists() || ! SentryProject::exists()) {
            (new SentrySeeder())->run();
        }

        request()->attributes->set('sentry_bootstrapped', true);
        if (! app()->runningUnitTests()) {
            session()->put('sentry_db_bootstrapped', true);
        }
    }

    public function currentUser(): ?SentryUser
    {
        $userId = session()->get(self::AUTH_SESSION_KEY);
        if (! $userId) {
            return null;
        }

        $user = SentryUser::where('id', $userId)->where('is_active', true)->first();
        if (! $user) {
            session()->forget([self::AUTH_SESSION_KEY, self::PROJECT_SESSION_KEY]);
            return null;
        }

        return $user;
    }

    public function setCurrentUser(?SentryUser $user): void
    {
        if (! $user) {
            session()->forget([self::AUTH_SESSION_KEY, self::PROJECT_SESSION_KEY]);
            return;
        }

        session()->put(self::AUTH_SESSION_KEY, $user->id);
    }

    /**
     * Resolve projek aktif & daftar projek yang boleh diakses oleh user.
     * Akun .internal mendapat akses penuh semua projek.
     * Akun .tefa terisolasi HANYA ke projek tempat ia memiliki membership aktif.
     *
     * @return array{project: ?SentryProject, membership: ?SentryProjectMembership, availableProjects: Collection<int, SentryProject>, unauthorized: bool}
     */
    public function resolveContext(SentryUser $user, ?int $requestedProjectId = null): array
    {
        if ($user->isInternal()) {
            $availableProjects = SentryProject::with('mentor')->orderByRaw("CASE status WHEN 'ACTIVE' THEN 0 WHEN 'PLANNING' THEN 1 ELSE 2 END")->orderBy('id')->get();
            $targetId = $requestedProjectId ?: (int) session()->get(self::PROJECT_SESSION_KEY, 0);

            $project = $targetId > 0
                ? $availableProjects->firstWhere('id', $targetId)
                : $availableProjects->first();

            if (! $project && $availableProjects->isNotEmpty()) {
                $project = $availableProjects->first();
            }

            if ($project) {
                session()->put(self::PROJECT_SESSION_KEY, $project->id);
            }

            $membership = $project
                ? SentryProjectMembership::where('project_id', $project->id)->where('user_id', $user->id)->first()
                : null;

            return [
                'project' => $project,
                'membership' => $membership,
                'availableProjects' => $availableProjects,
                'unauthorized' => false,
            ];
        }

        // Akun .tefa (non-.internal): STRICT PROJECT ISOLATION
        $memberships = SentryProjectMembership::with(['project.mentor', 'division'])
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->get();

        $availableProjects = $memberships->pluck('project')->filter()->values();

        if ($availableProjects->isEmpty()) {
            return [
                'project' => null,
                'membership' => null,
                'availableProjects' => $availableProjects,
                'unauthorized' => false,
            ];
        }

        if ($requestedProjectId !== null && ! $availableProjects->contains('id', $requestedProjectId)) {
            return [
                'project' => $availableProjects->first(),
                'membership' => $memberships->firstWhere('project_id', $availableProjects->first()->id),
                'availableProjects' => $availableProjects,
                'unauthorized' => true,
            ];
        }

        $targetId = $requestedProjectId ?: (int) session()->get(self::PROJECT_SESSION_KEY, 0);
        $project = $targetId > 0 ? $availableProjects->firstWhere('id', $targetId) : null;
        if (! $project) {
            $project = $availableProjects->first();
        }

        session()->put(self::PROJECT_SESSION_KEY, $project->id);
        $membership = $memberships->firstWhere('project_id', $project->id);

        return [
            'project' => $project,
            'membership' => $membership,
            'availableProjects' => $availableProjects,
            'unauthorized' => false,
        ];
    }

    public function effectiveProtectedFiles(SentryProject $project, ?SentryDivision $division = null): array
    {
        $global = array_values(array_filter(array_map('trim', $project->protected_files ?? self::DEFAULT_PROTECTED_FILES)));
        if (! $division) {
            return array_values(array_unique($global));
        }

        $extra = array_values(array_filter(array_map('trim', $division->extra_protected_files ?? [])));
        $allowed = array_values(array_filter(array_map('trim', $division->allowed_files ?? [])));

        return array_values(array_diff(array_unique(array_merge($global, $extra)), $allowed));
    }

    public function divisionAllowedFiles(?SentryDivision $division = null): array
    {
        if (! $division) {
            return [];
        }

        return array_values(array_filter(array_map('trim', $division->allowed_files ?? [])));
    }

    public function divisionRepo(SentryProject $project, ?SentryDivision $division = null): string
    {
        if ($division && ! empty($division->github_repo)) {
            return trim($division->github_repo);
        }

        return (string) ($project->github_repo ?: 'TefaMajastic/starter-core');
    }

    public function appendHistory(SentryProject $project, array $data): SentryHistory
    {
        return SentryHistory::create([
            'project_id' => $project->id,
            'division_id' => $data['division_id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'task_id' => $data['task_id'] ?? null,
            'sprint_id' => $data['sprint_id'] ?? null,
            'event_type' => $data['event_type'] ?? 'STATUS_CHANGED',
            'title' => $data['title'],
            'detail' => $data['detail'] ?? '',
            'meta' => $data['meta'] ?? null,
        ]);
    }

    public function createDefaultSprints(SentryProject $project): void
    {
        $now = now();
        $defaults = [
            [
                'week_number' => 1,
                'title' => 'Sprint 1 — Fondasi, Koneksi Data & Kontrak Awal',
                'mode' => 'ONLINE',
                'status' => 'ACTIVE',
                'date_label' => $now->copy()->startOfMonth()->format('d M Y'),
                'mentor_note' => 'Sprint Online: Penentuan arsitektur & kontrak awal.',
            ],
            [
                'week_number' => 2,
                'title' => 'Sprint 2 — Implementasi Endpoint & UI',
                'mode' => 'ONLINE',
                'status' => 'PLANNED',
                'date_label' => $now->copy()->startOfMonth()->addWeek()->format('d M Y'),
                'mentor_note' => 'Sprint Online: Implementasi fitur & slicing UI.',
            ],
            [
                'week_number' => 3,
                'title' => 'Sprint 3 — Integrasi & Review PR',
                'mode' => 'ONLINE',
                'status' => 'PLANNED',
                'date_label' => $now->copy()->startOfMonth()->addWeeks(2)->format('d M Y'),
                'mentor_note' => 'Sprint Online: Pengujian lintas divisi & kebersihan PR.',
            ],
            [
                'week_number' => 4,
                'title' => 'Sprint 4 — Evaluasi Bulanan Offline & Estafet Obsidian',
                'mode' => 'OFFLINE_EVALUATION',
                'status' => 'PLANNED',
                'date_label' => $now->copy()->endOfMonth()->previous('Saturday')->format('d M Y'),
                'mentor_note' => 'Evaluasi Offline Akhir Bulan: Demo & estafet dokumentasi Vault.',
            ],
        ];

        foreach ($defaults as $spr) {
            SentrySprint::create(array_merge(['project_id' => $project->id], $spr));
        }
    }

    /**
     * Hitung statistik seluruh divisi dalam 1x query proyek (menghindari N+1 query).
     *
     * @return array<int, array<string, int>>
     */
    public function computeDivisionStatsBatch(
        SentryProject $project,
        Collection $divisions,
        ?Collection $preloadedTasks = null,
        ?Collection $preloadedContracts = null,
    ): array {
        $tasks = $preloadedTasks ?? SentryTask::where('project_id', $project->id)
            ->get(['id', 'division_id', 'assignee_user_id', 'status', 'is_custom_for_division', 'github_pr_url', 'division_verified_by_user_id', 'integrity_check', 'last_updated_at']);

        $contracts = $preloadedContracts ?? SentryApiContract::where('project_id', $project->id)
            ->get(['id', 'provider_division_id', 'status']);

        $tasksByDiv = $tasks->groupBy('division_id');
        $contractsByDiv = $contracts->groupBy('provider_division_id');

        $stats = [];
        foreach ($divisions as $division) {
            $stats[$division->id] = $this->summarizeDivisionStats(
                $tasksByDiv->get($division->id, collect()),
                $contractsByDiv->get($division->id, collect()),
            );
        }

        return $stats;
    }

    public function computeDivisionStats(SentryDivision $division, SentryProject $project): array
    {
        $tasks = SentryTask::where('project_id', $project->id)->where('division_id', $division->id)->get();
        $contracts = SentryApiContract::where('project_id', $project->id)->where('provider_division_id', $division->id)->get();

        return $this->summarizeDivisionStats($tasks, $contracts);
    }

    /**
     * Hitung statistik seluruh anggota proyek dalam 1x query histori + reuse tasks (menghindari N+1 query).
     *
     * @return array<int, array<string, mixed>>
     */
    public function computeMemberStatsBatch(SentryProject $project, ?Collection $preloadedTasks = null): array
    {
        $tasks = $preloadedTasks ?? SentryTask::where('project_id', $project->id)
            ->get(['id', 'assignee_user_id', 'status', 'github_pr_url', 'integrity_check']);

        $histories = SentryHistory::where('project_id', $project->id)
            ->latest('id')
            ->limit(150)
            ->get();

        $tasksByUser = $tasks->groupBy('assignee_user_id');
        $historiesByUser = $histories->groupBy('user_id');

        $userIds = $tasksByUser->keys()->merge($historiesByUser->keys())->filter()->unique();
        $stats = [];
        foreach ($userIds as $userId) {
            $stats[(int) $userId] = $this->summarizeMemberStats(
                $tasksByUser->get($userId, collect()),
                $historiesByUser->get($userId, collect())->take(3)->values(),
            );
        }

        return $stats;
    }

    public function computeMemberStats(SentryUser $user, SentryProject $project): array
    {
        $tasks = SentryTask::where('project_id', $project->id)->where('assignee_user_id', $user->id)->get();
        $recent = SentryHistory::where('project_id', $project->id)
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(3)
            ->get();

        return $this->summarizeMemberStats($tasks, $recent);
    }

    /**
     * @return array<string, int>
     */
    protected function summarizeDivisionStats(Collection $tasks, Collection $contracts): array
    {
        return [
            'total' => $tasks->count(),
            'done' => $tasks->where('status', 'DONE')->count(),
            'review' => $tasks->where('status', 'REVIEW')->count(),
            'in_progress' => $tasks->where('status', 'IN_PROGRESS')->count(),
            'blocked' => $tasks->where('status', 'BLOCKED')->count(),
            'stale' => $tasks->filter->isStale()->count(),
            'custom_count' => $tasks->where('is_custom_for_division', true)->count(),
            'pr_count' => $tasks->filter(fn ($t) => ! empty($t->github_pr_url))->count(),
            'div_verified_count' => $tasks->filter(fn ($t) => ! empty($t->division_verified_by_user_id))->count(),
            'guardrail_warnings' => $tasks->filter(fn ($t) => in_array($t->integrity_check['status'] ?? '', ['WARNING', 'FAILED'], true))->count(),
            'contracts_total' => $contracts->count(),
            'contracts_mock_ready' => $contracts->where('status', 'MOCK_READY')->count(),
            'contracts_live' => $contracts->where('status', 'LIVE')->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function summarizeMemberStats(Collection $tasks, Collection $recent): array
    {
        return [
            'total_tasks' => $tasks->count(),
            'done_tasks' => $tasks->where('status', 'DONE')->count(),
            'pr_submitted' => $tasks->filter(fn ($t) => ! empty($t->github_pr_url))->count(),
            'blocked_count' => $tasks->where('status', 'BLOCKED')->count(),
            'guardrail_warnings' => $tasks->filter(fn ($t) => in_array($t->integrity_check['status'] ?? '', ['WARNING', 'FAILED'], true))->count(),
            'recent_events' => $recent,
        ];
    }
}
