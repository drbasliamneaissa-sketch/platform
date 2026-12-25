<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Restrict access to authenticated Doctor/Admin clinical administrators.
     * Patients and assistants are blocked from content and article management.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, ['admin', 'doctor'], true)) {
            abort(403, 'Unauthorized administrative access.');
        }

        $tenant = currentDoctor();
        if ($user->doctor_id !== null && $tenant !== null && (int) $user->doctor_id !== (int) $tenant->id && ! $user->isPlatformAdmin()) {
            abort(403, 'Unauthorized tenant administrative access.');
        }

        return $next($request);
    }
}
