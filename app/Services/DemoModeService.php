<?php

namespace App\Services;

use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoModeService
{
    public const SESSION_ROLE_KEY = 'demo_active_role';
    public const SESSION_USER_ID_KEY = 'demo_user_id';

    private static bool $forceWriteGuardInTests = false;

    public static function isEnabled(): bool
    {
        return (bool) config('demo.enabled', false);
    }

    public static function isAutoLoginEnabled(): bool
    {
        return self::isEnabled() && (bool) config('demo.auto_login', true);
    }

    public static function isWriteBlocked(): bool
    {
        if (! self::isEnabled()) {
            return false;
        }

        if (app()->runningInConsole()) {
            return self::$forceWriteGuardInTests;
        }

        return true;
    }

    public static function setForceWriteGuardInTests(bool $force): void
    {
        self::$forceWriteGuardInTests = $force;
    }

    /**
     * @return array<int, string>
     */
    public static function availableRoles(): array
    {
        return config('demo.roles', ['Pimpinan', 'Admin', 'Ketua Tim', 'Anggota Tim']);
    }

    public static function normalizeRole(?string $role): string
    {
        $roles = self::availableRoles();
        if ($role && in_array($role, $roles, true)) {
            return $role;
        }

        $default = config('demo.default_role', 'Pimpinan');

        return in_array($default, $roles, true) ? $default : ($roles[0] ?? 'Pimpinan');
    }

    public static function blockMessage(): string
    {
        return 'Mode Demo (Read-Only): Anda hanya dapat melihat data untuk referensi. Aksi tambah, ubah, hapus, dan kirim dinonaktifkan.';
    }

    /**
     * Memilih akun pegawai terbaik untuk merepresentasikan role demo yang diminta
     * agar setiap tampilan role memiliki data yang relevan.
     */
    public static function resolveDemoUser(?string $role = null): ?Pegawai
    {
        $targetRole = self::normalizeRole($role);
        $defaultUsername = config('demo.default_username');

        $baseActive = fn () => Pegawai::query()
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            });

        $candidate = null;

        if ($targetRole === 'Pimpinan' || $targetRole === 'Admin') {
            if ($defaultUsername) {
                $candidate = $baseActive()
                    ->where('username', $defaultUsername)
                    ->whereHas('roles', fn ($q) => $q->where('nama_role', $targetRole))
                    ->first();
            }

            $candidate ??= $baseActive()
                ->whereHas('roles', fn ($q) => $q->where('nama_role', $targetRole))
                ->orderBy('nama_pegawai')
                ->first();
        } elseif ($targetRole === 'Ketua Tim') {
            $candidate = $baseActive()
                ->whereHas('kegiatanYangDipimpin')
                ->orderBy('nama_pegawai')
                ->first();

            $candidate ??= $baseActive()
                ->whereHas('roles', fn ($q) => $q->where('nama_role', 'Ketua Tim'))
                ->orderBy('nama_pegawai')
                ->first();
        } elseif ($targetRole === 'Anggota Tim') {
            $candidate = $baseActive()
                ->whereHas('penugasanSebagaiAnggota')
                ->whereHas('ckps')
                ->orderBy('nama_pegawai')
                ->first();

            $candidate ??= $baseActive()
                ->whereHas('penugasanSebagaiAnggota')
                ->orderBy('nama_pegawai')
                ->first();
        }

        if (! $candidate && $defaultUsername) {
            $candidate = $baseActive()->where('username', $defaultUsername)->first();
        }

        if (! $candidate) {
            $candidate = $baseActive()->orderBy('nama_pegawai')->first();
        }

        if (! $candidate) {
            $candidate = Pegawai::query()->orderBy('nama_pegawai')->first();
        }

        return $candidate;
    }

    /**
     * Terapkan role demo hanya di memori (tanpa menyimpan ke database).
     */
    public static function applySessionRole(Pegawai $user, ?string $role = null): Pegawai
    {
        $resolvedRole = self::normalizeRole($role ?? session(self::SESSION_ROLE_KEY));

        $user->setAttribute('active_role', $resolvedRole);
        $user->syncOriginalAttribute('active_role');

        return $user;
    }

    /**
     * Pindahkan sesi pengunjung ke role demo tertentu tanpa mengubah database.
     */
    public static function switchRole(Request $request, string $role): ?Pegawai
    {
        $normalizedRole = self::normalizeRole($role);
        $demoUser = self::resolveDemoUser($normalizedRole);

        if (! $demoUser) {
            return null;
        }

        $request->session()->put([
            self::SESSION_ROLE_KEY => $normalizedRole,
            self::SESSION_USER_ID_KEY => $demoUser->id_pegawai,
        ]);

        Auth::login($demoUser, false);
        self::applySessionRole($demoUser, $normalizedRole);
        Auth::setUser($demoUser);

        return $demoUser;
    }

    /**
     * Menentukan URL tujuan setelah switch role agar tetap di halaman saat ini jika masih diizinkan.
     */
    public static function resolvePostSwitchUrl(Request $request, Pegawai $user): string
    {
        $previousUrl = url()->previous();
        $refererHost = parse_url($previousUrl, PHP_URL_HOST);
        $currentHost = parse_url(config('app.url'), PHP_URL_HOST) ?? $request->getHost();

        if ($refererHost === $currentHost && $previousUrl !== $request->url()) {
            try {
                $subRequest = Request::create($previousUrl, 'GET');
                $subRequest->setUserResolver(fn () => $user);

                $route = app('router')->getRoutes()->match($subRequest);
                $route->bind($subRequest);
                $subRequest->setRouteResolver(fn () => $route);
                app(\Illuminate\Routing\Middleware\SubstituteBindings::class)->handle($subRequest, fn ($req) => $req);
                $routeParams = $route->parameters();

                $middlewares = app('router')->gatherRouteMiddleware($route);
                $isAuthorized = true;

                foreach ($middlewares as $mw) {
                    if (str_starts_with($mw, 'can:')) {
                        $ability = substr($mw, 4);
                        $parts = explode(',', $ability);
                        $abilityName = $parts[0];
                        $parameters = array_slice($parts, 1);

                        $resolvedParams = [];
                        foreach ($parameters as $param) {
                            $resolvedParams[] = $routeParams[$param] ?? $param;
                        }

                        if (\Illuminate\Support\Facades\Gate::forUser($user)->denies($abilityName, $resolvedParams)) {
                            $isAuthorized = false;
                            break;
                        }
                    }
                }

                if ($isAuthorized) {
                    $actionName = $route->getActionName();
                    if ($actionName && str_contains($actionName, '@')) {
                        [$controllerClass, $method] = explode('@', $actionName);
                        $abilityMap = [
                            'index' => 'viewAny',
                            'show' => 'view',
                            'create' => 'create',
                            'store' => 'create',
                            'edit' => 'update',
                            'update' => 'update',
                            'destroy' => 'delete',
                            'delete' => 'delete',
                        ];

                        if (isset($abilityMap[$method])) {
                            $abilityName = $abilityMap[$method];
                            $modelInstance = null;
                            foreach ($routeParams as $param) {
                                if (is_object($param)) {
                                    $modelInstance = $param;
                                    break;
                                }
                            }

                            $modelClass = null;
                            if (! $modelInstance) {
                                $modelName = str_replace('Controller', '', class_basename($controllerClass));
                                $guessedClass = 'App\\Models\\' . $modelName;
                                if (class_exists($guessedClass)) {
                                    $modelClass = $guessedClass;
                                }
                            }

                            if ($modelInstance && ! is_null(\Illuminate\Support\Facades\Gate::getPolicyFor(get_class($modelInstance)))) {
                                if (\Illuminate\Support\Facades\Gate::forUser($user)->denies($abilityName, $modelInstance)) {
                                    $isAuthorized = false;
                                }
                            } elseif ($modelClass && ! is_null(\Illuminate\Support\Facades\Gate::getPolicyFor($modelClass))) {
                                if (\Illuminate\Support\Facades\Gate::forUser($user)->denies($abilityName, $modelClass)) {
                                    $isAuthorized = false;
                                }
                            }
                        }
                    }
                }

                if ($isAuthorized) {
                    return $previousUrl;
                }
            } catch (\Exception $e) {
                // Fallback ke dashboard
            }
        }

        return route('dashboard');
    }
}
