<?php

namespace App\Http\Controllers;

use App\Models\MedicalCase;
use App\Models\Plan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activeSubscription = $user->activeSubscription();
        $cases = $user->medicalCases()->with('plan')->latest()->get();
        $eligibleCase = $cases->first(fn (MedicalCase $case): bool => $case->isEligibleForPayment());
        $primaryCase = $eligibleCase ?? $cases->first();

        $plans = $eligibleCase
            ? Plan::query()->where('is_active', true)->orderBy('price_dzd')->get()
            : collect();

        $notifications = $user->unreadNotifications()->latest()->limit(5)->get();

        return view('dashboard', [
            'user' => $user,
            'activeSubscription' => $activeSubscription,
            'cases' => $cases,
            'primaryCase' => $primaryCase,
            'eligibleCase' => $eligibleCase,
            'plans' => $plans,
            'notifications' => $notifications,
            'locale' => app()->getLocale(),
        ]);
    }
}
