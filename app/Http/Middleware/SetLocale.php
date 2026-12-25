<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    private const SUPPORTED = ['fr', 'en', 'ar'];

    /**
     * Resolve and bind the application locale (explicit route locale or session fallback).
     */
    public function handle(Request $request, Closure $next, string $mode = 'session'): Response
    {
        if (in_array($mode, self::SUPPORTED, true)) {
            $resolvedLocale = $mode;
            if ($request->hasSession()) {
                $request->session()->put('locale', $resolvedLocale);
            }
        } else {
            $queryLang = $request->query('lang');
            if (is_string($queryLang) && in_array($queryLang, self::SUPPORTED, true)) {
                $resolvedLocale = $queryLang;
                if ($request->hasSession()) {
                    $request->session()->put('locale', $resolvedLocale);
                }
            } elseif ($request->hasSession() && in_array($request->session()->get('locale'), self::SUPPORTED, true)) {
                $resolvedLocale = (string) $request->session()->get('locale');
            } elseif ($request->user() && in_array($request->user()->locale, self::SUPPORTED, true)) {
                $resolvedLocale = (string) $request->user()->locale;
            } else {
                $resolvedLocale = 'fr';
            }
        }

        $doctor = currentDoctor();
        if ($doctor !== null && ! $doctor->allowsLocale($resolvedLocale)) {
            $resolvedLocale = $doctor->fallbackLocale();
            if ($request->hasSession()) {
                $request->session()->put('locale', $resolvedLocale);
            }
        }

        App::setLocale($resolvedLocale);
        URL::defaults(['locale' => $resolvedLocale]);

        return $next($request);
    }
}
