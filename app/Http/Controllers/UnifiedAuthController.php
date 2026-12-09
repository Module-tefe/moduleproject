<?php

namespace App\Http\Controllers;

use App\Services\SentryWorkspaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UnifiedAuthController extends Controller
{
    public function __construct(
        protected SentryWorkspaceService $workspace,
    ) {}

    /**
     * Halaman Login khusus desain Portal Belajar (Bootstrap 5 / VS Code Edu),
     * otomatis memeriksa sesi aktif & cache remember cookie dari Majastic Sentry.
     */
    public function belajarLoginPage(Request $request): View|RedirectResponse
    {
        $this->workspace->ensureBootstrapped();

        $redirectTo = $this->workspace->safeRedirectPath($request->query('redirect'));

        if ($user = $this->workspace->currentUser()) {
            return redirect($redirectTo ?? route('belajar.index'))
                ->with('belajar_sso_notice', 'Sesi aktif terdeteksi sebagai ' . $user->displayName() . ' — langsung masuk tanpa login ulang.');
        }

        return view('belajar.login', [
            'redirectTarget' => $redirectTo,
        ]);
    }

    /**
     * Proses Login terpadu dari Portal Belajar menggunakan akun SentryUser yang sama.
     */
    public function belajarLoginProcess(Request $request): RedirectResponse
    {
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
                ->withInput($request->only('email', 'redirect', 'destination'))
                ->withErrors(['email' => $result['error']]);
        }

        $user = $result['user'];
        $destination = $request->input('destination', 'belajar');
        $redirectTo = $this->workspace->safeRedirectPath($request->input('redirect'));

        if ($destination === 'sentry') {
            if ($result['needs_onboarding']) {
                return redirect()->route('eskul.onboarding');
            }

            return redirect()->route('eskul.index')
                ->with('sentry_success', 'Selamat datang via Portal Belajar, ' . $user->displayName() . '.');
        }

        if ($redirectTo && str_starts_with($redirectTo, '/eskul')) {
            if ($result['needs_onboarding']) {
                return redirect()->route('eskul.onboarding');
            }

            return redirect($redirectTo)
                ->with('sentry_success', 'Selamat datang, ' . $user->displayName() . '.');
        }

        if ($redirectTo) {
            return redirect($redirectTo)
                ->with('belajar_sso_notice', 'Selamat datang, ' . $user->displayName() . '! Akun kamu sekarang aktif di Portal Belajar sekaligus Majastic Sentry.');
        }

        return redirect()->intended(route('belajar.index'))
            ->with('belajar_sso_notice', 'Selamat datang, ' . $user->displayName() . '! Akun kamu sekarang aktif di Portal Belajar sekaligus Majastic Sentry.');
    }

    /**
     * Logout terpadu dari sisi Portal Belajar (menghapus sesi & cookie SSO lintas sistem).
     */
    public function belajarLogout(): RedirectResponse
    {
        $this->workspace->setCurrentUser(null);

        return redirect()->route('belajar.login')
            ->with('belajar_sso_notice', 'Kamu telah keluar dari akun terpadu Portal Belajar & Majastic Sentry.')
            ->with('sso_clear_cache', true);
    }

    /**
     * Endpoint ringan untuk sinkronisasi pengecekan cache / sesi antar-tab & antar-tampilan login.
     */
    public function ssoStatus(): JsonResponse
    {
        $user = $this->workspace->currentUser();
        if (! $user) {
            return response()->json([
                'authenticated' => false,
            ]);
        }

        $snapshot = $this->workspace->currentSessionSnapshot();

        return response()->json([
            'authenticated' => true,
            'name' => $snapshot['name'] ?? $user->displayName(),
            'email' => $user->email,
            'tier' => $snapshot['tier_label'] ?? $user->tierLabel(),
            'project_name' => $snapshot['project_name'] ?? null,
            'belajar_url' => route('belajar.index'),
            'sentry_url' => route('eskul.index'),
        ]);
    }
}
