<?php

namespace App\Http\Middleware;

use App\Services\SentryWorkspaceService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class BelajarAuthenticate
{
    public function __construct(
        protected SentryWorkspaceService $workspace,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->workspace->currentUser();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Autentikasi diperlukan untuk mengakses modul pembelajaran.',
                    'login_url' => route('belajar.login'),
                ], 401);
            }

            return redirect()->guest(route('belajar.login'))
                ->with('belajar_sso_error', 'Silakan masuk terlebih dahulu untuk mengakses modul & materi Portal Belajar.');
        }

        $snapshot = $this->workspace->currentSessionSnapshot();
        View::share('ssoUser', $snapshot);

        return $next($request);
    }
}
