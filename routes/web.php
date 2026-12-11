<?php

use App\Http\Controllers\BelajarController;
use App\Http\Controllers\KurikulumController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\SentryController;
use App\Http\Controllers\UkkController;
use App\Http\Controllers\UnifiedAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Portal Kurikulum Pemrograman Web SMK & Majastic Sentry
|--------------------------------------------------------------------------
*/

// Endpoint pengecekan cache / status sesi SSO terpadu (lintas Portal Belajar & Majastic Sentry)
Route::get('/auth/sso-status', [UnifiedAuthController::class, 'ssoStatus'])->name('auth.sso-status');

// Autentikasi Portal Belajar (Terbuka untuk Tamu, otomatis lewat jika sesi/cache SSO aktif)
Route::prefix('belajar')->name('belajar.')->group(function () {
    Route::get('/login', [UnifiedAuthController::class, 'belajarLoginPage'])->name('login');
    Route::post('/login', [UnifiedAuthController::class, 'belajarLoginProcess'])->name('login.process');
});

// ==========================================
// PORTAL BELAJAR TERPROTEKSI: KURIKULUM 6 LEVEL (DASAR -> ADVANCE -> UJIKOM)
// Wajib Login Terpadu (.internal / .tefa) sebelum mengakses modul & materi
// ==========================================
Route::middleware('belajar.auth')->group(function () {
    // Halaman Utama: Peta Kurikulum Terstruktur (Level 1 -> Level 6 Ujikom)
    Route::get('/', [BelajarController::class, 'index'])->name('home');

    Route::prefix('belajar')->name('belajar.')->group(function () {
        Route::get('/', [BelajarController::class, 'index'])->name('index');
        Route::post('/logout', [UnifiedAuthController::class, 'belajarLogout'])->name('logout');

        // Modul Kurikulum Khusus (Level 1, 2, 4 RBAC, & 6 Platform/PKL)
        Route::get('/kurikulum/algoritma/{sub}', [KurikulumController::class, 'algoritmaSub'])->name('kurikulum.algoritma.sub');
        Route::get('/kurikulum/{slug}', [KurikulumController::class, 'show'])->name('kurikulum.show');

        // Level 3: Modul 1-6 Inti Framework Laravel
        Route::get('/modul-1', [BelajarController::class, 'modul1'])->name('modul1');
        Route::get('/modul-2', [BelajarController::class, 'modul2'])->name('modul2');
        Route::get('/modul-3', [BelajarController::class, 'modul3'])->name('modul3');
        Route::get('/modul-4', [BelajarController::class, 'modul4'])->name('modul4');
        Route::get('/modul-5', [BelajarController::class, 'modul5'])->name('modul5');
        Route::get('/modul-6', [BelajarController::class, 'modul6'])->name('modul6');

        // Level 4: Laboratorium Keamanan Web (6 Tipe Keamanan)
        Route::get('/keamanan', [SecurityController::class, 'index'])->name('keamanan');
        Route::post('/keamanan/role-check', [SecurityController::class, 'simulateRoleCheck'])->name('keamanan.role');
        Route::post('/keamanan/rate-limit', [SecurityController::class, 'simulateRateLimit'])->name('keamanan.ratelimit');
        Route::post('/keamanan/rate-limit-reset', [SecurityController::class, 'resetRateLimit'])->name('keamanan.ratelimit.reset');
        Route::post('/keamanan/hash', [SecurityController::class, 'simulateHash'])->name('keamanan.hash');
        Route::post('/keamanan/xss', [SecurityController::class, 'simulateXss'])->name('keamanan.xss');
        Route::post('/keamanan/mass-assignment', [SecurityController::class, 'simulateMassAssignment'])->name('keamanan.massassignment');

        // Level 5: Materi Lanjutan (7 Konsep Inti Arsitektur Laravel Modern)
        Route::get('/materi-lanjutan', [BelajarController::class, 'materiLanjutan'])->name('materi.lanjutan');
        Route::get('/materi-lanjutan/1-route-model-binding', [BelajarController::class, 'lanjutanTopik1'])->name('materi.lanjutan.1');
        Route::get('/materi-lanjutan/2-relasi-eager-loading', [BelajarController::class, 'lanjutanTopik2'])->name('materi.lanjutan.2');
        Route::get('/materi-lanjutan/3-storage-symlink', [BelajarController::class, 'lanjutanTopik3'])->name('materi.lanjutan.3');
        Route::get('/materi-lanjutan/4-database-transactions', [BelajarController::class, 'lanjutanTopik4'])->name('materi.lanjutan.4');
        Route::get('/materi-lanjutan/5-accessors-mutators', [BelajarController::class, 'lanjutanTopik5'])->name('materi.lanjutan.5');
        Route::get('/materi-lanjutan/6-model-observers', [BelajarController::class, 'lanjutanTopik6'])->name('materi.lanjutan.6');
        Route::get('/materi-lanjutan/7-middleware-pipeline', [BelajarController::class, 'lanjutanTopik7'])->name('materi.lanjutan.7');

        // Level 6 (Puncak): Panduan Materi & Simulator Ujikom / UKK RPL 2026/2027
        Route::get('/ukk', [UkkController::class, 'panduan'])->name('ukk.panduan');
        Route::get('/ukk/uji-kompetensi', [UkkController::class, 'ujiKompetensi'])->name('ukk.uji');
    });

    // API Simulator Ketersediaan Slug (dipakai di Simulator Panduan & Uji UKK)
    Route::get('/api/check-slug', [UkkController::class, 'checkSlug'])->name('api.check-slug');

    // Bahan Template Statis Mentah (Pendukung Bootstrap -> Blade Studio Modul 3)
    Route::prefix('template-statis')->group(function () {
        Route::get('/', function () {
            return view('template_statis.index');
        })->name('template.index');

        Route::get('/tambah', function () {
            return view('template_statis.tambah');
        })->name('template.tambah');

        Route::get('/edit', function () {
            return view('template_statis.edit');
        })->name('template.edit');
    });
});

