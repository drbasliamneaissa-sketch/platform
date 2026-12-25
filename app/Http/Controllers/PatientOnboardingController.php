<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\MedicalCase;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PatientOnboardingController extends Controller
{
    /**
     * Register a new patient account and open their initial draft medical dossier from the landing page.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email:rfc', 'max:160', 'unique:'.User::class],
            'password' => ['required', 'string', Password::defaults()],
            'anatomical_region' => ['required', 'string', 'max:120'],
            'clinical_summary' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $locale = in_array(app()->getLocale(), ['fr', 'en', 'ar'], true)
            ? app()->getLocale()
            : 'fr';

        $user = DB::transaction(function () use ($validated, $locale): User {
            $patient = User::create([
                'name' => trim($validated['name']),
                'email' => trim($validated['email']),
                'role' => 'patient',
                'locale' => $locale,
                'password' => Hash::make($validated['password']),
            ]);

            $doctorId = currentDoctor()?->id ?? Doctor::where('slug', (string) config('tenancy.default_slug', 'baslimane'))->value('id');

            MedicalCase::create([
                'doctor_id' => $doctorId,
                'user_id' => $patient->id,
                'anatomical_region' => trim($validated['anatomical_region']),
                'clinical_summary' => trim($validated['clinical_summary']),
                'status' => MedicalCase::STATUS_DRAFT,
            ]);

            return $patient;
        });

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('status', __('onboarding_file_opened_notice'));
    }
}
