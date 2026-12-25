<?php

namespace App\Http\Controllers;

use App\Models\MedicalCase;
use App\Models\Plan;
use App\Models\Post;
use App\Models\SiteContent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;

class PageController extends Controller
{
    /**
     * Display the localized medical second opinion & account-first onboarding homepage.
     */
    public function home(): View
    {
        $locale = app()->getLocale();
        $doctor = currentDoctor();

        $latestPosts = Schema::hasTable('posts')
            ? Post::query()
                ->published()
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(3)
                ->get()
            : collect();

        $consultationPlans = Schema::hasTable('plans')
            ? Plan::query()
                ->where('is_active', true)
                ->orderBy('price_dzd')
                ->get()
            : collect();

        return view('home', [
            'locale' => $locale,
            'doctor' => $doctor,
            'anatomicalRegions' => $doctor ? $doctor->intakeTopics() : MedicalCase::ANATOMICAL_REGIONS,
            'whatsappUrl' => $doctor?->whatsapp_url ?: (($doctor === null || $doctor->isDefaultTenant()) ? config('services.medical_desk.whatsapp_url') : null),
            'heroContent' => SiteContent::getSection('hero', $locale, $doctor),
            'doctorProfile' => SiteContent::getSection('doctor_profile', $locale, $doctor),
            'specialtiesContent' => SiteContent::getSection('specialties', $locale, $doctor),
            'clinicalStepsContent' => SiteContent::getSection('clinical_steps', $locale, $doctor),
            'faqsContent' => SiteContent::getSection('faqs', $locale, $doctor),
            'emergencyContent' => SiteContent::getSection('emergency_notice', $locale, $doctor),
            'latestPosts' => $latestPosts,
            'consultationPlans' => $consultationPlans,
        ]);
    }
}
