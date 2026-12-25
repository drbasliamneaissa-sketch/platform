<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request and redirect based on clinical role.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended($request->user()->portalRoute());
    }

    /**
     * Display the dedicated clinical staff login view (Doctor, Admin, Assistant).
     */
    public function createStaff(): View
    {
        return view('auth.staff-login');
    }

    /**
     * Authenticate strictly medical & clinical staff accounts on the dedicated staff portal.
     */
    public function storeStaff(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        if (! $request->user()->isClinicalStaff()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => [__('staff_login_only_error')],
            ]);
        }

        $tenant = currentDoctor();
        if (
            $tenant !== null
            && $request->user()->doctor_id !== null
            && (int) $request->user()->doctor_id !== (int) $tenant->id
            && ! $request->user()->isPlatformAdmin()
        ) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => [__('staff_login_only_error')],
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended($request->user()->portalRoute());
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
