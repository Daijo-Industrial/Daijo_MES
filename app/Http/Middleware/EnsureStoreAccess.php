<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStoreAccess
{
    /**
     * Handle an incoming request.
     *
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isSuperuser()) {
            return $next($request);
        }

        if ($request->routeIs('store-moulding.*')
            && in_array('store-moulding.index', $user->extra_sidebar_routes ?? [], true)) {
            abort_if($user->blocksSidebarRoute('store-moulding.index'), 403);
            $mode = $user->sidebar_feature_modes['store-moulding.index']
                ?? ($user->store_moulding_full_access ? 'full' : 'view');
            abort_unless($mode === 'full' || $request->routeIs(
                'store-moulding.index',
                'store-moulding.receipt'
            ), 403, 'Akses Store Moulding hanya untuk melihat data.');

            return $next($request);
        }

        $userRole = $user->role ? strtoupper(trim($user->role->name)) : '';

        // Allowed roles: STORE, WAREHOUSE
        $allowedRoles = ['STORE', 'WAREHOUSE'];

        // Allow PRODUCTION and PPIC for crosscheck and store handover features
        $isCrosscheckOrHandover = $request->routeIs('wms.production-scan-crosscheck*')
            || $request->routeIs('wms.store-handover*')
            || $request->is('wms/production-scan-crosscheck*')
            || $request->is('wms/store-handover*');

        if ($isCrosscheckOrHandover) {
            $allowedRoles[] = 'PRODUCTION';
            $allowedRoles[] = 'PPIC';
        }

        $routeName = $request->route()?->getName();
        $hasDirectGrant = $request->isMethodSafe()
            && $routeName
            && in_array($routeName, $user->extra_sidebar_routes ?? [], true)
            && ! $user->blocksSidebarRoute($routeName);
        $hasAccess = $hasDirectGrant
            || in_array($userRole, $allowedRoles)
            || $user->hasRoleAccess('STORE')
            || $user->can('view-store-links')
            || ($isCrosscheckOrHandover && (
                $user->hasRoleAccess('PRODUCTION')
                || $user->hasRoleAccess('PPIC')
                || $user->can('view-production-links')
                || $user->can('view-ppic-links')
            ));

        if (! $hasAccess) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Unauthorized. Fitur ini hanya dapat diakses oleh role Admin atau Store.',
                ], 403);
            }

            abort(403, 'Akses Ditolak. Halaman ini hanya dapat diakses oleh role Admin atau Store.');
        }

        return $next($request);
    }
}
