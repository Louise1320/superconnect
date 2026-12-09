<?php

namespace App\Http\Middleware;

use App\Services\AbacService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceAbacAccess
{
    public function __construct(
        private readonly AbacService $abac,
    ) {}

    /**
     * Enforce ABAC rules on a route and automatically log denials to audit_logs.
     *
     * Usage: middleware('abac:role:doctor'), middleware('abac:admin'), middleware('abac:station_queue')
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $rule = 'station_queue'): Response
    {
        $user = $request->user();
        if ($user === null) {
            return redirect()->route('login');
        }

        if (str_starts_with($rule, 'role:')) {
            $targetRole = substr($rule, 5);
            $decision = $this->abac->evaluate($user, 'access_role_dashboard', null, [
                'target_role' => $targetRole,
                'request' => $request,
                'log' => false,
            ]);

            if (! $decision->allowed) {
                $this->abac->evaluate($user, 'access_role_dashboard', null, [
                    'target_role' => $targetRole,
                    'request' => $request,
                    'log' => true,
                ]);
                abort(403, $decision->reason);
            }

            return $next($request);
        }

        $action = match ($rule) {
            'admin' => 'view_admin_analytics',
            'abac_settings' => 'manage_abac_settings',
            'analytics' => 'view_descriptive_analytics',
            default => 'view_station_queue',
        };

        $decision = $this->abac->evaluate($user, $action, null, [
            'request' => $request,
            'log' => $action !== 'view_admin_analytics',
        ]);

        if (! $decision->allowed) {
            if ($action === 'view_admin_analytics') {
                $this->abac->evaluate($user, $action, null, [
                    'request' => $request,
                    'log' => true,
                ]);
            }

            abort(403, $decision->reason);
        }

        return $next($request);
    }
}