// ==========================================
// PILAR 5: MAJASTIC SENTRY — KHUSUS KELAS 11 (SMKN 1 MAJALENGKA)
// Workspace Switcher: Papan Tugas, Use Case & Endpoint, Obsidian Vault (GitHub), Guardrail PR, Sprint & Evaluasi, Kelompok & Akun
// ==========================================
Route::prefix('eskul')->name('eskul.')->group(function () {
    // Autentikasi Bersih (Zero Public Signup, No Quick-Switch)
    Route::get('/login', [SentryController::class, 'loginPage'])->name('login');
    Route::post('/login', [SentryController::class, 'loginProcess'])->name('login.process');

    // Seluruh Workspace Terproteksi Hard Auth Gate & Isolasi Projek
    Route::middleware('sentry.auth')->group(function () {
        Route::post('/logout', [SentryController::class, 'logout'])->name('logout');
        Route::post('/password', [SentryController::class, 'updateOwnPassword'])->name('password.update');

        // Onboarding Pemilihan Role Dev (khusus .tefa yang role-nya masih NULL)
        Route::get('/onboarding', [SentryController::class, 'onboardingPage'])->name('onboarding');
        Route::post('/onboarding', [SentryController::class, 'onboardingStore'])->name('onboarding.store');

        // Manajemen Multi-Projek (Scalable per Angkatan / Tim)
        Route::get('/projects', [SentryController::class, 'projectsIndex'])->name('projects.index');
        Route::post('/projects', [SentryController::class, 'storeProject'])->name('projects.store');
        Route::post('/projects/{projectId}/switch', [SentryController::class, 'switchProject'])->name('projects.switch');
        Route::put('/project', [SentryController::class, 'updateProject'])->name('project.update');
        Route::put('/project/dev-roles', [SentryController::class, 'updateProjectDevRoles'])->name('project.dev-roles');

        // Tab 1: Papan Tugas (Kanban Studio + Auto-Guardrail + Verifikasi Divisi -> Lead Mentor)
        Route::get('/', [SentryController::class, 'board'])->name('index');
        Route::post('/tasks', [SentryController::class, 'storeTask'])->name('tasks.store');
        Route::put('/tasks/{taskId}/endpoint', [SentryController::class, 'updateTaskEndpoint'])->name('tasks.endpoint.update');
        Route::post('/tasks/{taskId}/status', [SentryController::class, 'updateTaskStatus'])->name('tasks.status');
        Route::post('/tasks/{taskId}/submit-pr', [SentryController::class, 'submitPr'])->name('tasks.submit-pr');
        Route::post('/tasks/{taskId}/verify-division', [SentryController::class, 'verifyDivisionPr'])->name('tasks.verify-division');
        Route::post('/tasks/{taskId}/blocker', [SentryController::class, 'reportBlocker'])->name('tasks.blocker');
        Route::delete('/tasks/{taskId}', [SentryController::class, 'deleteTask'])->name('tasks.delete');

        // Tab 2: Master Data & API Contract Registry (Per Divisi / Sub-Web)
        Route::get('/use-cases', [SentryController::class, 'useCases'])->name('use-cases');
        Route::post('/use-cases', [SentryController::class, 'storeUseCase'])->name('use-cases.store');
        Route::post('/api-contracts', [SentryController::class, 'storeApiContract'])->name('contracts.store');
        Route::put('/api-contracts/{contractId}', [SentryController::class, 'updateApiContract'])->name('contracts.update');
        Route::post('/api-contracts/{contractId}/status', [SentryController::class, 'updateApiContractStatus'])->name('contracts.status');

        // Tab 3: Obsidian Vault Reader (GitHub Public)
        Route::get('/obsidian', [SentryController::class, 'obsidianReader'])->name('obsidian');
        Route::put('/obsidian/config', [SentryController::class, 'updateObsidianConfig'])->name('obsidian.config');

        // Pengaturan Guardrail Sekunder (.internal)
        Route::get('/guardrail', [SentryController::class, 'guardrail'])->name('guardrail');
        Route::post('/guardrail/test-connection', [SentryController::class, 'testGithubConnection'])->name('guardrail.test-connection');
        Route::post('/guardrail/check', [SentryController::class, 'runGuardrailCheck'])->name('guardrail.check');
        Route::post('/guardrail/files', [SentryController::class, 'addProtectedFile'])->name('guardrail.files.add');
        Route::delete('/guardrail/files', [SentryController::class, 'removeProtectedFile'])->name('guardrail.files.remove');
        Route::post('/guardrail/groups/{divisionId}/rules', [SentryController::class, 'updateGroupGuardrailRule'])->name('guardrail.group.rules');
        Route::delete('/guardrail/groups/{divisionId}/rules', [SentryController::class, 'removeGroupGuardrailRule'])->name('guardrail.group.rules.remove');

        // Tab 5: Sprint Mingguan & Evaluasi Bulanan
        Route::get('/sprint', [SentryController::class, 'sprintAndEvaluation'])->name('sprint');
        Route::post('/sprint/{sprintId}/mark', [SentryController::class, 'markSprint'])->name('sprint.mark');

        // Tab 6: Tim, Divisi & Rekrutmen Projek
        Route::get('/kelompok', [SentryController::class, 'groupsAndAccounts'])->name('kelompok');
        Route::post('/groups', [SentryController::class, 'storeGroup'])->name('groups.store');
        Route::post('/accounts', [SentryController::class, 'storeAccount'])->name('accounts.store');
        Route::post('/accounts/{userId}/assign', [SentryController::class, 'assignAccountGroup'])->name('accounts.assign');
        Route::post('/accounts/{userId}/reset-password', [SentryController::class, 'resetAccountPassword'])->name('accounts.reset-password');

        // Tab 7 (.internal Only): Tarik ke Obsidian (.md Export)
        Route::get('/export-obsidian', [SentryController::class, 'exportObsidian'])->name('export-obsidian');
        Route::get('/export-obsidian/download', [SentryController::class, 'downloadObsidianMarkdown'])->name('export-obsidian.download');
    });
});
