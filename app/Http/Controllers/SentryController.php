<?php

namespace App\Http\Controllers;

use App\Models\SentryApiContract;
use App\Models\SentryDivision;
use App\Models\SentryHistory;
use App\Models\SentryProject;
use App\Models\SentryProjectMembership;
use App\Models\SentrySprint;
use App\Models\SentryTask;
use App\Models\SentryUseCase;
use App\Models\SentryUser;
use App\Services\GuardrailService;
use App\Services\ObsidianVaultService;
use App\Services\SentryWorkspaceService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SentryController extends Controller
{
    public function __construct(
        protected SentryWorkspaceService $workspace,
        protected GuardrailService $guardrail,
        protected ObsidianVaultService $vault,
    ) {}

    protected function ctxUser(Request $request): SentryUser
    {
        return $request->attributes->get('sentryUser');
    }

    protected function ctxProject(Request $request): SentryProject
    {
        $project = $request->attributes->get('sentryProject');
        if (! $project) {
            abort(404, 'Belum ada proyek aktif. Silakan buat proyek terlebih dahulu.');
        }

        return $project;
    }

    protected function ctxMembership(Request $request): ?SentryProjectMembership
    {
        return $request->attributes->get('sentryMembership');
    }

    protected function requireInternal(Request $request): SentryUser
    {
        $user = $this->ctxUser($request);
        if (! $user->isInternal()) {
            abort(403, 'Aksi ini khusus untuk Mentor (.internal).');
        }

        return $user;
    }

    protected function canTouchDivisionTask(SentryUser $user, ?SentryProjectMembership $membership, SentryProject $project, ?int $taskDivisionId): bool
    {
        if ($user->isInternal()) {
            return true;
        }
        if (! $membership || $membership->needsOnboarding()) {
            return false;
        }
        if (! $project->multi_division_mode) {
            return true;
        }

        return $membership->division_id !== null && (int) $membership->division_id === (int) $taskDivisionId;
    }

    protected function canManageDivisionContract(SentryUser $user, ?SentryProjectMembership $membership, ?int $providerDivisionId): bool
    {
        if ($user->isInternal()) {
            return true;
        }
        if (! $membership || $membership->needsOnboarding() || $membership->division_id === null) {
            return false;
        }

        return (int) $membership->division_id === (int) $providerDivisionId;
    }

    // =========================================================
    // AUTENTIKASI BERSIH (.internal vs .tefa) & ONBOARDING
    // =========================================================

    public function loginPage(Request $request)
    {
        $this->workspace->ensureBootstrapped();

        if ($user = $this->workspace->currentUser()) {
            $redirectTo = $this->workspace->safeRedirectPath($request->query('redirect'));
            return redirect()->intended($redirectTo ?? route('eskul.index'))
                ->with('sentry_success', 'Sesi aktif terdeteksi sebagai ' . $user->displayName() . ' — masuk otomatis tanpa login ulang.');
        }

        return view('sentry.login', [
            'redirectTarget' => $this->workspace->safeRedirectPath($request->query('redirect')),
        ]);
    }

    public function loginProcess(Request $request)
    {
        if (! $request->filled('password') && $request->filled('pin')) {
            $request->merge(['password' => $request->input('pin')]);
        }

        $validated = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email akun wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $remember = $request->boolean('remember', true);
        $result = $this->workspace->attemptUnifiedLogin(
            $validated['email'],
            $validated['password'],
            $remember
        );

        if (! $result['ok']) {
            return back()
                ->withInput($request->only('email', 'redirect'))
                ->withErrors(['email' => $result['error']]);
        }

        $user = $result['user'];
        if ($result['needs_onboarding']) {
            return redirect()->route('eskul.onboarding');
        }

        $redirectTo = $this->workspace->safeRedirectPath($request->input('redirect'));
        if ($redirectTo) {
            return redirect($redirectTo)
                ->with('sentry_success', 'Selamat datang, ' . $user->displayName() . '.');
        }

        return redirect()->intended(route('eskul.index'))
            ->with('sentry_success', 'Selamat datang, ' . $user->displayName() . '.');
    }

    public function logout()
    {
        $this->workspace->setCurrentUser(null);

        return redirect()->route('eskul.login')
            ->with('sentry_success', 'Kamu sudah keluar dari sesi terpadu Majastic.')
            ->with('sso_clear_cache', true);
    }

    public function onboardingPage(Request $request)
    {
        $user = $this->ctxUser($request);
        $project = $request->attributes->get('sentryProject');
        $membership = $this->ctxMembership($request);

        if ($user->isInternal() || ($project && $membership && ! $membership->needsOnboarding())) {
            return redirect()->route('eskul.index');
        }

        return view('sentry.onboarding', [
            'user' => $user,
            'project' => $project,
            'membership' => $membership,
        ]);
    }

    public function onboardingStore(Request $request)
    {
        $user = $this->ctxUser($request);
        $project = $request->attributes->get('sentryProject');
        $membership = $this->ctxMembership($request);

        if ($user->isInternal() || ($project && $membership && ! $membership->needsOnboarding())) {
            return redirect()->route('eskul.index');
        }

        return redirect()->route('eskul.onboarding')
            ->with('sentry_error', 'Penempatan kelompok & role dilakukan oleh Mentor / Guru (.internal / .smk).');
    }

    public function updateOwnPassword(Request $request)
    {
        $user = $this->ctxUser($request);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6', 'max:80', 'confirmed'],
        ]);

        if (! $user->verifyAndUpgradePassword(trim($validated['current_password']))) {
            return back()->with('sentry_error', 'Password saat ini salah.');
        }

        $user->password = Hash::make(trim($validated['new_password']));
        $user->password_changed_at = now();
        $user->save();

        return back()->with('sentry_success', 'Password akunmu berhasil diperbarui.');
    }

    // =========================================================
    // MANAJEMEN MULTI-PROJEK (SCALABLE PER ANGKATAN / TIM)
    // =========================================================

    public function projectsIndex(Request $request)
    {
        $this->requireInternal($request);

        $projects = SentryProject::with('mentor')
            ->withCount(['divisions', 'memberships', 'tasks', 'useCases', 'apiContracts'])
            ->orderByRaw("CASE status WHEN 'ACTIVE' THEN 0 WHEN 'PLANNING' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->get();

        $internalUsers = SentryUser::where('is_active', true)
            ->internalAccounts()
            ->orderBy('id')
            ->get();

        return view('sentry.projects', [
            'projects' => $projects,
            'internalUsers' => $internalUsers,
            'activeProject' => $request->attributes->get('sentryProject'),
        ]);
    }

    public function storeProject(Request $request)
    {
        $actor = $this->requireInternal($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:800'],
            'status' => ['required', 'in:PLANNING,ACTIVE,ARCHIVED'],
            'multi_division_mode' => ['nullable', 'boolean'],
            'mentor_user_id' => ['nullable', 'integer'],
            'github_repo' => ['required', 'string', 'max:150'],
            'obsidian_github_repo' => ['nullable', 'string', 'max:150'],
            'dev_roles_csv' => ['nullable', 'string', 'max:255'],
        ]);

        $mentorId = $actor->id;
        if (! empty($validated['mentor_user_id'])) {
            $chosenMentor = SentryUser::find($validated['mentor_user_id']);
            if ($chosenMentor && $chosenMentor->isInternal()) {
                $mentorId = $chosenMentor->id;
            }
        }

        $roles = collect(explode(',', (string) ($validated['dev_roles_csv'] ?? '')))
            ->map(fn ($r) => strtoupper(trim($r)))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (empty($roles)) {
            $roles = SentryWorkspaceService::DEFAULT_DEV_ROLES;
        }

        $baseSlug = Str::slug($validated['name']);
        $slug = $baseSlug . '-' . Str::lower(Str::random(4));

        $normalizedRepo = GuardrailService::normalizeGithubRepo($validated['github_repo']);
        if (! $normalizedRepo) {
            return back()->withInput()->withErrors(['github_repo' => 'Format repo GitHub tidak valid. Gunakan "owner/repo" atau URL GitHub yang sah.']);
        }
        if (($org = trim((string) config('services.github.org', ''))) !== '' && ! str_starts_with(strtolower($normalizedRepo), strtolower($org) . '/')) {
            return back()->withInput()->withErrors(['github_repo' => "Repo proyek wajib berada di organisasi GitHub resmi ({$org}/... )."]);
        }

        $obsidianRepo = ! empty($validated['obsidian_github_repo'])
            ? (GuardrailService::normalizeGithubRepo($validated['obsidian_github_repo']) ?? trim($validated['obsidian_github_repo']))
            : null;

        $project = SentryProject::create([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => trim((string) ($validated['description'] ?? '')),
            'status' => $validated['status'],
            'multi_division_mode' => $request->boolean('multi_division_mode', true),
            'github_repo' => $normalizedRepo,
            'protected_files' => SentryWorkspaceService::DEFAULT_PROTECTED_FILES,
            'obsidian_github_repo' => $obsidianRepo,
            'obsidian_branch' => 'main',
            'obsidian_root_path' => '',
            'master_tables' => [],
            'available_dev_roles' => $roles,
            'mentor_user_id' => $mentorId,
        ]);

        SentryProjectMembership::create([
            'project_id' => $project->id,
            'user_id' => $mentorId,
            'division_id' => null,
            'role' => 'MENTOR',
            'can_verify_division' => true,
            'is_active' => true,
        ]);

        $this->workspace->createDefaultSprints($project);

        $this->workspace->appendHistory($project, [
            'user_id' => $actor->id,
            'event_type' => 'PROJECT_CREATED',
            'title' => "Proyek baru dibuat: {$project->name}",
            'detail' => "{$actor->displayName()} menginisiasi proyek ({$project->status}).",
            'meta' => $project->status,
        ]);

        session()->put(SentryWorkspaceService::PROJECT_SESSION_KEY, $project->id);

        return redirect()->route('eskul.kelompok')
            ->with('sentry_success', "Proyek \"{$project->name}\" berhasil dibuat. Silakan atur divisi, Use Case, dan rekrut tim .tefa.");
    }

    public function switchProject(Request $request, int $projectId)
    {
        $user = $this->ctxUser($request);
        $context = $this->workspace->resolveContext($user, $projectId);

        if ($context['unauthorized'] || ! $context['project']) {
            abort(403, 'Akses Ditolak: Kamu tidak terdaftar pada proyek tersebut.');
        }

        if ($user->isTefa() && (! $context['membership'] || $context['membership']->needsOnboarding())) {
            return redirect()->route('eskul.onboarding');
        }

        return redirect()->route('eskul.index')
            ->with('sentry_success', "Beralih ke proyek: {$context['project']->name}");
    }

    public function updateProject(Request $request)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:800'],
            'status' => ['nullable', 'in:PLANNING,ACTIVE,ARCHIVED'],
            'multi_division_mode' => ['nullable', 'boolean'],
            'mentor_user_id' => ['nullable', 'integer'],
            'github_repo' => ['required', 'string', 'max:150'],
            'obsidian_github_repo' => ['nullable', 'string', 'max:150'],
        ]);

        $project->name = trim($validated['name']);
        $project->description = trim((string) ($validated['description'] ?? ''));
        if (! empty($validated['status'])) {
            $project->status = $validated['status'];
        }
        if ($request->has('multi_division_mode')) {
            $project->multi_division_mode = $request->boolean('multi_division_mode');
        }
        if (! empty($validated['mentor_user_id'])) {
            $mentor = SentryUser::find($validated['mentor_user_id']);
            if ($mentor && $mentor->isInternal()) {
                $project->mentor_user_id = $mentor->id;
            }
        }
        $normalizedRepo = GuardrailService::normalizeGithubRepo($validated['github_repo']);
        if (! $normalizedRepo) {
            return back()->with('sentry_error', 'Format repo GitHub tidak valid. Gunakan "owner/repo" atau URL GitHub resmi.');
        }
        if (($org = trim((string) config('services.github.org', ''))) !== '' && ! str_starts_with(strtolower($normalizedRepo), strtolower($org) . '/')) {
            return back()->with('sentry_error', "Repo proyek wajib berada di organisasi GitHub resmi ({$org}/...).");
        }

        $project->github_repo = $normalizedRepo;
        $project->obsidian_github_repo = ! empty($validated['obsidian_github_repo'])
            ? (GuardrailService::normalizeGithubRepo($validated['obsidian_github_repo']) ?? trim($validated['obsidian_github_repo']))
            : null;
        $project->save();

        return back()->with('sentry_success', "Pengaturan proyek \"{$project->name}\" diperbarui.");
    }

    public function updateProjectDevRoles(Request $request)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);

        $validated = $request->validate([
            'action' => ['required', 'in:add,remove'],
            'role_name' => ['required', 'string', 'max:40'],
        ]);

        $roleName = strtoupper(str_replace(' ', '_', trim($validated['role_name'])));
        if ($roleName === 'MENTOR' || $roleName === '') {
            return back()->with('sentry_error', 'Nama role dev tidak valid atau dicadangkan untuk Mentor.');
        }

        $roles = $project->available_dev_roles ?: SentryWorkspaceService::DEFAULT_DEV_ROLES;
        if ($validated['action'] === 'add') {
            if (! in_array($roleName, $roles, true)) {
                $roles[] = $roleName;
            }
            $msg = "Role dev '{$roleName}' ditambahkan ke daftar pilihan onboarding proyek ini.";
        } else {
            $roles = array_values(array_filter($roles, fn ($r) => $r !== $roleName));
            if (empty($roles)) {
                return back()->with('sentry_error', 'Minimal harus ada 1 role dev tersedia pada proyek.');
            }
            $msg = "Role dev '{$roleName}' dihapus dari daftar onboarding proyek ini.";
        }

        $project->available_dev_roles = $roles;
        $project->save();

        return back()->with('sentry_success', $msg);
    }

    // =========================================================
    // TAB 1: PAPAN TUGAS
    // =========================================================

    public function board(Request $request)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);

        $divisions = $project->divisions()->orderBy('id')->get();
        $validDivisionIds = $divisions->pluck('id')->all();

        if ($user->isTefa() && $membership?->division_id) {
            $groupFilter = (int) $membership->division_id;
            $divisions = $divisions->where('id', $groupFilter)->values();
        } else {
            $requestedGroup = (string) $request->query('group', 'ALL');
            $groupFilter = ($requestedGroup !== 'ALL' && in_array((int) $requestedGroup, $validDivisionIds, true))
                ? (int) $requestedGroup
                : 'ALL';
        }

        $userFilter = $request->query('user', 'ALL');
        $useCaseFilter = $request->query('use_case', 'ALL');
        $typeFilter = $request->query('type', 'ALL');
        $roleFilter = $request->query('role_hint', 'ALL');
        $onlyMine = $request->boolean('mine', false);

        $membersQuery = SentryProjectMembership::with(['user', 'division'])
            ->where('project_id', $project->id)
            ->where('is_active', true);

        if ($user->isTefa() && $membership?->division_id) {
            $membersQuery->where('division_id', (int) $membership->division_id);
        }

        $members = $membersQuery->get();

        $tasksQuery = SentryTask::with(['division', 'useCase', 'apiContract', 'assignee', 'divisionVerifier'])
            ->where('project_id', $project->id);

        if ($groupFilter !== 'ALL') {
            $tasksQuery->where('division_id', $groupFilter);
        }
        if ($userFilter !== 'ALL') {
            $tasksQuery->where('assignee_user_id', (int) $userFilter);
        }
        if ($useCaseFilter !== 'ALL') {
            $tasksQuery->where('use_case_id', (int) $useCaseFilter);
        }
        if ($typeFilter !== 'ALL') {
            $tasksQuery->where('type', $typeFilter);
        }
        if ($roleFilter !== 'ALL') {
            $tasksQuery->where('role_hint', $roleFilter);
        }
        if ($onlyMine) {
            $tasksQuery->where('assignee_user_id', $user->id);
        }

        $filteredTasks = $tasksQuery->orderBy('id')->get();

        $columns = [
            'TODO' => $filteredTasks->where('status', 'TODO')->values(),
            'IN_PROGRESS' => $filteredTasks->filter(fn ($t) => in_array($t->status, ['IN_PROGRESS', 'BLOCKED'], true))->values(),
            'REVIEW' => $filteredTasks->where('status', 'REVIEW')->values(),
            'DONE' => $filteredTasks->where('status', 'DONE')->values(),
        ];

        $sprints = $project->sprints()->get();
        $activeSprint = $sprints->firstWhere('status', 'ACTIVE') ?? $sprints->first();
        $useCases = $project->useCases()->orderBy('id')->get();
        $apiContracts = $project->apiContracts()->orderBy('id')->get();
        if ($user->isTefa() && $membership?->division_id) {
            $myDivId = (int) $membership->division_id;
            $useCases = $useCases->filter(fn ($uc) => $uc->division_id === null || (int) $uc->division_id === $myDivId)->values();
            $apiContracts = $apiContracts->where('provider_division_id', $myDivId)->values();
        }
        $devRoles = $project->available_dev_roles ?: SentryWorkspaceService::DEFAULT_DEV_ROLES;

        return view('sentry.board', [
            'project' => $project,
            'currentUser' => $user,
            'membership' => $membership,
            'divisions' => $divisions,
            'members' => $members,
            'useCases' => $useCases,
            'apiContracts' => $apiContracts,
            'sprints' => $sprints,
            'devRoles' => $devRoles,
            'columns' => $columns,
            'groupFilter' => $groupFilter,
            'userFilter' => $userFilter,
            'useCaseFilter' => $useCaseFilter,
            'typeFilter' => $typeFilter,
            'roleFilter' => $roleFilter,
            'onlyMine' => $onlyMine,
            'activeSprint' => $activeSprint,
        ]);
    }

    public function updateTaskStatus(Request $request, int $taskId)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);

        $validated = $request->validate([
            'status' => ['required', 'in:TODO,IN_PROGRESS,BLOCKED,REVIEW,DONE'],
        ]);

        $newStatus = $validated['status'];
        if ($newStatus === 'DONE' && ! $user->isInternal()) {
            return back()->with('sentry_error', 'Otorisasi Ditolak: Hanya Mentor (.internal) yang dapat menyetujui tugas selesai (DONE).');
        }

        $task = SentryTask::where('project_id', $project->id)->find($taskId);
        if (! $task) {
            return back()->with('sentry_error', 'Tugas tidak ditemukan pada proyek ini.');
        }

        if (! $this->canTouchDivisionTask($user, $membership, $project, $task->division_id)) {
            return back()->with('sentry_error', 'Otorisasi Ditolak: Kamu hanya dapat mengubah status tugas milik divisimu sendiri.');
        }

        if ($newStatus === 'REVIEW' && empty($task->github_pr_url)) {
            return back()->with('sentry_error', 'Tugas wajib memiliki Link PR GitHub sebelum masuk ke Review.');
        }

        $prevStatus = $task->status;
        $task->status = $newStatus;
        if ($newStatus !== 'BLOCKED') {
            $task->blocker_note = null;
        }
        if ($prevStatus === 'REVIEW' && $newStatus === 'IN_PROGRESS') {
            $task->division_verified_by_user_id = null;
            $task->division_verified_at = null;
        }
        $task->last_updated_at = now();
        $task->save();

        $eventType = match ($newStatus) {
            'DONE' => 'TASK_APPROVED',
            'IN_PROGRESS' => 'TASK_STARTED',
            default => 'STATUS_CHANGED',
        };
        $eventTitle = $newStatus === 'DONE'
            ? "Task \"{$task->title}\" disetujui Mentor (DONE)"
            : "Status \"{$task->title}\" berubah ke {$newStatus}";

        $this->workspace->appendHistory($project, [
            'event_type' => $eventType,
            'division_id' => $task->division_id,
            'user_id' => $user->id,
            'task_id' => $task->id,
            'sprint_id' => $task->sprint_id,
            'title' => $eventTitle,
            'detail' => "{$user->displayName()} memperbarui status task ke {$newStatus}.",
            'meta' => $newStatus,
        ]);

        return back()->with('sentry_success', "Status tugas \"{$task->title}\" diperbarui menjadi {$newStatus}.");
    }

    public function submitPr(Request $request, int $taskId)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);

        $validated = $request->validate([
            'github_pr_url' => ['required', 'string', 'max:500'],
            'pr_summary' => ['nullable', 'string', 'max:400'],
        ], [
            'github_pr_url.required' => 'Masukkan URL Pull Request GitHub atau nomor PR (misal: #21).',
        ]);

        $task = SentryTask::where('project_id', $project->id)->find($taskId);
        if (! $task) {
            return back()->with('sentry_error', 'Tugas tidak ditemukan pada proyek ini.');
        }

        if (! $this->canTouchDivisionTask($user, $membership, $project, $task->division_id)) {
            return back()->with('sentry_error', 'Otorisasi Ditolak: Kamu hanya dapat menyetor PR untuk tugas milik divisimu sendiri.');
        }

        $division = $task->division_id ? SentryDivision::find($task->division_id) : null;
        $prInput = trim($validated['github_pr_url']);
        $prSummary = trim((string) ($validated['pr_summary'] ?? ''));
        $officialRepo = $this->workspace->divisionRepo($project, $division);

        if (preg_match('/github\.com\/([^\/]+\/[^\/]+)\/pull\/(\d+)/i', $prInput, $m)) {
            $submittedRepo = GuardrailService::normalizeGithubRepo($m[1]) ?? trim($m[1]);
            if (strtolower($submittedRepo) !== strtolower($officialRepo)) {
                return back()->with(
                    'sentry_error',
                    "PR ditolak: URL Pull Request harus berasal dari repositori resmi ({$officialRepo}), bukan {$submittedRepo}."
                );
            }
            $prNumber = (int) $m[2];
            $prUrl = "https://github.com/{$officialRepo}/pull/{$prNumber}";
        } else {
            $digits = preg_replace('/\D+/', '', $prInput);
            if ($digits === '' || (int) $digits < 1) {
                return back()->with(
                    'sentry_error',
                    'Format PR tidak valid. Masukkan URL Pull Request GitHub atau angka nomor PR (misal: #21).'
                );
            }
            $prNumber = (int) $digits;
            $prUrl = "https://github.com/{$officialRepo}/pull/{$prNumber}";
        }

        $protectedFiles = $this->workspace->effectiveProtectedFiles($project, $division);
        $allowedFiles = $this->workspace->divisionAllowedFiles($division);
        $integrity = $this->guardrail->inspectPullRequest($officialRepo, $prNumber, $protectedFiles, $allowedFiles);

        $task->github_pr_url = $prUrl;
        $task->pr_number = $prNumber;
        if ($prSummary !== '') {
            $task->pr_summary = $prSummary;
        }
        $task->division_verified_by_user_id = null;
        $task->division_verified_at = null;
        $task->integrity_check = $integrity;
        $prPassedToReview = ($integrity['status'] ?? 'FAILED') !== 'FAILED';
        if ($prPassedToReview) {
            $task->status = 'REVIEW';
        }
        $task->blocker_note = null;
        $task->last_updated_at = now();
        $task->save();

        $summaryNote = $prSummary !== '' ? " Catatan PR: {$prSummary}" : '';
        $this->workspace->appendHistory($project, [
            'event_type' => 'PR_SUBMITTED',
            'division_id' => $task->division_id,
            'user_id' => $user->id,
            'task_id' => $task->id,
            'sprint_id' => $task->sprint_id,
            'title' => $prPassedToReview
                ? "PR #{$prNumber} diajukan ke Review (Auto-Guardrail {$integrity['status']})"
                : "PR #{$prNumber} gagal Auto-Guardrail (FAILED)",
            'detail' => "{$user->displayName()} menyetor PR #{$prNumber} pada \"{$task->title}\".{$summaryNote} {$integrity['message']}",
            'meta' => $integrity['status'],
        ]);

        $flashKey = $integrity['status'] === 'PASSED' ? 'sentry_success' : 'sentry_error';
        $flashMsg = $prPassedToReview
            ? "PR #{$prNumber} masuk Review — Auto-Guardrail: {$integrity['message']}"
            : "PR #{$prNumber} ditahan di Sedang Dikerjakan — Auto-Guardrail: {$integrity['message']}";

        return back()->with($flashKey, $flashMsg);
    }

    public function verifyDivisionPr(Request $request, int $taskId)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);

        $task = SentryTask::with('division')->where('project_id', $project->id)->find($taskId);
        if (! $task) {
            return back()->with('sentry_error', 'Tugas tidak ditemukan pada proyek ini.');
        }

        $canVerify = $user->isInternal()
            || ($membership && $membership->can_verify_division && (int) $membership->division_id === (int) $task->division_id);

        if (! $canVerify) {
            return back()->with('sentry_error', 'Otorisasi Ditolak: Verifikasi tahap divisi khusus untuk Mentor (.internal) atau Verifikator Divisi yang ditunjuk.');
        }

        if ($task->status !== 'REVIEW' || empty($task->github_pr_url)) {
            return back()->with('sentry_error', 'Tugas harus berstatus REVIEW dan memiliki PR sebelum diverifikasi.');
        }

        $task->division_verified_by_user_id = $user->id;
        $task->division_verified_at = now();
        $task->last_updated_at = now();
        $task->save();

        $divCode = $task->division?->code ?? 'Tim';
        $this->workspace->appendHistory($project, [
            'event_type' => 'PR_DIV_VERIFIED',
            'division_id' => $task->division_id,
            'user_id' => $user->id,
            'task_id' => $task->id,
            'sprint_id' => $task->sprint_id,
            'title' => "Verifikasi Divisi pada PR #{$task->pr_number} ({$divCode})",
            'detail' => "{$user->displayName()} menyatakan \"{$task->title}\" lolos cek awal divisi.",
            'meta' => 'DIV_VERIFIED',
        ]);

        return back()->with('sentry_success', "PR pada \"{$task->title}\" lolos Verifikasi Divisi. Menunggu approval final Mentor (.internal).");
    }

    public function reportBlocker(Request $request, int $taskId)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);

        $validated = $request->validate([
            'blocker_note' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'blocker_note.required' => 'Jelaskan kendala / pesan error yang dialami secara tertulis.',
        ]);

        $task = SentryTask::where('project_id', $project->id)->find($taskId);
        if (! $task) {
            return back()->with('sentry_error', 'Tugas tidak ditemukan pada proyek ini.');
        }

        if (! $this->canTouchDivisionTask($user, $membership, $project, $task->division_id)) {
            return back()->with('sentry_error', 'Otorisasi Ditolak: Kamu hanya dapat melaporkan kendala pada tugas milik divisimu sendiri.');
        }

        $task->status = 'BLOCKED';
        $task->blocker_note = trim($validated['blocker_note']);
        $task->last_updated_at = now();
        $task->save();

        $this->workspace->appendHistory($project, [
            'event_type' => 'TASK_BLOCKED',
            'division_id' => $task->division_id,
            'user_id' => $user->id,
            'task_id' => $task->id,
            'sprint_id' => $task->sprint_id,
            'title' => "Kendala (BLOCKED) dilaporkan pada \"{$task->title}\"",
            'detail' => "{$user->displayName()}: {$task->blocker_note}",
            'meta' => 'BLOCKED',
        ]);

        return back()->with('sentry_success', "Kendala pada \"{$task->title}\" ditandai sebagai BLOCKED.");
    }

    public function storeTask(Request $request)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);

        $validated = $request->validate([
            'scope' => ['required', 'in:ALL_GROUPS,SINGLE_GROUP'],
            'group_id' => ['nullable', 'integer'],
            'use_case_id' => ['nullable', 'integer'],
            'contract_id' => ['nullable', 'integer'],
            'sprint_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'type' => ['required', 'in:ENDPOINT,UI_SLICING,GENERAL'],
            'http_method' => ['nullable', 'in:GET,POST,PUT,PATCH,DELETE'],
            'route_path' => ['nullable', 'string', 'max:180'],
            'role_hint' => ['nullable', 'string', 'max:64'],
            'assignee_id' => ['nullable', 'integer'],
        ]);

        if ($validated['scope'] === 'ALL_GROUPS' && ! $user->isInternal()) {
            return back()->with('sentry_error', 'Hanya Mentor (.internal) yang dapat membagikan tugas ke seluruh divisi.');
        }

        $defaultSprintId = $project->sprints()->where('status', 'ACTIVE')->value('id')
            ?? $project->sprints()->value('id');
        $sprintId = ! empty($validated['sprint_id']) ? (int) $validated['sprint_id'] : $defaultSprintId;
        $method = $validated['type'] === 'ENDPOINT' ? ($validated['http_method'] ?: 'GET') : null;
        $route = $validated['type'] === 'ENDPOINT' ? ($validated['route_path'] ?: '/api/v1/resource') : null;
        $roleHint = ! empty($validated['role_hint']) ? strtoupper(trim($validated['role_hint'])) : 'FULLSTACK';

        if ($validated['scope'] === 'ALL_GROUPS') {
            $divisions = $project->divisions()->get();
            foreach ($divisions as $div) {
                SentryTask::create([
                    'project_id' => $project->id,
                    'division_id' => $div->id,
                    'use_case_id' => ! empty($validated['use_case_id']) ? (int) $validated['use_case_id'] : null,
                    'api_contract_id' => ! empty($validated['contract_id']) ? (int) $validated['contract_id'] : null,
                    'sprint_id' => $sprintId,
                    'title' => trim($validated['title']),
                    'type' => $validated['type'],
                    'endpoint_method' => $method,
                    'endpoint_route' => $route,
                    'role_hint' => $roleHint,
                    'status' => 'TODO',
                    'is_custom_for_division' => false,
                    'last_updated_at' => now(),
                ]);
            }

            $this->workspace->appendHistory($project, [
                'event_type' => 'TASK_CREATED',
                'user_id' => $user->id,
                'sprint_id' => $sprintId,
                'title' => "Tugas standar dibagikan ke seluruh divisi: \"{$validated['title']}\"",
                'detail' => "{$user->displayName()} menambahkan task ({$validated['type']}).",
                'meta' => 'ALL_GROUPS',
            ]);

            return back()->with('sentry_success', 'Tugas berhasil ditambahkan ke seluruh divisi pada proyek ini.');
        }

        $targetDivisionId = ! empty($validated['group_id'])
            ? (int) $validated['group_id']
            : ($membership?->division_id ?: $project->divisions()->value('id'));

        if (! $this->canTouchDivisionTask($user, $membership, $project, $targetDivisionId)) {
            return back()->with('sentry_error', 'Otorisasi Ditolak: Kamu hanya dapat menambahkan tugas untuk divisimu sendiri.');
        }

        $task = SentryTask::create([
            'project_id' => $project->id,
            'division_id' => $targetDivisionId,
            'use_case_id' => ! empty($validated['use_case_id']) ? (int) $validated['use_case_id'] : null,
            'api_contract_id' => ! empty($validated['contract_id']) ? (int) $validated['contract_id'] : null,
            'sprint_id' => $sprintId,
            'assignee_user_id' => ! empty($validated['assignee_id']) ? (int) $validated['assignee_id'] : null,
            'title' => trim($validated['title']),
            'type' => $validated['type'],
            'endpoint_method' => $method,
            'endpoint_route' => $route,
            'role_hint' => $roleHint,
            'status' => 'TODO',
            'is_custom_for_division' => true,
            'last_updated_at' => now(),
        ]);

        $divName = $task->division?->name ?? 'Proyek';
        $this->workspace->appendHistory($project, [
            'event_type' => 'TASK_CREATED',
            'division_id' => $targetDivisionId,
            'user_id' => $user->id,
            'task_id' => $task->id,
            'sprint_id' => $sprintId,
            'title' => "Tugas {$divName}: \"{$task->title}\"",
            'detail' => "{$user->displayName()} menambahkan task ({$task->type}).",
            'meta' => 'CUSTOM',
        ]);

        return back()->with('sentry_success', "Tugas \"{$task->title}\" berhasil ditambahkan.");
    }

    public function updateTaskEndpoint(Request $request, int $taskId)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'type' => ['required', 'in:ENDPOINT,UI_SLICING,GENERAL'],
            'http_method' => ['nullable', 'in:GET,POST,PUT,PATCH,DELETE'],
            'route_path' => ['nullable', 'string', 'max:180'],
            'assignee_id' => ['nullable', 'integer'],
        ]);

        $task = SentryTask::where('project_id', $project->id)->find($taskId);
        if (! $task) {
            return back()->with('sentry_error', 'Tugas tidak ditemukan pada proyek ini.');
        }

        if (! $this->canTouchDivisionTask($user, $membership, $project, $task->division_id)) {
            return back()->with('sentry_error', 'Kamu hanya dapat mengubah rancangan endpoint milik divisimu sendiri.');
        }

        $task->title = trim($validated['title']);
        $task->type = $validated['type'];
        $task->endpoint_method = $validated['type'] === 'ENDPOINT' ? ($validated['http_method'] ?: 'GET') : null;
        $task->endpoint_route = $validated['type'] === 'ENDPOINT' ? trim((string) ($validated['route_path'] ?: '/api/v1/endpoint')) : null;
        if (array_key_exists('assignee_id', $validated)) {
            $task->assignee_user_id = ! empty($validated['assignee_id']) ? (int) $validated['assignee_id'] : null;
        }
        $task->last_updated_at = now();
        $task->save();

        return back()->with('sentry_success', "Rancangan \"{$task->title}\" berhasil diperbarui.");
    }

    public function deleteTask(Request $request, int $taskId)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);

        SentryTask::where('project_id', $project->id)->where('id', $taskId)->delete();

        return back()->with('sentry_success', 'Tugas dihapus dari papan.');
    }

    // =========================================================
    // TAB 2: MASTER DATA & API CONTRACT REGISTRY
    // =========================================================

    public function useCases(Request $request)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);

        $divisions = $project->divisions()->orderBy('id')->get();
        $validDivisionIds = $divisions->pluck('id')->all();

        $statusFilter = strtoupper((string) $request->query('contract_status', 'ALL'));
        if (! in_array($statusFilter, ['ALL', 'DRAFT', 'MOCK_READY', 'LIVE'], true)) {
            $statusFilter = 'ALL';
        }

        $useCases = $project->useCases()->orderBy('id')->get();
        $allContracts = $project->apiContracts()->with(['useCase', 'providerDivision'])->orderBy('id')->get();

        if ($user->isTefa() && $membership?->division_id) {
            $myDivId = (int) $membership->division_id;
            $groupFilter = $myDivId;
            $divisions = $divisions->where('id', $myDivId)->values();
            $visibleDivisions = $divisions;
            $useCases = $useCases->filter(fn ($uc) => $uc->division_id === null || (int) $uc->division_id === $myDivId)->values();
            $allContracts = $allContracts->where('provider_division_id', $myDivId)->values();
        } else {
            $requestedGroup = (string) $request->query('group', 'ALL');
            $groupFilter = ($requestedGroup !== 'ALL' && in_array((int) $requestedGroup, $validDivisionIds, true))
                ? (int) $requestedGroup
                : 'ALL';

            $visibleDivisions = $groupFilter === 'ALL'
                ? $divisions
                : $divisions->where('id', $groupFilter)->values();
        }

        $contracts = $statusFilter === 'ALL'
            ? $allContracts
            : $allContracts->where('status', $statusFilter)->values();

        return view('sentry.use_cases', [
            'project' => $project,
            'currentUser' => $user,
            'membership' => $membership,
            'divisions' => $divisions,
            'visibleDivisions' => $visibleDivisions,
            'groupFilter' => $groupFilter,
            'statusFilter' => $statusFilter,
            'useCases' => $useCases,
            'contracts' => $contracts,
            'allContracts' => $allContracts,
        ]);
    }

    public function storeUseCase(Request $request)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);

        $validated = $request->validate([
            'group_id' => ['nullable', 'integer'],
            'code' => ['required', 'string', 'max:24'],
            'title' => ['required', 'string', 'max:150'],
            'business_goal' => ['required', 'string', 'max:4000'],
            'figma_url' => ['nullable', 'url', 'max:255'],
            'obsidian_note' => ['nullable', 'string', 'max:255'],
        ]);

        $divisionId = ! empty($validated['group_id'])
            ? $project->divisions()->where('id', (int) $validated['group_id'])->value('id')
            : null;

        SentryUseCase::create([
            'project_id' => $project->id,
            'division_id' => $divisionId,
            'code' => strtoupper(trim($validated['code'])),
            'title' => trim($validated['title']),
            'business_goal' => trim($validated['business_goal']),
            'figma_url' => ! empty($validated['figma_url']) ? $validated['figma_url'] : null,
            'obsidian_note' => ! empty($validated['obsidian_note']) ? $validated['obsidian_note'] : null,
        ]);

        return back()->with('sentry_success', "Use Case {$validated['code']} berhasil ditambahkan ke proyek.");
    }

    public function destroyUseCase(Request $request, int $useCaseId)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);

        SentryUseCase::where('project_id', $project->id)->where('id', $useCaseId)->delete();

        return back()->with('sentry_success', 'Use Case dihapus dari proyek.');
    }

    public function storeApiContract(Request $request)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);

        $validated = $request->validate([
            'provider_group_id' => ['required', 'integer'],
            'use_case_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:160'],
            'method' => ['required', 'in:GET,POST,PUT,PATCH,DELETE'],
            'path' => ['required', 'string', 'max:180'],
            'auth_type' => ['required', 'string', 'max:80'],
            'status' => ['required', 'in:DRAFT,MOCK_READY,LIVE'],
            'version' => ['nullable', 'string', 'max:20'],
            'consumer_group_ids' => ['nullable', 'array'],
            'consumer_group_ids.*' => ['integer'],
            'request_example' => ['nullable', 'string', 'max:3000'],
            'response_success_example' => ['required', 'string', 'max:3000'],
            'response_error_example' => ['nullable', 'string', 'max:3000'],
        ]);

        $providerDiv = $project->divisions()->where('id', (int) $validated['provider_group_id'])->firstOrFail();

        if (! $this->canManageDivisionContract($user, $membership, $providerDiv->id)) {
            abort(403, 'Hanya Mentor (.internal) atau Fullstack/Verifikator divisi pemilik yang dapat membuat API Contract.');
        }

        $consumers = array_values(array_filter(
            array_map('intval', $validated['consumer_group_ids'] ?? []),
            fn ($gid) => $gid !== $providerDiv->id
        ));

        $contract = SentryApiContract::create([
            'project_id' => $project->id,
            'use_case_id' => ! empty($validated['use_case_id']) ? (int) $validated['use_case_id'] : null,
            'provider_division_id' => $providerDiv->id,
            'consumer_division_ids' => $consumers,
            'name' => trim($validated['name']),
            'method' => strtoupper($validated['method']),
            'path' => trim($validated['path']),
            'auth_type' => trim($validated['auth_type']),
            'status' => $validated['status'],
            'version' => ! empty($validated['version']) ? trim($validated['version']) : 'v1.0',
            'request_example' => trim((string) ($validated['request_example'] ?? '{}')),
            'response_success_example' => trim($validated['response_success_example']),
            'response_error_example' => trim((string) ($validated['response_error_example'] ?? '{}')),
            'breaking_note' => $validated['status'] === 'MOCK_READY' ? 'JSON Dummy terkunci & siap dikonsumsi lintas Sub-Web.' : null,
        ]);

        $this->workspace->appendHistory($project, [
            'event_type' => 'CONTRACT_UPDATED',
            'division_id' => $providerDiv->id,
            'user_id' => $user->id,
            'title' => "API Contract baru ({$providerDiv->code}): {$contract->method} {$contract->path}",
            'detail' => "{$user->displayName()} menerbitkan kontrak \"{$contract->name}\" ({$contract->status}).",
            'meta' => $contract->status,
        ]);

        return back()->with('sentry_success', "API Contract {$contract->method} {$contract->path} ({$contract->status}) berhasil disimpan.");
    }

    public function updateApiContract(Request $request, int $contractId)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);

        $contract = SentryApiContract::with('providerDivision')->where('project_id', $project->id)->findOrFail($contractId);

        if (! $this->canManageDivisionContract($user, $membership, $contract->provider_division_id)) {
            abort(403, 'Hanya Mentor (.internal) atau Fullstack/Verifikator divisi pemilik yang dapat mengubah API Contract ini.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'method' => ['required', 'in:GET,POST,PUT,PATCH,DELETE'],
            'path' => ['required', 'string', 'max:180'],
            'auth_type' => ['required', 'string', 'max:80'],
            'status' => ['required', 'in:DRAFT,MOCK_READY,LIVE'],
            'version' => ['nullable', 'string', 'max:20'],
            'consumer_group_ids' => ['nullable', 'array'],
            'consumer_group_ids.*' => ['integer'],
            'request_example' => ['nullable', 'string', 'max:3000'],
            'response_success_example' => ['required', 'string', 'max:3000'],
            'response_error_example' => ['nullable', 'string', 'max:3000'],
            'breaking_note' => ['nullable', 'string', 'max:300'],
        ]);

        $wasPublished = in_array($contract->status, ['MOCK_READY', 'LIVE'], true);
        $consumers = array_values(array_filter(
            array_map('intval', $validated['consumer_group_ids'] ?? []),
            fn ($gid) => $gid !== (int) $contract->provider_division_id
        ));

        $contract->update([
            'name' => trim($validated['name']),
            'method' => strtoupper($validated['method']),
            'path' => trim($validated['path']),
            'auth_type' => trim($validated['auth_type']),
            'status' => $validated['status'],
            'version' => ! empty($validated['version']) ? trim($validated['version']) : $contract->version,
            'consumer_division_ids' => $consumers,
            'request_example' => trim((string) ($validated['request_example'] ?? '{}')),
            'response_success_example' => trim($validated['response_success_example']),
            'response_error_example' => trim((string) ($validated['response_error_example'] ?? '{}')),
            'breaking_note' => ! empty($validated['breaking_note'])
                ? trim($validated['breaking_note'])
                : ($wasPublished ? "Diperbarui oleh {$user->displayName()} — divisi konsumen harap cek penyesuaian payload." : null),
        ]);

        $divCode = $contract->providerDivision?->code ?? '-';
        $this->workspace->appendHistory($project, [
            'event_type' => 'CONTRACT_UPDATED',
            'division_id' => $contract->provider_division_id,
            'user_id' => $user->id,
            'title' => "API Contract diperbarui ({$divCode}): {$contract->method} {$contract->path}",
            'detail' => "{$user->displayName()} memperbarui skema {$contract->version} ({$contract->status}).",
            'meta' => $contract->status,
        ]);

        return back()->with('sentry_success', "API Contract {$contract->method} {$contract->path} diperbarui.");
    }

    public function updateApiContractStatus(Request $request, int $contractId)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);

        $contract = SentryApiContract::with('providerDivision')->where('project_id', $project->id)->findOrFail($contractId);

        if (! $this->canManageDivisionContract($user, $membership, $contract->provider_division_id)) {
            abort(403, 'Hanya Mentor (.internal) atau Fullstack/Verifikator divisi pemilik yang dapat mengubah status kontrak.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:DRAFT,MOCK_READY,LIVE'],
        ]);

        $contract->status = $validated['status'];
        $contract->save();

        $divCode = $contract->providerDivision?->code ?? '-';
        $this->workspace->appendHistory($project, [
            'event_type' => 'CONTRACT_UPDATED',
            'division_id' => $contract->provider_division_id,
            'user_id' => $user->id,
            'title' => "Status API {$contract->method} {$contract->path} → {$validated['status']}",
            'detail' => "{$user->displayName()} mengubah kesiapan kontrak {$divCode} ke {$validated['status']}.",
            'meta' => $validated['status'],
        ]);

        return back()->with('sentry_success', "Status kontrak {$contract->method} {$contract->path} sekarang {$validated['status']}.");
    }

    // =========================================================
    // TAB 3: OBSIDIAN VAULT READER
    // =========================================================

    public function obsidianReader(Request $request)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);

        $forceRefresh = $request->boolean('sync', false);
        $search = trim((string) $request->query('q', ''));

        $vaultIndex = $this->vault->getVaultIndex(
            $project->obsidian_github_repo ?? '',
            $project->obsidian_branch ?? 'main',
            $project->obsidian_root_path ?? '',
            $forceRefresh
        );

        $allFiles = $vaultIndex['files'];
        $filteredFiles = $search === '' ? $allFiles : array_values(array_filter($allFiles, function ($f) use ($search) {
            return str_contains(strtolower($f['title']), strtolower($search))
                || str_contains(strtolower($f['relative']), strtolower($search));
        }));

        $folders = [];
        foreach ($filteredFiles as $file) {
            $folders[$file['folder']][] = $file;
        }

        $requestedNote = (string) $request->query('note', '');
        $activeFile = collect($allFiles)->firstWhere('path', $requestedNote) ?? ($allFiles[0] ?? null);

        $rendered = ['frontmatter' => [], 'html' => '<p class="text-sm text-slate-500">Pilih catatan di sebelah kiri.</p>'];
        if ($activeFile) {
            $rawContent = $this->vault->getNoteContent(
                $vaultIndex['repo'],
                $vaultIndex['branch'],
                $activeFile['path'],
                $vaultIndex['source'],
                $forceRefresh
            );
            $rendered = $this->vault->parseAndRender($rawContent, $allFiles, route('eskul.obsidian'));
        }

        return view('sentry.obsidian_reader', [
            'project' => $project,
            'currentUser' => $user,
            'vaultIndex' => $vaultIndex,
            'folders' => $folders,
            'activeFile' => $activeFile,
            'rendered' => $rendered,
            'search' => $search,
        ]);
    }

    public function updateObsidianConfig(Request $request)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);

        $validated = $request->validate([
            'obsidian_github_repo' => ['required', 'string', 'max:180'],
            'obsidian_branch' => ['required', 'string', 'max:60'],
            'obsidian_root_path' => ['nullable', 'string', 'max:150'],
            'apply_all_projects' => ['nullable', 'boolean'],
        ]);

        $repoInput = GuardrailService::normalizeGithubRepo($validated['obsidian_github_repo'])
            ?? trim($validated['obsidian_github_repo']);

        $payload = [
            'obsidian_github_repo' => $repoInput,
            'obsidian_branch' => trim($validated['obsidian_branch']),
            'obsidian_root_path' => trim((string) ($validated['obsidian_root_path'] ?? ''), '/'),
        ];

        $applyAll = $request->boolean('apply_all_projects', true);
        if ($applyAll) {
            SentryProject::query()->update($payload);
            $msg = "Vault Obsidian terpadu \"{$repoInput}\" berhasil diterapkan ke seluruh projek.";
        } else {
            $project->update($payload);
            $msg = "Vault Obsidian berhasil dihubungkan ke repo GitHub \"{$repoInput}\".";
        }

        return redirect()->route('eskul.obsidian', ['sync' => 1])
            ->with('sentry_success', $msg);
    }

    // =========================================================
    // PENGATURAN GUARDRAIL SEKUNDER (.internal)
    // =========================================================

    public function guardrail(Request $request)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);
        $checkResult = session('guardrail_last_result');

        $divisions = $project->divisions()->orderBy('id')->get();
        $validDivisionIds = $divisions->pluck('id')->all();

        if ($user->isTefa() && $membership?->division_id) {
            $myDivId = (int) $membership->division_id;
            $groupFilter = $myDivId;
            $divisions = $divisions->where('id', $myDivId)->values();
            $visibleDivisions = $divisions;
        } else {
            $requestedGroup = (string) $request->query('group', 'ALL');
            $groupFilter = ($requestedGroup !== 'ALL' && in_array((int) $requestedGroup, $validDivisionIds, true))
                ? (int) $requestedGroup
                : 'ALL';

            $visibleDivisions = $groupFilter === 'ALL'
                ? $divisions
                : $divisions->where('id', $groupFilter)->values();
        }

        $severityRank = ['FAILED' => 0, 'WARNING' => 1, 'PASSED' => 2];
        $prTasksByGroup = [];
        $groupSummaries = [];
        $effectiveRulesByGroup = [];

        $visibleDivisionIds = $visibleDivisions->pluck('id')->all();
        $allPrTasks = SentryTask::with('assignee')
            ->where('project_id', $project->id)
            ->whereIn('division_id', $visibleDivisionIds)
            ->where(function ($q) {
                $q->whereNotNull('github_pr_url')->orWhereNotNull('integrity_check');
            })
            ->get()
            ->groupBy('division_id');

        foreach ($visibleDivisions as $div) {
            $prTasks = $allPrTasks->get($div->id, collect())
                ->sortBy(fn ($t) => $severityRank[$t->integrity_check['status'] ?? 'PASSED'] ?? 3)
                ->values();

            $prTasksByGroup[$div->id] = $prTasks;
            $groupSummaries[$div->id] = [
                'total' => $prTasks->count(),
                'passed' => $prTasks->filter(fn ($t) => ($t->integrity_check['status'] ?? '') === 'PASSED')->count(),
                'warning' => $prTasks->filter(fn ($t) => ($t->integrity_check['status'] ?? '') === 'WARNING')->count(),
                'failed' => $prTasks->filter(fn ($t) => ($t->integrity_check['status'] ?? '') === 'FAILED')->count(),
            ];
            $effectiveRulesByGroup[$div->id] = [
                'repo' => $this->workspace->divisionRepo($project, $div),
                'uses_custom_repo' => ! empty($div->github_repo),
                'effective_protected' => $this->workspace->effectiveProtectedFiles($project, $div),
                'allowed_files' => $this->workspace->divisionAllowedFiles($div),
                'extra_protected' => array_values(array_filter($div->extra_protected_files ?? [])),
            ];
        }

        return view('sentry.guardrail', [
            'project' => $project,
            'currentUser' => $user,
            'membership' => $membership,
            'divisions' => $divisions,
            'visibleDivisions' => $visibleDivisions,
            'groupFilter' => $groupFilter,
            'checkResult' => $checkResult,
            'connectionResult' => session('guardrail_connection_result'),
            'prTasksByGroup' => $prTasksByGroup,
            'groupSummaries' => $groupSummaries,
            'effectiveRulesByGroup' => $effectiveRulesByGroup,
        ]);
    }

    public function testGithubConnection(Request $request)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);

        $officialRepo = $this->workspace->divisionRepo($project);
        $diag = $this->guardrail->testRepositoryConnection($officialRepo);

        return back()->with('guardrail_connection_result', $diag);
    }

    public function runGuardrailCheck(Request $request)
    {
        $project = $this->ctxProject($request);

        $validated = $request->validate([
            'pr_input' => ['required', 'string', 'max:500'],
            'group_id' => ['nullable', 'integer'],
        ]);

        $division = ! empty($validated['group_id'])
            ? $project->divisions()->where('id', (int) $validated['group_id'])->first()
            : null;

        $officialRepo = $this->workspace->divisionRepo($project, $division);
        $input = trim($validated['pr_input']);

        if (preg_match('/github\.com\/([^\/]+\/[^\/]+)\/pull\/(\d+)/i', $input, $m)) {
            $submittedRepo = GuardrailService::normalizeGithubRepo($m[1]) ?? trim($m[1]);
            if (strtolower($submittedRepo) !== strtolower($officialRepo)) {
                return back()->with(
                    'sentry_error',
                    "PR ditolak: URL Pull Request harus berasal dari repositori resmi ({$officialRepo}), bukan {$submittedRepo}."
                );
            }
            $prNumber = (int) $m[2];
        } else {
            $digits = preg_replace('/\D+/', '', $input);
            if ($digits === '' || (int) $digits < 1) {
                return back()->with(
                    'sentry_error',
                    'Format PR tidak valid. Masukkan URL Pull Request GitHub atau angka nomor PR (misal: #21).'
                );
            }
            $prNumber = (int) $digits;
        }

        $protectedFiles = $this->workspace->effectiveProtectedFiles($project, $division);
        $allowedFiles = $this->workspace->divisionAllowedFiles($division);

        $result = $this->guardrail->inspectPullRequest($officialRepo, $prNumber, $protectedFiles, $allowedFiles);
        $result['group_id'] = $division?->id;
        $result['group_label'] = $division ? "{$division->code} — {$division->name}" : 'Aturan Global Proyek';
        $result['repo'] = $officialRepo;
        $result['pr_number'] = $prNumber;

        return back()->with('guardrail_last_result', $result);
    }

    public function addProtectedFile(Request $request)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);

        $validated = $request->validate([
            'filename' => ['required', 'string', 'max:180'],
        ]);

        $file = trim($validated['filename']);
        $files = $project->protected_files ?? SentryWorkspaceService::DEFAULT_PROTECTED_FILES;
        if (! in_array($file, $files, true)) {
            $files[] = $file;
            $project->protected_files = $files;
            $project->save();
        }

        return back()->with('sentry_success', "File '{$file}' ditambahkan ke proteksi global.");
    }

    public function removeProtectedFile(Request $request)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);

        $file = (string) $request->input('filename', '');
        $files = $project->protected_files ?? [];
        $project->protected_files = array_values(array_filter($files, fn ($f) => $f !== $file));
        $project->save();

        return back()->with('sentry_success', "File '{$file}' dilepas dari proteksi global.");
    }

    public function updateGroupGuardrailRule(Request $request, int $divisionId)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);
        $division = $project->divisions()->where('id', $divisionId)->firstOrFail();

        $validated = $request->validate([
            'action' => ['required', 'in:add_allowed,add_extra'],
            'filename' => ['required', 'string', 'max:180'],
        ]);

        $file = trim((string) ($validated['filename'] ?? ''));
        if ($file === '') {
            return back()->with('sentry_error', 'Nama path file wajib diisi.');
        }

        $allowed = $division->allowed_files ?? [];
        $extra = $division->extra_protected_files ?? [];

        if ($validated['action'] === 'add_allowed') {
            $isSensitive = $file === '.env'
                || (str_starts_with($file, '.env.') && ! str_ends_with($file, '.example'))
                || str_contains($file, 'node_modules')
                || str_contains($file, 'vendor');

            if ($isSensitive) {
                return back()->with('sentry_error', "File sensitif '{$file}' tidak boleh masuk pengecualian.");
            }

            if (! in_array($file, $allowed, true)) {
                $allowed[] = $file;
            }
            $extra = array_values(array_filter($extra, fn ($f) => $f !== $file));
            $division->allowed_files = $allowed;
            $division->extra_protected_files = $extra;
            $division->save();

            return back()->with('sentry_success', "Pengecualian '{$file}' diaktifkan untuk {$division->code}.");
        }

        if (! in_array($file, $extra, true)) {
            $extra[] = $file;
        }
        $allowed = array_values(array_filter($allowed, fn ($f) => $f !== $file));
        $division->allowed_files = $allowed;
        $division->extra_protected_files = $extra;
        $division->save();

        return back()->with('sentry_success', "Proteksi tambahan '{$file}' diaktifkan untuk {$division->code}.");
    }

    public function removeGroupGuardrailRule(Request $request, int $divisionId)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);
        $division = $project->divisions()->where('id', $divisionId)->firstOrFail();

        $validated = $request->validate([
            'rule_type' => ['required', 'in:allowed,extra'],
            'filename' => ['required', 'string', 'max:180'],
        ]);

        if ($validated['rule_type'] === 'allowed') {
            $division->allowed_files = array_values(array_filter($division->allowed_files ?? [], fn ($f) => $f !== $validated['filename']));
        } else {
            $division->extra_protected_files = array_values(array_filter($division->extra_protected_files ?? [], fn ($f) => $f !== $validated['filename']));
        }
        $division->save();

        return back()->with('sentry_success', "Aturan file '{$validated['filename']}' dihapus dari {$division->code}.");
    }

    // =========================================================
    // TAB 5: SPRINT MINGGUAN & HISTORI PROGRES PROJEK
    // =========================================================

    public function sprintAndEvaluation(Request $request)
    {
        $user = $this->ctxUser($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);

        $sprints = $project->sprints()->get();
        $onlineCount = $sprints->where('mode', 'ONLINE')->count();
        $offlineCount = $sprints->where('mode', 'OFFLINE_EVALUATION')->count();

        $historyTypeFilter = $request->query('event_type', 'ALL');

        $divisions = $project->divisions()->orderBy('id')->get();
        if ($user->isTefa() && $membership?->division_id) {
            $myDivId = (int) $membership->division_id;
            $divisions = $divisions->where('id', $myDivId)->values();
            $historyGroupFilter = (string) $myDivId;
        } else {
            $historyGroupFilter = (string) $request->query('group', 'ALL');
        }

        $memberships = SentryProjectMembership::with('user')
            ->where('project_id', $project->id)
            ->where('is_active', true)
            ->get();

        $projectTasks = SentryTask::where('project_id', $project->id)
            ->get(['id', 'division_id', 'assignee_user_id', 'status', 'is_custom_for_division', 'github_pr_url', 'division_verified_by_user_id', 'integrity_check', 'last_updated_at']);
        $divisionStatsMap = $this->workspace->computeDivisionStatsBatch($project, $divisions, $projectTasks);
        $memberStatsMap = $this->workspace->computeMemberStatsBatch($project, $projectTasks);
        $emptyMemberStats = [
            'total_tasks' => 0,
            'done_tasks' => 0,
            'pr_submitted' => 0,
            'blocked_count' => 0,
            'guardrail_warnings' => 0,
            'recent_events' => collect(),
        ];

        $divisionReports = [];
        foreach ($divisions as $div) {
            $divMembers = $memberships->where('division_id', $div->id)->values();
            $memberProgress = [];
            foreach ($divMembers as $m) {
                $memberProgress[] = [
                    'membership' => $m,
                    'user' => $m->user,
                    'stats' => $memberStatsMap[(int) $m->user_id] ?? $emptyMemberStats,
                ];
            }
            $divisionReports[] = [
                'division' => $div,
                'stats' => $divisionStatsMap[$div->id] ?? [],
                'members' => $memberProgress,
            ];
        }

        $historyQuery = SentryHistory::with(['actor', 'division'])
            ->where('project_id', $project->id)
            ->latest('id');

        if ($user->isTefa() && $membership?->division_id) {
            $myDivId = (int) $membership->division_id;
            $historyQuery->where(function ($q) use ($myDivId) {
                $q->where('division_id', $myDivId)->orWhereNull('division_id');
            });
        } elseif ($historyGroupFilter !== 'ALL') {
            $historyQuery->where('division_id', (int) $historyGroupFilter);
        }
        if ($historyTypeFilter !== 'ALL') {
            $historyQuery->where('event_type', $historyTypeFilter);
        }

        $historyFeed = $historyQuery->limit(80)->get();

        return view('sentry.sprint', [
            'project' => $project,
            'currentUser' => $user,
            'sprints' => $sprints,
            'divisions' => $divisions,
            'onlineCount' => $onlineCount,
            'offlineCount' => $offlineCount,
            'divisionReports' => $divisionReports,
            'historyFeed' => $historyFeed,
            'historyGroupFilter' => $historyGroupFilter,
            'historyTypeFilter' => $historyTypeFilter,
        ]);
    }

    public function markSprint(Request $request, int $sprintId)
    {
        $mentor = $this->requireInternal($request);
        $project = $this->ctxProject($request);

        $validated = $request->validate([
            'mode' => ['required', 'in:ONLINE,OFFLINE_EVALUATION'],
            'status' => ['required', 'in:PLANNED,ACTIVE,COMPLETED'],
            'date_label' => ['required', 'string', 'max:60'],
            'mentor_note' => ['nullable', 'string', 'max:500'],
        ]);

        $sprint = SentrySprint::where('project_id', $project->id)->findOrFail($sprintId);

        if ($validated['status'] === 'ACTIVE') {
            SentrySprint::where('project_id', $project->id)
                ->where('id', '!=', $sprint->id)
                ->where('status', 'ACTIVE')
                ->update(['status' => 'COMPLETED']);
        }

        $sprint->update([
            'mode' => $validated['mode'],
            'status' => $validated['status'],
            'date_label' => trim($validated['date_label']),
            'mentor_note' => trim((string) ($validated['mentor_note'] ?? '')),
        ]);

        $this->workspace->appendHistory($project, [
            'event_type' => 'SPRINT_MARKED',
            'user_id' => $mentor->id,
            'sprint_id' => $sprint->id,
            'title' => "Jadwal {$sprint->title} ditandai {$sprint->mode} ({$sprint->status})",
            'detail' => $sprint->mentor_note ?: "Mentor memperbarui tanda jadwal sprint ({$sprint->date_label}).",
            'meta' => $sprint->mode,
        ]);

        return back()->with('sentry_success', "Jadwal {$sprint->title} diperbarui.");
    }

    // =========================================================
    // TAB 6: TIM, DIVISI & REKRUTMEN PROJEK
    // =========================================================

    public function groupsAndAccounts(Request $request)
    {
        $user = $this->requireInternal($request);
        $project = $this->ctxProject($request);
        $membership = $this->ctxMembership($request);

        $allDivisions = $project->divisions()->orderBy('id')->get();
        $divisions = ($user->isTefa() && $membership?->division_id)
            ? $allDivisions->where('id', (int) $membership->division_id)->values()
            : $allDivisions;

        $memberships = SentryProjectMembership::with('user')
            ->where('project_id', $project->id)
            ->orderBy('id')
            ->get();

        $membersByDivision = [];
        $divisionStats = $this->workspace->computeDivisionStatsBatch($project, $divisions);
        foreach ($divisions as $div) {
            $membersByDivision[$div->id] = $memberships->where('division_id', $div->id)->values();
        }

        $studentDirectory = collect();
        $unassignedMemberships = collect();
        if ($user->isInternal()) {
            $membershipsByUser = $memberships->keyBy('user_id');
            $divisionsById = $allDivisions->keyBy('id');

            $studentDirectory = SentryUser::tefaAccounts()
                ->where('is_active', true)
                ->orderBy('email')
                ->get()
                ->map(function (SentryUser $student) use ($membershipsByUser, $divisionsById) {
                    $mem = $membershipsByUser->get($student->id);
                    $div = ($mem && $mem->division_id) ? $divisionsById->get($mem->division_id) : null;

                    return (object) [
                        'user' => $student,
                        'membership' => $mem,
                        'division' => $div,
                        'is_placed' => $div !== null,
                        'role' => $mem?->role,
                        'can_verify_division' => (bool) ($mem?->can_verify_division ?? false),
                    ];
                })
                ->sortBy(fn ($row) => ($row->is_placed ? '1_' : '0_') . strtolower($row->user->email))
                ->values();

            $unassignedMemberships = $memberships
                ->filter(fn ($m) => $m->division_id === null && $m->user && $m->user->isTefa())
                ->values();
        }

        $internalUsers = SentryUser::where('is_active', true)
            ->internalAccounts()
            ->orderBy('id')
            ->get();

        $devRoles = $project->available_dev_roles ?: SentryWorkspaceService::DEFAULT_DEV_ROLES;

        return view('sentry.groups', [
            'project' => $project,
            'currentUser' => $user,
            'membership' => $membership,
            'divisions' => $divisions,
            'membersByDivision' => $membersByDivision,
            'divisionStats' => $divisionStats,
            'unassignedMemberships' => $unassignedMemberships,
            'studentDirectory' => $studentDirectory,
            'internalUsers' => $internalUsers,
            'devRoles' => $devRoles,
        ]);
    }

    public function storeGroup(Request $request)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'github_repo' => ['required', 'string', 'max:200'],
        ]);

        $normalizedRepo = GuardrailService::normalizeGithubRepo($validated['github_repo']);
        if (! $normalizedRepo) {
            return back()->with('sentry_error', 'Link atau nama repositori GitHub tidak valid. Gunakan format https://github.com/owner/repo atau owner/repo.');
        }

        $num = $project->divisions()->count() + 1;
        $code = 'TIM-' . str_pad((string) $num, 2, '0', STR_PAD_LEFT);
        $cleanName = trim($validated['name']);

        $division = SentryDivision::create([
            'project_id' => $project->id,
            'code' => $code,
            'name' => $cleanName,
            'github_repo' => $normalizedRepo,
            'subweb_name' => null,
            'subweb_domain' => null,
            'database_name' => null,
            'api_prefix' => '/api/v1',
            'focus' => null,
            'repo_branch' => 'main',
            'extra_protected_files' => [],
            'allowed_files' => [],
        ]);

        return back()->with('sentry_success', "Kelompok \"{$division->name}\" ({$code}) berhasil ditambahkan ke proyek.");
    }

    public function storeAccount(Request $request)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);

        if (! $request->filled('password') && $request->filled('pin')) {
            $request->merge(['password' => $request->input('pin')]);
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['nullable', 'string', 'min:4', 'max:80'],
            'role' => ['nullable', 'string', 'max:64'],
            'group_id' => ['nullable', 'integer'],
            'can_verify_division' => ['nullable', 'boolean'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = SentryUser::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            $password = trim((string) ($validated['password'] ?? ''));
            if ($password === '') {
                return back()->with('sentry_error', 'Password awal wajib diisi untuk akun baru.');
            }

            $user = SentryUser::create([
                'email' => $email,
                'name' => null,
                'password' => Hash::make($password),
                'avatar' => SentryUser::isInternalEmail($email) ? '🛡️' : '👤',
                'is_active' => true,
            ]);
        }

        $divisionId = ! empty($validated['group_id'])
            ? $project->divisions()->where('id', (int) $validated['group_id'])->value('id')
            : null;

        $role = ! empty($validated['role']) ? strtoupper(trim($validated['role'])) : null;
        if ($user->isInternal()) {
            $role = 'MENTOR';
        }

        SentryProjectMembership::updateOrCreate(
            [
                'project_id' => $project->id,
                'user_id' => $user->id,
            ],
            [
                'division_id' => $user->isInternal() ? null : $divisionId,
                'role' => $role,
                'can_verify_division' => $user->isInternal() ? true : $request->boolean('can_verify_division', false),
                'is_active' => true,
            ]
        );

        $statusText = $role ? "Role: {$role}" : 'Menunggu Onboarding pilih Role Dev saat login pertama';

        return back()->with('sentry_success', "Akun {$email} berhasil ditautkan ke proyek ({$statusText}).");
    }

    public function assignAccountGroup(Request $request, int $userId)
    {
        $this->requireInternal($request);
        $project = $this->ctxProject($request);

        $validated = $request->validate([
            'group_id' => ['nullable', 'integer'],
            'role' => ['nullable', 'string', 'max:64'],
            'can_verify_division' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $targetUser = SentryUser::findOrFail($userId);
        $membership = SentryProjectMembership::firstOrNew([
            'project_id' => $project->id,
            'user_id' => $targetUser->id,
        ]);

        if (! $targetUser->isInternal()) {
            $membership->division_id = ! empty($validated['group_id'])
                ? $project->divisions()->where('id', (int) $validated['group_id'])->value('id')
                : null;
            if (array_key_exists('role', $validated)) {
                $membership->role = ! empty($validated['role']) ? strtoupper(trim($validated['role'])) : null;
            }
            $membership->can_verify_division = $request->boolean('can_verify_division', false);
        } else {
            $membership->role = 'MENTOR';
            $membership->can_verify_division = true;
        }

        $membership->is_active = $request->has('is_active') ? $request->boolean('is_active') : true;
        $membership->save();

        $groupLabel = $membership->division_id
            ? ($project->divisions()->where('id', $membership->division_id)->value('name') ?? 'Kelompok')
            : 'Belum Ditempatkan';

        return back()->with('sentry_success', "Penempatan {$targetUser->displayName()} ({$groupLabel}" . ($membership->role ? " • {$membership->role}" : '') . ') diperbarui.');
    }

    public function resetAccountPassword(Request $request, int $userId)
    {
        $this->requireInternal($request);
        $this->ctxProject($request);

        $targetUser = SentryUser::findOrFail($userId);

        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:4', 'max:80'],
        ]);

        $targetUser->password = Hash::make(trim($validated['new_password']));
        $targetUser->password_changed_at = now();
        $targetUser->save();

        return back()->with('sentry_success', "Password untuk {$targetUser->email} berhasil direset.");
    }
}
