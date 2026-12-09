<?php

namespace App\Http\Middleware;

use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks tenant-data routes when the request has no resolved tenant.
 *
 * - JSON: 400 (no cross-tenant data is ever returned).
 * - HTML: redirect to the authenticated user's subdomain, or 404 when the user
 *   has no tenant.
 */
class EnsureTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app(TenantManager::class)->id() !== null) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(400, 'Tenant context required.');
        }

        $tenant = $request->user()?->tenant;

        if ($tenant) {
            return redirect()->to($tenant->url($request, $request->getRequestUri()));
        }

        abort(404);
    }
}
