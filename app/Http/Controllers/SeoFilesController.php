<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class SeoFilesController extends Controller
{
    public function robots(): Response
    {
        $baseUrl = rtrim(url('/'), '/');

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Allow: /ar/guides',
            'Allow: /fr/guides',
            'Disallow: /dashboard',
            'Disallow: /dossiers',
            'Disallow: /reports',
            'Disallow: /doctor',
            'Disallow: /admin',
            'Disallow: /admin-platform',
            'Disallow: /verify/',
            'Disallow: /assistant',
            'Disallow: /staff/',
            'Disallow: /open-file',
            'Disallow: /en/open-file',
            'Disallow: /ar/open-file',
            'Disallow: /webhooks/',
            '',
            'User-agent: OAI-SearchBot',
            'Allow: /',
            'Disallow: /dashboard',
            'Disallow: /dossiers',
            'Disallow: /reports',
            'Disallow: /doctor',
            'Disallow: /admin',
            'Disallow: /admin-platform',
            'Disallow: /verify/',
            '',
            'User-agent: PerplexityBot',
            'Allow: /',
            'Disallow: /dashboard',
            'Disallow: /dossiers',
            'Disallow: /reports',
            'Disallow: /doctor',
            'Disallow: /admin',
            'Disallow: /admin-platform',
            'Disallow: /verify/',
            '',
            'User-agent: Google-Extended',
            'Allow: /',
            'Disallow: /dashboard',
            'Disallow: /dossiers',
            'Disallow: /reports',
            'Disallow: /doctor',
            'Disallow: /admin',
            'Disallow: /admin-platform',
            'Disallow: /verify/',
            '',
            "Sitemap: {$baseUrl}/sitemap.xml",
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function llms(): Response
    {
        $doctor = currentDoctor();
        $baseUrl = rtrim(url('/'), '/');

        if (! $doctor) {
            return response("# Medical Second-Opinion Platform\n\nSitemap: {$baseUrl}/sitemap.xml\n", 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
            ]);
        }

        $name = $doctor->full_name;
        $nameAr = $doctor->full_name_ar;
        $displayTitle = $nameAr ? "{$name} ({$nameAr})" : $name;
        $specialties = implode(', ', $doctor->specialtiesList());
        $languages = implode(', ', $doctor->availableLanguageNames());
        $location = $doctor->clinicLocation();
        $sla = (int) ($doctor->default_sla_hours ?? 72);

        $lines = [
            "# {$name} — Remote Specialist Second Opinions",
            '',
            "> Official medical second-opinion portal of {$displayTitle}, specializing in {$specialties}, based in {$location}.",
            '',
            '## Physician Credentials & Clinic',
            "- **Name:** {$displayTitle}",
            "- **Specialty:** {$doctor->specialty}",
            "- **Specialties:** {$specialties}",
            "- **Order Number:** {$doctor->order_number}",
            "- **Clinic:** {$doctor->clinic_name}",
            "- **Location:** {$location}",
            "- **Languages:** {$languages}",
            "- **Typical Turnaround:** {$sla}h",
            '',
            '## Account-First Triage & Consultation Fees',
            '- **No upfront payment required.** Payment unlocks inside the private portal only after clinical triage approves the dossier (`triage_approved`).',
        ];

        if (Schema::hasTable('plans')) {
            $plans = Plan::forDoctor($doctor)->where('is_active', true)->orderBy('price_dzd')->get();
            foreach ($plans as $plan) {
                $planSla = $plan->sla_hours ? " ({$plan->sla_hours}h)" : '';
                $lines[] = sprintf(
                    '- **%s%s:** %s DZD / %s / %s USD',
                    $plan->localizedName('en'),
                    $planSla,
                    number_format($plan->price_dzd),
                    $plan->formattedEur(),
                    $plan->formattedUsd()
                );
            }
        }

        $lines[] = '';
        $lines[] = '## Canonical URLs';
        foreach (['fr' => 'French Homepage', 'ar' => 'Arabic Homepage (RTL)', 'en' => 'English Homepage'] as $code => $label) {
            if ($doctor->allowsLocale($code)) {
                $path = $code === 'fr' ? '/' : "/{$code}";
                $lines[] = "- **{$label}:** {$baseUrl}{$path}";
            }
        }
        $lines[] = "- **XML Sitemap:** {$baseUrl}/sitemap.xml";

        if ($doctor->email || $doctor->whatsapp_url) {
            $lines[] = '';
            $lines[] = '## Medical Contact';
            if ($doctor->email) {
                $lines[] = "- **Email:** {$doctor->email}";
            }
            if ($doctor->whatsapp_url) {
                $lines[] = "- **WhatsApp:** {$doctor->whatsapp_url}";
            }
        }

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
