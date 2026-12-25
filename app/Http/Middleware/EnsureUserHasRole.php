<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Restrict access to authenticated users holding one of the allowed roles.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || (! empty($roles) && ! in_array($user->role, $roles, true))) {
            abort(403, 'Unauthorized clinical access.');
        }

        $tenant = currentDoctor();
        if (
            $user->isClinicalStaff()
            && $user->doctor_id !== null
            && $tenant !== null
            && (int) $user->doctor_id !== (int) $tenant->id
            && ! $user->isPlatformAdmin()
        ) {
            abort(403, 'Unauthorized tenant clinical access.');
        }

        return $next($request);
    }
}
