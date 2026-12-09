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
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class SentryWorkspaceService
{
    public const AUTH_SESSION_KEY = 'sentry_auth_user_id';
    public const AUTH_SNAPSHOT_KEY = 'sentry_auth_snapshot';
    public const PROJECT_SESSION_KEY = 'sentry_active_project_id';
    public const REMEMBER_COOKIE_NAME = 'majastic_sso_remember';
    public const REMEMBER_COOKIE_MINUTES = 43200; // 30 hari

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
        if ($userId) {
            $user = SentryUser::where('id', $userId)->where('is_active', true)->first();
            if ($user) {
                if (! session()->has(self::AUTH_SNAPSHOT_KEY)) {
                    $this->storeSessionSnapshot($user);
                }

                return $user;
            }

            session()->forget([self::AUTH_SESSION_KEY, self::PROJECT_SESSION_KEY, self::AUTH_SNAPSHOT_KEY]);
        }

        return $this->restoreUserFromRememberCookie();
    }

    /**
     * Pulihkan sesi SSO terpadu secara otomatis dari cookie cache persistent (majastic_sso_remember)
     * apabila session baru / browser sempat ditutup, tanpa perlu login ulang.
     */
    protected function restoreUserFromRememberCookie(): ?SentryUser
    {
        $rawCookie = request()->cookie(self::REMEMBER_COOKIE_NAME);
        if (! is_string($rawCookie) || ! str_contains($rawCookie, '|')) {
            return null;
        }

        [$cookieUserId, $rawToken] = explode('|', $rawCookie, 2);
        if (! is_numeric($cookieUserId) || strlen($rawToken) < 20) {
            Cookie::queue(Cookie::forget(self::REMEMBER_COOKIE_NAME));
            return null;
        }

        $user = SentryUser::where('id', (int) $cookieUserId)->where('is_active', true)->first();
        if (! $user || empty($user->remember_token)) {
            Cookie::queue(Cookie::forget(self::REMEMBER_COOKIE_NAME));
            return null;
        }

        $expectedHash = hash('sha256', $rawToken);
        if (! hash_equals((string) $user->remember_token, $expectedHash)) {
            Cookie::queue(Cookie::forget(self::REMEMBER_COOKIE_NAME));
            return null;
        }

        $context = $this->resolveContext($user);
        if ($user->isTefa() && ! $context['project']) {
            Cookie::queue(Cookie::forget(self::REMEMBER_COOKIE_NAME));
            return null;
        }

        session()->put(self::AUTH_SESSION_KEY, $user->id);
        $this->storeSessionSnapshot($user, $context['project']?->name);

        return $user;
    }

    /**
     * Kembalikan snapshot ringan akun terpadu untuk header Portal Belajar tanpa query DB berulang.
     * Tetap memeriksa cookie cache remember apabila session PHP kosong namun cookie SSO ada.
     */
    public function currentSessionSnapshot(): ?array
    {
        if (session()->has(self::AUTH_SNAPSHOT_KEY) && session()->has(self::AUTH_SESSION_KEY)) {
            return session()->get(self::AUTH_SNAPSHOT_KEY);
        }

        if (! session()->has(self::AUTH_SESSION_KEY) && ! request()->cookies->has(self::REMEMBER_COOKIE_NAME)) {
            return null;
        }

        $user = $this->currentUser();
        if (! $user) {
            return null;
        }

        return session()->get(self::AUTH_SNAPSHOT_KEY);
    }

    protected function storeSessionSnapshot(SentryUser $user, ?string $projectName = null): void
    {
        if ($projectName === null && ($activeProjId = (int) session()->get(self::PROJECT_SESSION_KEY, 0)) > 0) {
            $projectName = SentryProject::where('id', $activeProjId)->value('name');
        }

        session()->put(self::AUTH_SNAPSHOT_KEY, [
            'id' => $user->id,
            'email' => $user->email,
            'name' => $user->displayName(),
            'avatar' => $user->avatar ?: '👤',
            'is_internal' => $user->isInternal(),
            'tier_label' => $user->tierLabel(),
            'project_name' => $projectName,
        ]);
    }

    public function setCurrentUser(?SentryUser $user, bool $remember = false, ?string $projectName = null): void
    {
        if (! $user) {
            $activeId = session()->get(self::AUTH_SESSION_KEY);
            if (! $activeId && is_string($raw = request()->cookie(self::REMEMBER_COOKIE_NAME)) && str_contains($raw, '|')) {
                $parts = explode('|', $raw, 2);
                $activeId = is_numeric($parts[0]) ? (int) $parts[0] : null;
            }
            if ($activeId) {
                SentryUser::where('id', (int) $activeId)->update(['remember_token' => null]);
            }

            session()->forget([self::AUTH_SESSION_KEY, self::PROJECT_SESSION_KEY, self::AUTH_SNAPSHOT_KEY]);
            Cookie::queue(Cookie::forget(self::REMEMBER_COOKIE_NAME));
            return;
        }

        session()->put(self::AUTH_SESSION_KEY, $user->id);
        $this->storeSessionSnapshot($user, $projectName);

        if ($remember) {
            $rawToken = Str::random(64);
            $user->forceFill(['remember_token' => hash('sha256', $rawToken)])->save();
            Cookie::queue(
                self::REMEMBER_COOKIE_NAME,
                $user->id . '|' . $rawToken,
                self::REMEMBER_COOKIE_MINUTES,
                '/',
                null,
                null,
                true,
                false,
                'lax'
            );
        }
    }

    /**
     * Otentikasi terpadu untuk Portal Belajar & Majastic Sentry (1 akun, 1 sesi SSO + cache cookie).
     *
     * @return array{ok: bool, error?: string, user?: SentryUser, context?: array, needs_onboarding?: bool}
     */
    public function attemptUnifiedLogin(string $identifier, string $password, bool $remember = true): array
    {
        $this->ensureBootstrapped();

        $cleanEmail = strtolower(trim($identifier));
        $user = SentryUser::whereRaw('LOWER(email) = ?', [$cleanEmail])->first();

        if (! $user || ! $user->is_active || ! $user->verifyAndUpgradePassword(trim($password))) {
            return [
                'ok' => false,
                'error' => 'Email atau password tidak sesuai, atau akun sedang nonaktif.',
            ];
        }

        $context = $this->resolveContext($user);
        if ($user->isTefa() && ! $context['project']) {
            return [
                'ok' => false,
                'error' => 'Akun .tefa kamu belum ditautkan ke proyek mana pun. Konfirmasi langsung ke Mentor (.internal).',
            ];
        }

        $this->setCurrentUser($user, $remember, $context['project']?->name);

        $needsOnboarding = $user->isTefa()
            && $context['membership']
            && $context['membership']->needsOnboarding();

        return [
            'ok' => true,
            'user' => $user,
            'context' => $context,
            'needs_onboarding' => $needsOnboarding,
        ];
    }

    public function safeRedirectPath(?string $target): ?string
    {
        if (! is_string($target)) {
            return null;
        }

        $target = trim($target);
        if ($target === '' || ! str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return null;
        }

        return $target;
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
                if (session()->has(self::AUTH_SNAPSHOT_KEY)) {
                    session()->put(self::AUTH_SNAPSHOT_KEY . '.project_name', $project->name);
                }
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
        if (session()->has(self::AUTH_SNAPSHOT_KEY)) {
            session()->put(self::AUTH_SNAPSHOT_KEY . '.project_name', $project->name);
        }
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
