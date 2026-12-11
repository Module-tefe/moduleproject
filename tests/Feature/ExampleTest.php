<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use Database\Seeders\SentrySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    private function loginToPortalBelajar(): void
    {
        $this->seed(SentrySeeder::class);

        $this->post('/belajar/login', [
            'email' => 'damos@majastic.internal',
            'password' => 'Adrigodri123',
        ])->assertRedirect(route('belajar.index'));
    }

    public function test_unauthenticated_visitors_cannot_access_portal_belajar_modules_or_explorer(): void
    {
        $guardedRoutes = [
            '/',
            '/belajar',
            '/belajar/modul-1',
            '/belajar/kurikulum/algoritma',
            '/belajar/kurikulum/algoritma/dekomposisi',
            '/belajar/keamanan',
            '/belajar/materi-lanjutan',
            '/belajar/ukk',
            '/template-statis',
        ];

        foreach ($guardedRoutes as $route) {
            $this->get($route)->assertRedirect(route('belajar.login'));
        }

        $this->getJson('/api/check-slug?slug=test')->assertStatus(401);
        $this->postJson('/belajar/keamanan/role-check', ['role' => 'siswa', 'action' => 'delete_all'])
            ->assertStatus(401);

        $loginPage = $this->get('/belajar/login');
        $loginPage->assertStatus(200);
        $loginPage->assertSee('Masuk ke Portal Belajar RPL');
        $loginPage->assertDontSee('EXPLORER : KURIKULUM-RPL');
        $loginPage->assertDontSee('vscMobileDrawer');
        $loginPage->assertDontSee('Adrigodri123');
    }

    public function test_all_portal_belajar_curriculum_routes_are_accessible_and_clean_of_student_account_ui(): void
    {
        $this->loginToPortalBelajar();

        $routes = [
            '/',
            '/belajar',
            '/belajar/kurikulum/algoritma',
            '/belajar/kurikulum/algoritma/dekomposisi',
            '/belajar/kurikulum/algoritma/pengenalan-pola',
            '/belajar/kurikulum/algoritma/abstraksi',
            '/belajar/kurikulum/algoritma/desain-algoritma',
            '/belajar/kurikulum/algoritma/proposisi-boolean',
            '/belajar/kurikulum/algoritma/variabel-tipe-data',
            '/belajar/kurikulum/algoritma/percabangan-bertingkat',
            '/belajar/kurikulum/algoritma/perulangan-dasar',
            '/belajar/kurikulum/algoritma/pseudocode-formal',
            '/belajar/kurikulum/algoritma/pseudocode-kasus',
            '/belajar/kurikulum/algoritma/flowchart-standar',
            '/belajar/kurikulum/algoritma/modularisasi-fungsi',
            '/belajar/kurikulum/open-source',
            '/belajar/kurikulum/html-css-js',
            '/belajar/kurikulum/bootstrap',
            '/belajar/kurikulum/git',
            '/belajar/kurikulum/php-dasar',
            '/belajar/kurikulum/mysql-dasar',
            '/belajar/kurikulum/php-mysql',
            '/belajar/kurikulum/php-oop',
            '/belajar/modul-1',
            '/belajar/modul-2',
            '/belajar/modul-3',
            '/belajar/modul-4',
            '/belajar/modul-5',
            '/belajar/modul-6',
            '/belajar/keamanan',
            '/belajar/kurikulum/role-management',
            '/belajar/materi-lanjutan',
            '/belajar/materi-lanjutan/1-route-model-binding',
            '/belajar/materi-lanjutan/2-relasi-eager-loading',
            '/belajar/materi-lanjutan/3-storage-symlink',
            '/belajar/materi-lanjutan/4-database-transactions',
            '/belajar/materi-lanjutan/5-accessors-mutators',
            '/belajar/materi-lanjutan/6-model-observers',
            '/belajar/materi-lanjutan/7-middleware-pipeline',
            '/belajar/kurikulum/odoo-wordpress',
            '/belajar/kurikulum/flutter',
            '/belajar/kurikulum/pkl',
            '/belajar/ukk',
            '/belajar/ukk/uji-kompetensi',
            '/template-statis',
            '/template-statis/tambah',
            '/template-statis/edit',
        ];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $response->assertStatus(200);
        }

        $home = $this->get('/');
        $home->assertSee('Portal Belajar Pemrograman Web & Mobile RPL');
        $home->assertSee('LEVEL 1');
        $home->assertSee('LEVEL 6');
        $home->assertSee('EXPLORER : KURIKULUM-RPL');
        $home->assertSee('README-peta-kurikulum.md');
        $home->assertSee('vscMobileDrawer');
        $home->assertSee('vsc-sidebar');
        $home->assertSee('01_logika-algoritma');
        $home->assertDontSee('studentIdentityModal');
        $home->assertDontSee('Autochecker Tugas');
        $home->assertDontSee('Sistem Lab Inventaris');

        $this->get('/belajar/kurikulum/algoritma/dekomposisi')
            ->assertStatus(200)
            ->assertSee('LEVEL 0')
            ->assertSee('LEVEL 3')
            ->assertSee('EXPLORER : KURIKULUM-RPL')
            ->assertDontSee('NAVIGASI SUB-BAB');

        $this->get('/belajar/kurikulum/algoritma/pengenalan-pola')
            ->assertStatus(200)
            ->assertSee('Live Code-Driven Animator');

        $this->get('/belajar/kurikulum/algoritma/abstraksi')
            ->assertStatus(200)
            ->assertSee('Black Box X-Ray');

        $this->get('/belajar/kurikulum/algoritma/desain-algoritma')
            ->assertStatus(200)
            ->assertSee('Bubble Sort')
            ->assertSee('Selection Sort')
            ->assertSee('Binary Search');

        $this->get('/belajar/kurikulum/algoritma/pseudocode-formal')
            ->assertStatus(200)
            ->assertSee('DEKLARASI')
            ->assertSee('ALGORITMA')
            ->assertSee('Python 3')
            ->assertSee('\x3C?php', false);

        $this->get('/belajar/kurikulum/algoritma/modularisasi-fungsi')
            ->assertStatus(200)
            ->assertSee('Call Stack')
            ->assertSee('Dry-Run Trace Table');
    }

    public function test_removed_lab_autochecker_and_umkm_portfolio_routes_return_404(): void
    {
        $this->loginToPortalBelajar();

        $removed = [
            '/lab-kasus',
            '/lab-kasus/peminjaman',
            '/tugas-siswa',
            '/api/v1/items',
            '/ukk/admin/login',
            '/umkm/kue-enak-bu-sri',
        ];

        foreach ($removed as $route) {
            $this->get($route)->assertStatus(404);
        }
    }

    public function test_security_simulation_endpoints_remain_operational(): void
    {
        $this->loginToPortalBelajar();

        $this->postJson('/belajar/keamanan/role-check', [
            'role' => 'siswa',
            'action' => 'delete_all',
        ])->assertStatus(403);

        $this->postJson('/belajar/keamanan/role-check', [
            'role' => 'guru',
            'action' => 'delete_all',
        ])->assertStatus(200);

        $this->postJson('/belajar/keamanan/hash', [
            'password' => 'smkhebat123',
        ])->assertStatus(200)
          ->assertJsonStructure(['status', 'password_asli', 'md5', 'bcrypt']);
    }

    public function test_ukk_check_slug_api_works_for_learning_simulator(): void
    {
        $this->loginToPortalBelajar();

        Portfolio::create([
            'nama_usaha' => 'Kue Enak Bu Sri',
            'slug' => 'kue-enak-bu-sri',
            'bio' => 'Aneka kue basah dan kering rumahan berkualitas.',
            'whatsapp' => '081234567890',
            'status' => 'published',
        ]);

        $this->getJson('/api/check-slug?slug=kue-enak-bu-sri')
            ->assertStatus(200)
            ->assertJson([
                'available' => false,
                'status' => 'duplicate',
                'existing_owner' => 'Kue Enak Bu Sri',
            ])
            ->assertJsonStructure(['suggestions']);

        $this->getJson('/api/check-slug?slug=bengkel-jaya-motor')
            ->assertStatus(200)
            ->assertJson(['available' => true]);
    }

    public function test_materi_lanjutan_page_loads_with_all_simulators(): void
    {
        $this->loginToPortalBelajar();

        $this->get('/belajar/materi-lanjutan')
            ->assertStatus(200)
            ->assertSee('7 Konsep Inti Arsitektur Laravel Modern')
            ->assertSee('Route Model Binding')
            ->assertSee('N+1 Query')
            ->assertSee('Storage Symlink')
            ->assertSee('Database Transactions')
            ->assertSee('Accessors, Mutators')
            ->assertSee('Model Observers')
            ->assertSee('Pipeline Middleware');
    }
}
