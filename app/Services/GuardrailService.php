<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GuardrailService
{
    /**
     * Normalisasi input repo GitHub (mendukung "owner/repo" maupun URL penuh ".git").
     */
    public static function normalizeGithubRepo(?string $input): ?string
    {
        $raw = trim((string) $input);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/github\.com[:\/]+([^\/\s]+\/[^\/\s#?]+)/i', $raw, $m)) {
            $raw = $m[1];
        }

        $raw = trim($raw, '/');
        $raw = preg_replace('/\.git$/i', '', $raw) ?? $raw;

        if (! preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $raw)) {
            return null;
        }

        return $raw;
    }

    /**
     * Menguji konektivitas repositori GitHub & izin GITHUB_PAT (selaras dengan /api/github/test-connection).
     */
    public function testRepositoryConnection(string $repo): array
    {
        $cleanRepo = self::normalizeGithubRepo($repo) ?? trim($repo);

        if (str_starts_with($cleanRepo, 'TefaMajastic/')) {
            return [
                'success' => false,
                'is_simulated' => true,
                'repo' => $cleanRepo,
                'message' => "Mode Simulasi Aktif: Projek masih memakai repositori demo \"{$cleanRepo}\". Ganti ke repositori resmi organisasi GitHub kamu pada Pengaturan Projek.",
            ];
        }

        $token = (string) config('services.github.pat', '');
        if ($token === '') {
            return [
                'success' => false,
                'is_simulated' => true,
                'repo' => $cleanRepo,
                'message' => 'Token GITHUB_PAT belum diatur di .env atau Vercel. Repo private tidak dapat dibaca dan repo public dibatasi rate-limit GitHub.',
            ];
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$token}",
                'Accept' => 'application/vnd.github.v3+json',
                'User-Agent' => 'Majastic-Sentry-Diagnostic',
            ])->timeout(6)->get("https://api.github.com/repos/{$cleanRepo}");

            $remaining = $response->header('x-ratelimit-remaining');
            $limit = $response->header('x-ratelimit-limit');

            if ($response->successful()) {
                $data = $response->json() ?? [];
                $visibility = ! empty($data['private']) ? 'private repository' : 'public repository';
                $fullName = $data['full_name'] ?? $cleanRepo;
                $defaultBranch = $data['default_branch'] ?? 'main';

                return [
                    'success' => true,
                    'is_simulated' => false,
                    'is_private' => (bool) ($data['private'] ?? false),
                    'repo' => $fullName,
                    'default_branch' => $defaultBranch,
                    'rate_limit_remaining' => $remaining,
                    'rate_limit_total' => $limit,
                    'message' => "Terhubung secara live ke {$visibility} \"{$fullName}\" (branch: {$defaultBranch}). Kuota API tersisa: " . ($remaining ?: '5000') . '/' . ($limit ?: '5000') . '.',
                ];
            }

            if ($response->status() === 401) {
                return [
                    'success' => false,
                    'is_simulated' => false,
                    'repo' => $cleanRepo,
                    'error' => 'Token GitHub tidak valid atau kedaluwarsa (HTTP 401 Unauthorized). Harap perbarui GITHUB_PAT.',
                ];
            }

            if ($response->status() === 404) {
                return [
                    'success' => false,
                    'is_simulated' => false,
                    'repo' => $cleanRepo,
                    'error' => "Repositori \"{$cleanRepo}\" tidak ditemukan atau GITHUB_PAT tidak memiliki akses scope 'repo' ke repositori ini (HTTP 404 Not Found).",
                ];
            }

            return [
                'success' => false,
                'is_simulated' => false,
                'repo' => $cleanRepo,
                'error' => "Koneksi GitHub menghasilkan HTTP {$response->status()}.",
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'is_simulated' => false,
                'repo' => $cleanRepo,
                'error' => 'Gagal menghubungi server GitHub: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Memeriksa integritas Pull Request terhadap daftar file arsitektur terproteksi (Lapisan 1 + Lapisan 2).
     * Mendukung pengecualian resmi per kelompok ($allowedFiles), live GitHub API, serta simulasi dummy.
     */
    public function inspectPullRequest(string $repo, int $prNumber, array $protectedFiles, array $allowedFiles = []): array
    {
        $checkedAt = now()->toIso8601String();
        $repo = self::normalizeGithubRepo($repo) ?? trim($repo);

        // Jika menggunakan repo dummy bawaan, langsung jalankan simulasi deterministik yang edukatif
        if (str_starts_with($repo, 'TefaMajastic/')) {
            return $this->simulatePullRequestCheck($repo, $prNumber, $protectedFiles, $allowedFiles, $checkedAt);
        }

        $headers = [
            'Accept' => 'application/vnd.github.v3+json',
            'User-Agent' => 'Majastic-Sentry-Guardrail-Laravel',
        ];
        if ($token = config('services.github.pat')) {
            $headers['Authorization'] = "Bearer {$token}";
        }

        try {
            $response = Http::withHeaders($headers)
                ->timeout(8)
                ->get("https://api.github.com/repos/{$repo}/pulls/{$prNumber}/files");

            if (! $response->successful()) {
                if ($response->status() === 404) {
                    return [
                        'status' => 'FAILED',
                        'violated_files' => [],
                        'exempted_files' => [],
                        'changed_files' => [],
                        'checked_at' => $checkedAt,
                        'message' => "PR #{$prNumber} tidak ditemukan di repositori \"{$repo}\". Jika private, pastikan GITHUB_PAT (scope 'repo') terpasang di .env / Vercel.",
                    ];
                }

                if (in_array($response->status(), [401, 403], true)) {
                    return [
                        'status' => 'FAILED',
                        'violated_files' => [],
                        'exempted_files' => [],
                        'changed_files' => [],
                        'checked_at' => $checkedAt,
                        'message' => 'Akses GitHub ditolak (HTTP 401/403). Pastikan GITHUB_PAT valid dan memiliki izin akses ke repositori organisasi/private ini.',
                    ];
                }

                return [
                    'status' => 'FAILED',
                    'violated_files' => [],
                    'exempted_files' => [],
                    'changed_files' => [],
                    'checked_at' => $checkedAt,
                    'message' => "Gagal memanggil GitHub API (HTTP {$response->status()}).",
                ];
            }

            $files = $response->json() ?? [];
            $changedNames = array_values(array_filter(array_map(fn ($f) => $f['filename'] ?? '', $files)));

            return $this->evaluateFiles($changedNames, $protectedFiles, $allowedFiles, $prNumber, $checkedAt, false);
        } catch (\Throwable $e) {
            return [
                'status' => 'FAILED',
                'violated_files' => [],
                'exempted_files' => [],
                'changed_files' => [],
                'checked_at' => $checkedAt,
                'message' => 'Koneksi ke GitHub API gagal/timeout: ' . $e->getMessage(),
            ];
        }
    }

    protected function simulatePullRequestCheck(string $repo, int $prNumber, array $protectedFiles, array $allowedFiles, string $checkedAt): array
    {
        // Angka PR berakhiran 9 atau 99 mensimulasikan kasus AI-Diff Alert agar siswa & mentor bisa menguji deteksi Guardrail
        if ($prNumber % 10 === 9) {
            $sampleFiles = [
                'resources/views/auth/login.blade.php',
                'bootstrap/app.php',
                'package.json',
            ];

            return $this->evaluateFiles($sampleFiles, $protectedFiles, $allowedFiles, $prNumber, $checkedAt, true);
        }

        if ($prNumber === 404 || $prNumber === 666) {
            $sampleFiles = ['.env', 'resources/views/katalog/index.blade.php'];

            return $this->evaluateFiles($sampleFiles, $protectedFiles, $allowedFiles, $prNumber, $checkedAt, true);
        }

        $sampleFiles = [
            'app/Http/Controllers/KatalogController.php',
            'resources/views/katalog/index.blade.php',
            'routes/web.php',
        ];

        return $this->evaluateFiles($sampleFiles, $protectedFiles, $allowedFiles, $prNumber, $checkedAt, true);
    }

    protected function evaluateFiles(array $changedNames, array $protectedFiles, array $allowedFiles, int $prNumber, string $checkedAt, bool $isSimulated): array
    {
        $prefix = $isSimulated ? '[Simulasi] ' : '';

        $sensitiveFiles = array_values(array_filter($changedNames, function ($name) {
            return $name === '.env'
                || (str_starts_with($name, '.env.') && ! str_ends_with($name, '.example'))
                || str_contains($name, 'node_modules/')
                || str_contains($name, 'vendor/');
        }));

        if (count($sensitiveFiles) > 0) {
            return [
                'status' => 'FAILED',
                'violated_files' => $sensitiveFiles,
                'exempted_files' => [],
                'changed_files' => $changedNames,
                'checked_at' => $checkedAt,
                'message' => $prefix . 'KRITIKAL: PR memuat file sensitif/terlarang (' . implode(', ', $sensitiveFiles) . '). Hapus dari commit & periksa .gitignore!',
            ];
        }

        $matchesList = static function (string $name, array $list): bool {
            foreach ($list as $item) {
                if ($item !== '' && ($name === $item || str_ends_with($name, '/' . $item))) {
                    return true;
                }
            }

            return false;
        };

        $exempted = array_values(array_filter($changedNames, fn ($name) => $matchesList($name, $allowedFiles)));
        $violated = array_values(array_filter(
            $changedNames,
            fn ($name) => $matchesList($name, $protectedFiles) && ! $matchesList($name, $allowedFiles)
        ));

        if (count($violated) > 0) {
            $exemptNote = count($exempted) > 0
                ? ' (Pengecualian kelompok aktif untuk: ' . implode(', ', $exempted) . ')'
                : '';

            return [
                'status' => 'WARNING',
                'violated_files' => $violated,
                'exempted_files' => $exempted,
                'changed_files' => $changedNames,
                'checked_at' => $checkedAt,
                'message' => $prefix . "AI-Diff Alert: File arsitektur terproteksi (" . implode(', ', $violated) . ") ikut dimodifikasi pada PR #{$prNumber}. Pastikan perubahan ini disengaja dan bukan halusinasi AI!{$exemptNote}",
            ];
        }

        $count = count($changedNames);
        $exemptNote = count($exempted) > 0
            ? ' Pengecualian kelompok disetujui untuk: ' . implode(', ', $exempted) . '.'
            : '';

        return [
            'status' => 'PASSED',
            'violated_files' => [],
            'exempted_files' => $exempted,
            'changed_files' => $changedNames,
            'checked_at' => $checkedAt,
            'message' => $prefix . "PR #{$prNumber} lolos verifikasi integritas ({$count} file diubah, tidak ada file terproteksi yang dilanggar).{$exemptNote}",
        ];
    }
}
