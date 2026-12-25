<?php

namespace App\Http\Controllers;

use App\Models\MedicalCase;
use App\Models\Plan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PricingController extends Controller
{
    /**
     * Consultation fees are gated inside the authenticated portal and only presented
     * once a patient's medical dossier has been approved in clinical triage.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $eligibleCase = $user->medicalCases()
            ->where('triage_status', MedicalCase::TRIAGE_APPROVED)
            ->where('payment_status', MedicalCase::PAYMENT_UNPAID)
            ->where('status', MedicalCase::STATUS_ELIGIBLE_FOR_PAYMENT)
            ->latest()
            ->first();

        if (! $eligibleCase && ! $user->hasActiveSubscription()) {
            return redirect()
                ->route('dashboard')
                ->with('status', __('portal_triage_before_payment'));
        }

        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('price_dzd')
            ->get();

        return view('pricing', [
            'plans' => $plans,
            'locale' => app()->getLocale(),
            'activeSubscription' => $user->activeSubscription(),
            'eligibleCase' => $eligibleCase,
        ]);
    }
}
