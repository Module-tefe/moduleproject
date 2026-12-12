<?php

namespace Tests\Feature;

use App\Models\SentryApiContract;
use App\Models\SentryDivision;
use App\Models\SentryProject;
use App\Models\SentryProjectMembership;
use App\Models\SentryTask;
use App\Models\SentryUseCase;
use App\Models\SentryUser;
use Database\Seeders\SentrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EskulModeTest extends TestCase
{
    use RefreshDatabase;

    private function loginAs(string $email, string $password): \Illuminate\Testing\TestResponse
    {
        return $this->post('/eskul/login', [
            'email' => $email,
            'password' => $password,
        ]);
    }

    public function test_unauthenticated_requests_redirect_to_clean_login_page_without_leaked_credentials(): void
    {
        $protectedRoutes = [
            '/eskul',
            '/eskul/use-cases',
            '/eskul/obsidian',
            '/eskul/guardrail',
            '/eskul/sprint',
            '/eskul/kelompok',
            '/eskul/projects',
        ];

        foreach ($protectedRoutes as $route) {
            $this->get($route)->assertRedirect(route('eskul.login'));
        }

        $loginResponse = $this->get('/eskul/login');
        $loginResponse->assertStatus(200);
        $loginResponse->assertDontSee('Adrigodri123');
        $loginResponse->assertDontSee('majastic123');
        $loginResponse->assertDontSee('quick-switch');
        $loginResponse->assertSee('Masuk ke Workspace');
    }

    public function test_authenticated_pages_load_with_navigation_and_obsidian_integration(): void
    {
        $this->seed(SentrySeeder::class);

        $this->loginAs('damos@majastic.internal', 'Adrigodri123')
            ->assertRedirect(route('eskul.index'));

        $pages = [
            '/eskul' => 'Papan Tugas',
            '/eskul/use-cases' => 'Use Case & Endpoint',
            '/eskul/obsidian' => 'Vault Obsidian',
            '/eskul/guardrail' => 'Guardrail PR',
            '/eskul/sprint' => 'Sprint & Histori',
            '/eskul/kelompok' => 'Tim & Projek',
            '/eskul/projects' => 'Kelola Semua Projek',
        ];

        foreach ($pages as $route => $expectedText) {
            $res = $this->get($route);
            $res->assertStatus(200);
            $res->assertSee($expectedText);
            $res->assertSee(route('eskul.guardrail'), false);
        }

        // UX filter reset chip on board
        $this->get('/eskul?mine=1')
            ->assertStatus(200)
            ->assertSee('Reset Filter');

        $this->get('/eskul/obsidian')
            ->assertStatus(200)
            ->assertSee('01-Aturan-Sprint-dan-PR.md')
            ->assertSee('01-Peta-Sistem-Laravel.md');
    }

    public function test_supabase_plaintext_password_auto_upgrades_to_bcrypt_and_enforces_focused_onboarding(): void
    {
        $this->seed(SentrySeeder::class);
        $project = SentryProject::firstOrFail();

        // Simulasi insert manual langsung di Supabase Table Editor: name NULL, password plaintext, role NULL, division NULL
        $manualUser = SentryUser::create([
            'email' => 'baru.siswa@majastic.tefa',
            'name' => null,
            'password' => 'awal123',
            'is_active' => true,
        ]);

        SentryProjectMembership::create([
            'project_id' => $project->id,
            'user_id' => $manualUser->id,
            'division_id' => null,
            'role' => null,
            'can_verify_division' => false,
            'is_active' => true,
        ]);

        // Mentor (.internal) tambahkan role dev custom pada proyek
        $this->loginAs('damos@majastic.internal', 'Adrigodri123')->assertRedirect(route('eskul.index'));
        $this->put('/eskul/project/dev-roles', [
            'action' => 'add',
            'role_name' => 'MOBILE_DEV',
        ])->assertSessionHas('sentry_success');
        $this->post('/eskul/logout')->assertRedirect(route('eskul.login'));

        // Akun baru (bahkan tanpa membership row sekalipun) login dengan password plaintext -> auto-upgrade ke hash Bcrypt & wajib ke Waiting Screen (/eskul/onboarding)
        $this->loginAs('baru.siswa@majastic.tefa', 'awal123')
            ->assertRedirect(route('eskul.onboarding'));

        $manualUser->refresh();
        $this->assertNotSame('awal123', $manualUser->password);
        $this->assertTrue(Hash::check('awal123', $manualUser->password));
        $this->assertSame('baru.siswa', $manualUser->displayName());

        // Coba akses halaman kerja sebelum ditempatkan Mentor -> dipaksa tetap di layar tunggu (tidak bisa lihat filter semua kelompok!)
        foreach (['/eskul', '/eskul/use-cases', '/eskul/sprint', '/eskul/guardrail', '/eskul/kelompok'] as $blockedRoute) {
            $this->get($blockedRoute)->assertRedirect(route('eskul.onboarding'));
        }

        $waitingPage = $this->get('/eskul/onboarding');
        $waitingPage->assertStatus(200);
        $waitingPage->assertSee('baru.siswa');
        $waitingPage->assertSee('Akun Belum Masuk Kelompok');

        // Siswa tidak dapat memilih role sendiri lewat POST /eskul/onboarding
        $this->post('/eskul/onboarding', [
            'role' => 'MOBILE_DEV',
        ])->assertRedirect(route('eskul.onboarding'))
            ->assertSessionHas('sentry_error');

        $sub1Task = SentryTask::where('project_id', $project->id)->firstOrFail();

        // Mentor melihat seluruh akun siswa di /eskul/kelompok lalu menempatkan siswa ke kelompok + mengatur role-nya
        $this->post('/eskul/logout');
        $this->loginAs('damos@majastic.internal', 'Adrigodri123');
        $this->get('/eskul/kelompok')
            ->assertStatus(200)
            ->assertSee('baru.siswa@majastic.tefa');

        $this->post("/eskul/accounts/{$manualUser->id}/assign", [
            'group_id' => $sub1Task->division_id,
            'role' => 'MOBILE_DEV',
        ])->assertSessionHas('sentry_success');
        $this->post('/eskul/logout');

        // Setelah ditempatkan ke kelompok, siswa masuk Papan Tugas dan STRICT terisolasi hanya ke kelompoknya sendiri
        $this->loginAs('baru.siswa@majastic.tefa', 'awal123')->assertRedirect(route('eskul.index'));

        $otherDiv = SentryDivision::where('project_id', $project->id)
            ->where('id', '!=', $sub1Task->division_id)
            ->firstOrFail();

        $boardRes = $this->get('/eskul?group=ALL');
        $boardRes->assertStatus(200);
        $boardRes->assertDontSee('Semua Kelompok');
        $boardRes->assertDontSee($otherDiv->name);

        $useCaseRes = $this->get("/eskul/use-cases?group={$otherDiv->id}");
        $useCaseRes->assertStatus(200);
        $useCaseRes->assertDontSee('group=ALL', false);
        $useCaseRes->assertDontSee($otherDiv->name);

        $sprintRes = $this->get("/eskul/sprint?group={$otherDiv->id}");
        $sprintRes->assertStatus(200);
        $sprintRes->assertDontSee('Semua Kelompok');
        $sprintRes->assertDontSee($otherDiv->name);

        $guardrailRes = $this->get("/eskul/guardrail?group={$otherDiv->id}");
        $guardrailRes->assertStatus(200);
        $guardrailRes->assertDontSee('Semua Kelompok');
        $guardrailRes->assertDontSee($otherDiv->name);

        // Halaman Tim & Projek tidak boleh diakses siswa (.tefa -> 403) dan menunya tersembunyi di navbar
        $boardRes->assertDontSee(route('eskul.kelompok'), false);
        $this->get('/eskul/kelompok')->assertStatus(403);

        // Akun .tefa yang baru dibuat di DB (belum punya membership projek sama sekali) tetap bisa login dan masuk layar tunggu Mentor
        $unlinkedStudent = SentryUser::create([
            'email' => 'tanpa-tim@majastic.tefa',
            'password' => 'majastic123',
            'is_active' => true,
        ]);
        $this->post('/eskul/logout');
        $this->loginAs('tanpa-tim@majastic.tefa', 'majastic123')
            ->assertRedirect(route('eskul.onboarding'));
        $this->get('/eskul')->assertRedirect(route('eskul.onboarding'));
        $this->get('/eskul/onboarding')
            ->assertStatus(200)
            ->assertSee('Akun Belum Masuk Kelompok');
        $this->post('/eskul/logout');

        // Mentor langsung lihat & tempatkan akun tersebut dari /eskul/kelompok
        $this->loginAs('damos@majastic.internal', 'Adrigodri123');
        $this->get('/eskul/kelompok')
            ->assertStatus(200)
            ->assertSee('tanpa-tim@majastic.tefa');
        $this->post("/eskul/accounts/{$unlinkedStudent->id}/assign", [
            'group_id' => $otherDiv->id,
            'role' => 'FULLSTACK',
        ])->assertSessionHas('sentry_success');
        $this->post('/eskul/logout');

        $this->loginAs('baru.siswa@majastic.tefa', 'awal123')->assertRedirect(route('eskul.index'));

        $this->post("/eskul/tasks/{$sub1Task->id}/status", [
            'status' => 'IN_PROGRESS',
        ])->assertSessionHas('sentry_success');

        $this->assertDatabaseHas('sentry_tasks', [
            'id' => $sub1Task->id,
            'status' => 'IN_PROGRESS',
        ]);
    }

    public function test_strict_multi_project_isolation_between_internal_and_tefa_accounts(): void
    {
        $this->seed(SentrySeeder::class);
        $mentor = SentryUser::where('email', 'damos@majastic.internal')->firstOrFail();

        $this->loginAs('damos@majastic.internal', 'Adrigodri123')->assertRedirect(route('eskul.index'));

        // Mentor (.internal) membuat Proyek #2 (reusing mentor sama)
        $this->post('/eskul/projects', [
            'name' => 'Portal Sekolah Angkatan 2026',
            'description' => 'Proyek terisolasi angkatan baru',
            'status' => 'ACTIVE',
            'multi_division_mode' => 1,
            'mentor_user_id' => $mentor->id,
            'github_repo' => 'majastic/portal-2026',
            'dev_roles_csv' => 'BACKEND,FRONTEND',
        ])->assertRedirect(route('eskul.kelompok'));

        $project2 = SentryProject::where('name', 'Portal Sekolah Angkatan 2026')->firstOrFail();
        $this->assertSame($mentor->id, $project2->mentor_user_id);

        $this->post('/eskul/logout');

        // Dev .tefa dari Proyek #1 tidak boleh mengakses halaman /eskul/projects maupun Proyek #2
        $this->loginAs('hanan@majastic.tefa', 'majastic123')->assertRedirect(route('eskul.index'));
        $this->get('/eskul/projects')->assertStatus(403);
        $this->get("/eskul?project={$project2->id}")->assertStatus(403);
        $this->post("/eskul/projects/{$project2->id}/switch")->assertStatus(403);
        $this->post('/eskul/logout');

        // Mentor (.internal) bebas berpindah antar Proyek #1 dan Proyek #2
        $this->loginAs('damos@majastic.internal', 'Adrigodri123');
        $this->post("/eskul/projects/{$project2->id}/switch")
            ->assertRedirect(route('eskul.index'));
        $this->get('/eskul')
            ->assertStatus(200)
            ->assertSee('Portal Sekolah Angkatan 2026');
    }

    public function test_division_api_contract_guardrail_pr_verification_and_obsidian_export(): void
    {
        $this->seed(SentrySeeder::class);
        $project = SentryProject::firstOrFail();
        $sub1 = SentryDivision::where('project_id', $project->id)->where('code', 'SUB-01')->firstOrFail();
        $sub2 = SentryDivision::where('project_id', $project->id)->where('code', 'SUB-02')->firstOrFail();

        // Login sebagai Hanan (FULLSTACK + Verifier SUB-01)
        $this->loginAs('hanan@majastic.tefa', 'majastic123')->assertRedirect(route('eskul.index'));

        // Hanan boleh buat API Contract di SUB-01
        $this->post('/eskul/api-contracts', [
            'provider_group_id' => $sub1->id,
            'name' => 'GET Verifikasi Token Lintas Sub-Web',
            'method' => 'GET',
            'path' => '/api/v1/sso/verify',
            'auth_type' => 'Bearer Sanctum Token',
            'status' => 'MOCK_READY',
            'version' => 'v1.1',
            'consumer_group_ids' => [$sub2->id],
            'response_success_example' => '{"valid":true,"division":"SUB-01"}',
        ])->assertSessionHas('sentry_success');

        $this->assertDatabaseHas('sentry_api_contracts', [
            'project_id' => $project->id,
            'provider_division_id' => $sub1->id,
            'path' => '/api/v1/sso/verify',
        ]);

        // Hanan DILARANG membuat API Contract milik SUB-02
        $this->post('/eskul/api-contracts', [
            'provider_group_id' => $sub2->id,
            'name' => 'Ilegal Cross Division Contract',
            'method' => 'POST',
            'path' => '/api/v1/kasir/hack',
            'auth_type' => 'None',
            'status' => 'DRAFT',
            'response_success_example' => '{}',
        ])->assertStatus(403);

        // Setor PR #29 (simulasi menyentuh file terproteksi -> WARNING) pada task SUB-01
        $sub1Task = SentryTask::where('project_id', $project->id)
            ->where('division_id', $sub1->id)
            ->firstOrFail();

        $this->post("/eskul/tasks/{$sub1Task->id}/submit-pr", [
            'github_pr_url' => '#29',
            'pr_summary' => 'Update composer dependency untuk SSO client.',
        ])->assertSessionHas('sentry_error');

        $sub1Task->refresh();
        $this->assertSame('REVIEW', $sub1Task->status);
        $this->assertSame('WARNING', $sub1Task->integrity_check['status']);

        // Verifikator Divisi (Hanan) memverifikasi tahap divisi
        $this->post("/eskul/tasks/{$sub1Task->id}/verify-division")
            ->assertSessionHas('sentry_success');

        // Hanan (.tefa) tidak boleh langsung menyetujui DONE
        $this->post("/eskul/tasks/{$sub1Task->id}/status", [
            'status' => 'DONE',
        ])->assertSessionHas('sentry_error');
        $this->post('/eskul/logout');

        // Mentor (.internal) approve DONE dan fitur Tarik ke Obsidian telah dihapus (404)
        $this->loginAs('damos@majastic.internal', 'Adrigodri123');
        $this->post("/eskul/tasks/{$sub1Task->id}/status", [
            'status' => 'DONE',
        ])->assertSessionHas('sentry_success');

        $this->assertDatabaseHas('sentry_tasks', [
            'id' => $sub1Task->id,
            'status' => 'DONE',
        ]);

        $this->get('/eskul/export-obsidian')->assertStatus(404);
        $this->get('/eskul/export-obsidian/download')->assertStatus(404);
    }

    public function test_unified_sso_login_from_portal_belajar_auto_authenticates_majastic_sentry_and_persists_cache_cookie(): void
    {
        $this->seed(SentrySeeder::class);

        // Portal Belajar login page uses its own design & leaks no passwords
        $belajarLogin = $this->get('/belajar/login');
        $belajarLogin->assertStatus(200);
        $belajarLogin->assertSee('Masuk ke Portal Belajar RPL');
        $belajarLogin->assertDontSee('Adrigodri123');

        // Login via Portal Belajar
        $loginRes = $this->post('/belajar/login', [
            'email' => 'damos@majastic.internal',
            'password' => 'Adrigodri123',
            'remember' => '1',
        ]);
        $loginRes->assertRedirect(route('belajar.index'));
        $loginRes->assertCookie(\App\Services\SentryWorkspaceService::REMEMBER_COOKIE_NAME);

        // Portal Belajar page shows active SSO status
        $this->get('/belajar')
            ->assertStatus(200)
            ->assertSee('damos@majastic.internal')
            ->assertSee('Buka Majastic Sentry');

        // Endpoint SSO status confirms authenticated
        $this->getJson('/auth/sso-status')
            ->assertStatus(200)
            ->assertJson([
                'authenticated' => true,
                'email' => 'damos@majastic.internal',
            ]);

        // Directly entering Majastic Sentry works with zero re-login
        $this->get('/eskul')
            ->assertStatus(200)
            ->assertSee('Papan Tugas');

        // Visiting /eskul/login while authenticated auto-redirects into /eskul
        $this->get('/eskul/login')
            ->assertRedirect(route('eskul.index'));

        // Simulate cleared PHP session while persistent remember cache cookie remains
        $rememberCookie = $loginRes->getCookie(\App\Services\SentryWorkspaceService::REMEMBER_COOKIE_NAME, true);
        $this->assertNotNull($rememberCookie);
        $this->flushSession();

        // Visiting Portal Belajar login with ONLY the persistent cache cookie restores session & auto-skips login form
        $this->withCookie(\App\Services\SentryWorkspaceService::REMEMBER_COOKIE_NAME, $rememberCookie->getValue())
            ->get('/belajar/login')
            ->assertRedirect(route('belajar.index'));

        // After session restoration from cookie, Majastic Sentry is directly accessible again
        $this->get('/eskul')
            ->assertStatus(200)
            ->assertSee('Papan Tugas');

        // Unified logout revokes remember_token & invalidates both Portal Belajar and Majastic Sentry
        $this->post('/belajar/logout')
            ->assertRedirect(route('belajar.login'))
            ->assertSessionHas('sso_clear_cache', true);

        $this->get('/belajar')->assertRedirect(route('belajar.login'));

        $user = SentryUser::where('email', 'damos@majastic.internal')->firstOrFail();
        $this->assertNull($user->remember_token);

        $this->getJson('/auth/sso-status')
            ->assertStatus(200)
            ->assertJson(['authenticated' => false]);

        $this->get('/eskul')->assertRedirect(route('eskul.login'));

        // Reverse flow: logging in via Majastic Sentry immediately authenticates Portal Belajar too
        $this->post('/eskul/login', [
            'email' => 'damos@majastic.internal',
            'password' => 'Adrigodri123',
            'remember' => '1',
        ])->assertRedirect(route('eskul.index'));

        $this->get('/belajar')
            ->assertStatus(200)
            ->assertSee('damos@majastic.internal')
            ->assertSee('Buka Majastic Sentry');

        $this->get('/belajar/login')
            ->assertRedirect(route('belajar.index'));
    }

    public function test_smk_tag_account_has_full_internal_mentor_authority(): void
    {
        $this->seed(SentrySeeder::class);

        $guru = SentryUser::create([
            'email' => 'guru@majastic.smk',
            'name' => null,
            'password' => 'smk123',
            'avatar' => '🛡️',
            'is_active' => true,
        ]);

        $this->assertTrue($guru->isInternal());
        $this->assertFalse($guru->isTefa());
        $this->assertSame('Guru (.smk)', $guru->tierLabel());

        // Login tanpa membership projek pun tetap bisa mengakses seluruh proyek & Portal Belajar (.internal parity)
        $this->post('/belajar/login', [
            'email' => 'guru@majastic.smk',
            'password' => 'smk123',
        ])->assertRedirect(route('belajar.index'));

        $this->get('/belajar')
            ->assertStatus(200)
            ->assertSee('Guru (.smk)');

        $this->get('/eskul/projects')
            ->assertStatus(200)
            ->assertSee('Kelola Semua Projek')
            ->assertSee('guru@majastic.smk');
    }

    public function test_official_single_repo_pr_enforcement_diagnostics_and_shared_obsidian_vault(): void
    {
        $this->seed(SentrySeeder::class);
        $project = SentryProject::firstOrFail();
        $sub1 = SentryDivision::where('project_id', $project->id)->where('code', 'SUB-01')->firstOrFail();
        $task = SentryTask::where('project_id', $project->id)->where('division_id', $sub1->id)->firstOrFail();

        // 1) Siswa dilarang setor PR dari repo di luar repositori resmi projek
        $this->loginAs('hanan@majastic.tefa', 'majastic123')->assertRedirect(route('eskul.index'));
        $this->post("/eskul/tasks/{$task->id}/submit-pr", [
            'github_pr_url' => 'https://github.com/akun-asing/repo-palsu/pull/15',
        ])->assertSessionHas('sentry_error');

        // 2) PR yang FAILED (menyentuh .env pada simulasi #404) tetap tercatat FAILED dan tidak naik ke REVIEW
        $this->post("/eskul/tasks/{$task->id}/submit-pr", [
            'github_pr_url' => '#404',
        ])->assertSessionHas('sentry_error');
        $task->refresh();
        $this->assertSame('FAILED', $task->integrity_check['status']);
        $this->assertNotSame('REVIEW', $task->status);
        $this->post('/eskul/logout');

        // 3) Mentor (.smk/.internal) uji koneksi GitHub, normalisasi URL .git menjadi owner/repo, dan apply 1 Obsidian Vault ke semua projek
        SentryUser::create([
            'email' => 'guru@majastic.smk',
            'password' => 'smk123',
            'is_active' => true,
        ]);
        $this->loginAs('guru@majastic.smk', 'smk123')->assertRedirect(route('eskul.index'));

        $this->post('/eskul/guardrail/test-connection')
            ->assertSessionHas('guardrail_connection_result');

        // Input non-numerik pada cek PR harus ditolak bersih (tidak diam-diam dianggap PR #1)
        $this->post('/eskul/guardrail/check', [
            'pr_input' => 'abc',
        ])->assertSessionHas('sentry_error');

        $this->put('/eskul/project', [
            'name' => $project->name,
            'status' => 'ACTIVE',
            'github_repo' => 'https://github.com/Module-tefe/tefa-core.git',
        ])->assertSessionHas('sentry_success');
        $project->refresh();
        $this->assertSame('Module-tefe/tefa-core', $project->github_repo);

        // Vault Obsidian bawaan berisi proses bisnis & standar coding serta bisa diterapkan ke semua projek
        $this->get('/eskul/obsidian')
            ->assertStatus(200)
            ->assertSee('01-Alur-Proses-Bisnis-Umum.md')
            ->assertSee('01-Aturan-GitHub-Branch-dan-Commit.md');

        $this->put('/eskul/obsidian/config', [
            'obsidian_github_repo' => 'https://github.com/Module-tefe/obsidian-standar.git',
            'obsidian_branch' => 'main',
            'apply_all_projects' => '1',
        ])->assertRedirect(route('eskul.obsidian', ['sync' => 1]));

        $project->refresh();
        $this->assertSame('Module-tefe/obsidian-standar', $project->obsidian_github_repo);
    }

    public function test_fresh_empty_project_with_accounts_renders_all_sentry_pages_cleanly(): void
    {
        $mentor = SentryUser::create([
            'email' => 'damos@majastic.internal',
            'password' => Hash::make('Adrigodri123'),
            'avatar' => '🛡️',
            'is_active' => true,
        ]);

        $project = SentryProject::create([
            'name' => 'Projek Baru — Majastic Ecosystem',
            'slug' => 'projek-baru-majastic',
            'description' => 'Projek kosong siap dikonfigurasi oleh Mentor & Guru.',
            'status' => 'ACTIVE',
            'multi_division_mode' => true,
            'github_repo' => 'Module-tefe/starter-core',
            'protected_files' => \App\Services\SentryWorkspaceService::DEFAULT_PROTECTED_FILES,
            'master_tables' => [],
            'available_dev_roles' => \App\Services\SentryWorkspaceService::DEFAULT_DEV_ROLES,
            'mentor_user_id' => $mentor->id,
        ]);

        SentryProjectMembership::create([
            'project_id' => $project->id,
            'user_id' => $mentor->id,
            'division_id' => null,
            'role' => 'MENTOR',
            'can_verify_division' => true,
            'is_active' => true,
        ]);

        app(\App\Services\SentryWorkspaceService::class)->createDefaultSprints($project);

        $this->loginAs('damos@majastic.internal', 'Adrigodri123')->assertRedirect(route('eskul.index'));

        foreach ([
            '/eskul',
            '/eskul/use-cases',
            '/eskul/obsidian',
            '/eskul/guardrail',
            '/eskul/sprint',
            '/eskul/kelompok',
            '/eskul/projects',
        ] as $route) {
            $this->get($route)->assertStatus(200);
        }
    }

    public function test_shared_use_case_workflow_for_competing_groups(): void
    {
        $mentor = SentryUser::create([
            'email' => 'damos@majastic.internal',
            'password' => Hash::make('Adrigodri123'),
            'avatar' => '🛡️',
            'is_active' => true,
        ]);

        $student = SentryUser::create([
            'email' => 'aditya-aruna@majastic.tefa',
            'password' => Hash::make('majastic123'),
            'avatar' => '💻',
            'is_active' => true,
        ]);

        $project = SentryProject::create([
            'name' => 'LabCare — Ticketing & Maintenance Lab Komputer',
            'slug' => 'labcare-comp',
            'description' => 'Kompetisi pembuatan sistem LabCare antar kelompok.',
            'status' => 'ACTIVE',
            'multi_division_mode' => true,
            'github_repo' => 'Module-tefe/labcare',
            'protected_files' => \App\Services\SentryWorkspaceService::DEFAULT_PROTECTED_FILES,
            'master_tables' => [],
            'available_dev_roles' => \App\Services\SentryWorkspaceService::DEFAULT_DEV_ROLES,
            'mentor_user_id' => $mentor->id,
        ]);

        SentryProjectMembership::create([
            'project_id' => $project->id,
            'user_id' => $mentor->id,
            'division_id' => null,
            'role' => 'MENTOR',
            'can_verify_division' => true,
            'is_active' => true,
        ]);

        app(\App\Services\SentryWorkspaceService::class)->createDefaultSprints($project);

        // Mentor membuat dua kelompok langsung menggunakan nama kelompok + link repositori GitHub
        $this->loginAs('damos@majastic.internal', 'Adrigodri123')->assertRedirect(route('eskul.index'));

        $this->post('/eskul/groups', [
            'name' => 'Kelompok 1 — Alpha',
            'github_repo' => 'https://github.com/Module-tefe/labcare-tim1.git',
        ])->assertSessionHas('sentry_success');

        $this->post('/eskul/groups', [
            'name' => 'Kelompok 2 — Beta',
            'github_repo' => 'Module-tefe/labcare-tim2',
        ])->assertSessionHas('sentry_success');

        $group1 = SentryDivision::where('project_id', $project->id)->where('name', 'Kelompok 1 — Alpha')->firstOrFail();
        $group2 = SentryDivision::where('project_id', $project->id)->where('name', 'Kelompok 2 — Beta')->firstOrFail();
        $this->assertSame('Module-tefe/labcare-tim1', $group1->github_repo);
        $this->assertSame('Module-tefe/labcare-tim2', $group2->github_repo);

        // Pastikan kelompok baru tidak otomatis diisi dummy UseCase/Task
        $this->assertSame(0, SentryUseCase::where('project_id', $project->id)->count());

        // Mentor membuat Shared Use Case (group_id kosong -> division_id = null)
        $this->post('/eskul/use-cases', [
            'group_id' => '',
            'code' => 'UC-01',
            'title' => 'Pelaporan Kerusakan Perangkat & Furnitur Lab',
            'business_goal' => 'Siswa/guru melaporkan kerusakan PC maupun meja/kursi lab beserta foto dan lokasi.',
        ])->assertSessionHas('sentry_success');

        $uc = SentryUseCase::where('project_id', $project->id)->where('code', 'UC-01')->firstOrFail();
        $this->assertNull($uc->division_id);

        // Tempatkan siswa (role UI_FE) ke Kelompok 1
        SentryProjectMembership::create([
            'project_id' => $project->id,
            'user_id' => $student->id,
            'division_id' => $group1->id,
            'role' => 'UI_FE',
            'can_verify_division' => false,
            'is_active' => true,
        ]);

        // Siswa Kelompok 1 boleh mendaftarkan Endpoint kelompoknya sendiri terkait UC-01
        $this->loginAs('aditya-aruna@majastic.tefa', 'majastic123')->assertRedirect(route('eskul.index'));

        $this->get('/eskul/use-cases')
            ->assertStatus(200)
            ->assertSee('UC-01')
            ->assertSee('Pelaporan Kerusakan Perangkat &amp; Furnitur Lab', false);

        $this->post('/eskul/api-contracts', [
            'provider_group_id' => $group1->id,
            'use_case_id' => $uc->id,
            'name' => 'Buat Tiket Kerusakan Lab',
            'method' => 'POST',
            'path' => '/api/v1/tickets',
            'auth_type' => 'Bearer Sanctum',
            'status' => 'MOCK_READY',
            'version' => 'v1.0',
            'response_success_example' => '{"ticket_id":101,"status":"OPEN"}',
        ])->assertSessionHas('sentry_success');

        // Siswa Kelompok 1 dilarang mendaftarkan Endpoint di Kelompok 2
        $this->post('/eskul/api-contracts', [
            'provider_group_id' => $group2->id,
            'use_case_id' => $uc->id,
            'name' => 'Tiket Ilegal',
            'method' => 'POST',
            'path' => '/api/v1/hack',
            'auth_type' => 'None',
            'status' => 'DRAFT',
            'response_success_example' => '{}',
        ])->assertStatus(403);

        // Mentor boleh menghapus Use Case
        $this->loginAs('damos@majastic.internal', 'Adrigodri123');
        $this->delete("/eskul/use-cases/{$uc->id}")
            ->assertSessionHas('sentry_success');
        $this->assertDatabaseMissing('sentry_use_cases', ['id' => $uc->id]);
    }
}
