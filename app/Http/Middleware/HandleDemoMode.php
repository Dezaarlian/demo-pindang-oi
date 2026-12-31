<?php

namespace App\Http\Middleware;

use App\Models\Pegawai;
use App\Services\DemoModeService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class HandleDemoMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! DemoModeService::isEnabled()) {
            return $next($request);
        }

        if (config('demo.block_developer_guide', true) && $request->routeIs('panduan-developer.index')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Halaman ini tidak tersedia dalam mode demo.'], 403);
            }

            abort(403, 'Halaman Panduan Developer tidak tersedia dalam mode demo.');
        }

        if (! config('demo.allow_exports', true) && $request->routeIs([
            'kegiatan.export-mph',
            'kegiatan.export-mph-all',
            'ckp.pegawai.export',
            'panduan.ranking-anggota.pdf',
            'panduan.ranking-katim.pdf',
        ])) {
            $message = 'Mode Demo: Unduh/export dinonaktifkan.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'demo_blocked' => true, 'message' => $message], 403);
            }

            return redirect()->back(fallback: route('dashboard'))->with('error', $message);
        }

        if (! $request->isMethodSafe()) {
            $allowedMutationRoutes = ['demo.enter', 'logout'];

            if (config('demo.allow_role_switch', true)) {
                $allowedMutationRoutes[] = 'demo.switch-role';
                $allowedMutationRoutes[] = 'pegawai-role.switchRolePegawai';
            }

            if (! $request->routeIs($allowedMutationRoutes)) {
                $message = DemoModeService::blockMessage();

                if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'demo_blocked' => true,
                        'message' => $message,
                    ], 403);
                }

                $fallbackUrl = Auth::check() ? route('dashboard') : route('login');

                return redirect()
                    ->back(fallback: $fallbackUrl)
                    ->with('error', $message);
            }
        }

        $isGuestAuthRoute = $request->routeIs([
            'login',
            'register',
            'password.request',
            'password.email',
            'password.reset',
            'password.store',
            'demo.enter',
        ]);

        if (! $isGuestAuthRoute && DemoModeService::isAutoLoginEnabled() && ! Auth::check()) {
            $sessionRole = $request->session()->get(DemoModeService::SESSION_ROLE_KEY);
            $sessionUserId = $request->session()->get(DemoModeService::SESSION_USER_ID_KEY);

            $demoUser = $sessionUserId ? Pegawai::find($sessionUserId) : null;
            if (! $demoUser || $demoUser->is_active === false) {
                $demoUser = DemoModeService::resolveDemoUser($sessionRole);
            }

            if ($demoUser) {
                $resolvedRole = DemoModeService::normalizeRole($sessionRole);
                $request->session()->put([
                    DemoModeService::SESSION_ROLE_KEY => $resolvedRole,
                    DemoModeService::SESSION_USER_ID_KEY => $demoUser->id_pegawai,
                ]);

                Auth::login($demoUser, false);
                DemoModeService::applySessionRole($demoUser, $resolvedRole);
                Auth::setUser($demoUser);
            }
        }

        if (Auth::check()) {
            $currentUser = Auth::user();

            if ($currentUser instanceof Pegawai) {
                $sessionUserId = $request->session()->get(DemoModeService::SESSION_USER_ID_KEY);
                if ($sessionUserId && $currentUser->id_pegawai !== $sessionUserId) {
                    $persona = Pegawai::find($sessionUserId);
                    if ($persona && $persona->is_active !== false) {
                        Auth::setUser($persona);
                        $currentUser = $persona;
                    }
                }

                $sessionRole = $request->session()->get(DemoModeService::SESSION_ROLE_KEY);
                DemoModeService::applySessionRole($currentUser, $sessionRole);
            }
        }

        return $next($request);
    }
}
