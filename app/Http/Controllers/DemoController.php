<?php

namespace App\Http\Controllers;

use App\Services\DemoModeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DemoController extends Controller
{
    /**
     * Masuk ke Mode Demo dari halaman login dengan role pilihan.
     */
    public function enter(Request $request): RedirectResponse
    {
        abort_unless(DemoModeService::isEnabled(), 404);

        $requestedRole = $request->input('role', config('demo.default_role', 'Pimpinan'));
        $resolvedRole = DemoModeService::normalizeRole(is_string($requestedRole) ? $requestedRole : null);
        $demoUser = DemoModeService::switchRole($request, $resolvedRole);

        if (! $demoUser) {
            return redirect()
                ->route('login')
                ->with('error', 'Akun demo belum tersedia di database.');
        }

        return redirect()
            ->route('dashboard')
            ->with('success', "Masuk ke Mode Demo sebagai {$resolvedRole} (Hanya Lihat / Read-Only).");
    }

    /**
     * Mengganti role preview pada session pengunjung di Mode Demo tanpa mengubah database.
     */
    public function switchRole(Request $request, string $role): RedirectResponse
    {
        abort_unless(DemoModeService::isEnabled() && config('demo.allow_role_switch', true), 403);
        abort_unless(in_array($role, DemoModeService::availableRoles(), true), 403);

        $demoUser = DemoModeService::switchRole($request, $role);

        if (! $demoUser) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'Akun demo untuk role tersebut tidak tersedia.');
        }

        $targetUrl = DemoModeService::resolvePostSwitchUrl($request, $demoUser);

        return redirect($targetUrl)
            ->with('success', "Beralih ke tampilan role {$role} (Mode Demo).");
    }
}
