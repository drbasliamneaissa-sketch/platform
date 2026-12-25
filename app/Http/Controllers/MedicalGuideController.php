<?php

namespace App\Http\Controllers;

use App\Models\MedicalGuide;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;

class MedicalGuideController extends Controller
{
    public function index(): View
    {
        $locale = app()->getLocale();

        $allGuides = Schema::hasTable('medical_guides')
            ? MedicalGuide::query()
                ->published()
                ->orderByDesc('last_reviewed_at')
                ->orderBy('id')
                ->get()
            : collect();

        $groupedGuides = [];
        foreach (MedicalGuide::CATEGORIES as $category) {
            $items = $allGuides->where('category', $category)->values();
            if ($items->isNotEmpty()) {
                $groupedGuides[$category] = $items;
            }
        }

        return view('guides.index', [
            'locale' => $locale,
            'groupedGuides' => $groupedGuides,
            'categories' => MedicalGuide::CATEGORIES,
        ]);
    }

    public function show(string $slug): View
    {
        $locale = app()->getLocale();

        if (! Schema::hasTable('medical_guides')) {
            abort(404);
        }

        $guide = MedicalGuide::resolveByLocaleAndSlug($locale, $slug);
        if (! $guide) {
            abort(404);
        }

        $relatedGuides = MedicalGuide::query()
            ->published()
            ->where('id', '!=', $guide->id)
            ->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$guide->category])
            ->limit(3)
            ->get();

        return view('guides.show', [
            'locale' => $locale,
            'guide' => $guide,
            'relatedGuides' => $relatedGuides,
        ]);
    }
}
