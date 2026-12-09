<?php

namespace App\Http\Middleware;

use App\Services\SentryWorkspaceService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SentryAuthenticate
{
    public function __construct(
        protected SentryWorkspaceService $workspace,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->workspace->ensureBootstrapped();

        $user = $this->workspace->currentUser();
        if (! $user) {
            return redirect()->guest(route('eskul.login'))
                ->with('sentry_error', 'Silakan masuk terlebih dahulu menggunakan akun yang telah dibuat oleh Mentor.');
        }

        $requestedProjectId = $request->query('project') !== null
            ? (int) $request->query('project')
            : null;

        $context = $this->workspace->resolveContext($user, $requestedProjectId);

        if ($context['unauthorized']) {
            abort(403, 'Akses Ditolak: Akun .tefa terisolasi hanya untuk proyek yang ditugaskan.');
        }

        if ($user->isTefa() && ! $context['project']) {
            $this->workspace->setCurrentUser(null);

            return redirect()->route('eskul.login')
                ->withErrors(['email' => 'Akun .tefa kamu belum ditautkan ke proyek aktif mana pun. Konfirmasi dengan Mentor (.internal).']);
        }

        $membership = $context['membership'];
        if (
            $user->isTefa()
            && $membership
            && $membership->needsOnboarding()
            && ! $request->routeIs('eskul.onboarding*', 'eskul.logout', 'eskul.password.update')
        ) {
            return redirect()->route('eskul.onboarding');
        }

        $request->attributes->set('sentryUser', $user);
        $request->attributes->set('sentryProject', $context['project']);
        $request->attributes->set('sentryMembership', $membership);
        $request->attributes->set('sentryAvailableProjects', $context['availableProjects']);

        View::share('sentryUser', $user);
        View::share('sentryProject', $context['project']);
        View::share('sentryMembership', $membership);
        View::share('sentryAvailableProjects', $context['availableProjects']);

        return $next($request);
    }
}
