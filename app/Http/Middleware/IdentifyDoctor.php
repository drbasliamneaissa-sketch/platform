<?php

namespace App\Http\Middleware;

use App\Models\Doctor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class IdentifyDoctor
{
    public function handle(Request $request, Closure $next): Response
    {
        $doctor = $this->resolveDoctor($request);

        if ($doctor !== null) {
            app()->instance('currentDoctor', $doctor);

            if (! $doctor->hasActiveSubscription() && ! $this->isSubscriptionExempt($request)) {
                return response()->view('errors.tenant-unavailable', [
                    'doctor' => $doctor,
                    'locale' => app()->getLocale(),
                ], 503);
            }
        }

        return $next($request);
    }

    protected function isSubscriptionExempt(Request $request): bool
    {
        return $request->is(
            'verify/*',
            'robots.txt',
            'llms.txt',
            'admin-platform',
            'admin-platform/*',
            'webhooks/*',
            'staff/login',
            'login',
            'logout',
            'up',
        );
    }

    protected function resolveDoctor(Request $request): ?Doctor
    {
        if (! Schema::hasTable('doctors')) {
            return null;
        }

        $subdomain = $this->extractSubdomain($request->getHost());

        if ($subdomain !== null) {
            $matched = Doctor::query()->where('slug', $subdomain)->first();
            if ($matched !== null) {
                return $matched;
            }
        }

        $defaultSlug = (string) config('tenancy.default_slug', 'baslimane');

        return Doctor::query()->where('slug', $defaultSlug)->first()
            ?? Doctor::query()->orderBy('id')->first();
    }

    protected function extractSubdomain(string $host): ?string
    {
        $normalized = strtolower(trim(explode(':', $host)[0]));

        if ($normalized === '' || $normalized === 'localhost' || filter_var($normalized, FILTER_VALIDATE_IP)) {
            return null;
        }

        $reserved = config('tenancy.reserved_subdomains', ['www', 'app', 'api', 'admin']);
        $baseDomain = strtolower(trim((string) config('tenancy.base_domain', 'draissabaslimane.com')));

        // Exact main domain or www.<base_domain>
        if ($baseDomain !== '' && ($normalized === $baseDomain || $normalized === "www.{$baseDomain}")) {
            return null;
        }

        // Subdomain on configured base domain (e.g. khelifi.draissabaslimane.com)
        if ($baseDomain !== '' && str_ends_with($normalized, ".{$baseDomain}")) {
            $prefix = substr($normalized, 0, -(strlen($baseDomain) + 1));
            $firstLabel = explode('.', $prefix)[0] ?? '';

            return ($firstLabel !== '' && ! in_array($firstLabel, $reserved, true))
                ? $firstLabel
                : null;
        }

        $parts = explode('.', $normalized);

        // Local dev subdomain (e.g. khelifi.localhost)
        if (count($parts) === 2 && $parts[1] === 'localhost') {
            return ($parts[0] !== '' && ! in_array($parts[0], $reserved, true))
                ? $parts[0]
                : null;
        }

        // Generic wildcard host (e.g. khelifi.exemple.com)
        if (count($parts) >= 3) {
            $firstLabel = $parts[0];

            return ($firstLabel !== '' && ! in_array($firstLabel, $reserved, true))
                ? $firstLabel
                : null;
        }

        return null;
    }
}
