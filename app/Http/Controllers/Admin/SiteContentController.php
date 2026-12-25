<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Plan;
use App\Models\SiteContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SiteContentController extends Controller
{
    public function edit(): View
    {
        $sections = [];

        foreach (SiteContent::SECTION_KEYS as $key) {
            $sections[$key] = [
                'ar' => SiteContent::getSection($key, 'ar'),
                'fr' => SiteContent::getSection($key, 'fr'),
                'en' => SiteContent::getSection($key, 'en'),
            ];
        }

        $plans = Plan::query()->where('is_active', true)->orderBy('price_dzd')->get();

        return view('admin.content.edit', [
            'sections' => $sections,
            'plans' => $plans,
            'locale' => app()->getLocale(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hero' => ['nullable', 'array'],
            'doctor_profile' => ['nullable', 'array'],
            'specialties' => ['nullable', 'array'],
            'clinical_steps' => ['nullable', 'array'],
            'faqs' => ['nullable', 'array'],
            'emergency_notice' => ['nullable', 'array'],
            'consultation_tiers' => ['nullable', 'array'],
            'plans' => ['nullable', 'array'],
            'plans.*.price_dzd' => ['required_with:plans', 'integer', 'min:100'],
            'plans.*.price_eur' => ['required_with:plans', 'integer', 'min:100'],
            'plans.*.price_usd' => ['required_with:plans', 'integer', 'min:100'],
            'plans.*.name_ar' => ['nullable', 'string', 'max:255'],
            'plans.*.name_fr' => ['nullable', 'string', 'max:255'],
            'plans.*.name_en' => ['nullable', 'string', 'max:255'],
            'plans.*.description_ar' => ['nullable', 'string', 'max:1000'],
            'plans.*.description_fr' => ['nullable', 'string', 'max:1000'],
            'plans.*.description_en' => ['nullable', 'string', 'max:1000'],
        ]);

        $userId = $request->user()->id;
        $doctorId = $request->user()->doctor_id ?: (currentDoctor()?->id ?? Doctor::where('slug', (string) config('tenancy.default_slug', 'baslimane'))->value('id'));

        foreach (SiteContent::SECTION_KEYS as $key) {
            $payload = $validated[$key] ?? null;
            if (! is_array($payload)) {
                continue;
            }

            $ar = $this->sanitizeLocalePayload($key, $payload['ar'] ?? []);
            $fr = $this->sanitizeLocalePayload($key, $payload['fr'] ?? []);
            $en = $this->sanitizeLocalePayload($key, $payload['en'] ?? []);

            SiteContent::updateOrCreate(
                ['doctor_id' => $doctorId, 'section_key' => $key],
                [
                    'doctor_id' => $doctorId,
                    'content_ar' => $ar,
                    'content_fr' => $fr,
                    'content_en' => $en,
                    'updated_by' => $userId,
                ]
            );
        }

        if (! empty($validated['plans']) && is_array($validated['plans'])) {
            foreach ($validated['plans'] as $slug => $planInput) {
                $plan = Plan::where('slug', (string) $slug)->first();
                if (! $plan) {
                    continue;
                }

                $name = $plan->name;
                $description = $plan->description;

                foreach (['ar', 'fr', 'en'] as $loc) {
                    if (! empty($planInput["name_{$loc}"])) {
                        $name[$loc] = trim((string) $planInput["name_{$loc}"]);
                    }
                    if (! empty($planInput["description_{$loc}"])) {
                        $description[$loc] = trim((string) $planInput["description_{$loc}"]);
                    }
                }

                $plan->update([
                    'name' => $name,
                    'description' => $description,
                    'price_dzd' => (int) $planInput['price_dzd'],
                    'price_eur' => (int) $planInput['price_eur'],
                    'price_usd' => (int) $planInput['price_usd'],
                ]);
            }
        }

        SiteContent::clearAllCache($doctorId);

        return redirect()
            ->route('admin.content.edit')
            ->with('status', __('admin_content_saved_notice'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function sanitizeLocalePayload(string $key, array $data): array
    {
        if ($key === 'faqs') {
            $items = collect($data['items'] ?? [])
                ->filter(fn ($item): bool => is_array($item) && filled(trim((string) ($item['question'] ?? ''))) && filled(trim((string) ($item['answer'] ?? ''))))
                ->map(fn (array $item): array => [
                    'question' => trim((string) $item['question']),
                    'answer' => trim((string) $item['answer']),
                ])
                ->values()
                ->all();

            return [
                'eyebrow' => trim((string) ($data['eyebrow'] ?? '')),
                'heading' => trim((string) ($data['heading'] ?? '')),
                'items' => $items,
            ];
        }

        if ($key === 'specialties' || $key === 'clinical_steps') {
            $items = collect($data['items'] ?? [])
                ->filter(fn ($item): bool => is_array($item) && filled(trim((string) ($item['title'] ?? ''))))
                ->map(fn (array $item): array => array_filter([
                    'badge' => isset($item['badge']) ? trim((string) $item['badge']) : null,
                    'title' => trim((string) ($item['title'] ?? '')),
                    'description' => trim((string) ($item['description'] ?? '')),
                ], fn ($val): bool => $val !== null))
                ->values()
                ->all();

            return [
                'eyebrow' => trim((string) ($data['eyebrow'] ?? '')),
                'heading' => trim((string) ($data['heading'] ?? '')),
                'subheading' => trim((string) ($data['subheading'] ?? '')),
                'items' => $items,
            ];
        }

        if ($key === 'hero') {
            $pillars = collect($data['pillars'] ?? [])
                ->map(fn ($p): string => trim((string) $p))
                ->filter(fn (string $p): bool => $p !== '')
                ->values()
                ->all();

            return [
                'badge' => trim((string) ($data['badge'] ?? '')),
                'title' => trim((string) ($data['title'] ?? '')),
                'subtitle' => trim((string) ($data['subtitle'] ?? '')),
                'cta_primary' => trim((string) ($data['cta_primary'] ?? '')),
                'cta_secondary' => trim((string) ($data['cta_secondary'] ?? '')),
                'pillars' => $pillars,
            ];
        }

        return collect($data)
            ->map(fn ($value): string => trim((string) $value))
            ->all();
    }
}
