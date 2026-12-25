<?php

namespace App\Http\Controllers;

use App\Models\ClinicalSnippet;
use App\Models\Doctor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClinicalSnippetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ClinicalSnippet::query()
            ->where('doctor_user_id', $request->user()->id)
            ->orderBy('section')
            ->orderBy('title');

        if ($request->filled('language') && in_array($request->query('language'), ClinicalSnippet::LANGUAGES, true)) {
            $query->where('language', (string) $request->query('language'));
        }

        if ($request->filled('section') && in_array($request->query('section'), ClinicalSnippet::SECTIONS, true)) {
            $query->where(function ($sub) use ($request): void {
                $sub->where('section', (string) $request->query('section'))
                    ->orWhere('section', 'general');
            });
        }

        return response()->json([
            'snippets' => $query->get(['id', 'section', 'language', 'title', 'content']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'section' => ['required', 'string', Rule::in(ClinicalSnippet::SECTIONS)],
            'language' => ['required', 'string', Rule::in(ClinicalSnippet::LANGUAGES)],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:10000'],
        ]);

        $snippet = ClinicalSnippet::create([
            'doctor_id' => $request->user()->doctor_id ?: (currentDoctor()?->id ?? Doctor::where('slug', (string) config('tenancy.default_slug', 'baslimane'))->value('id')),
            'doctor_user_id' => $request->user()->id,
            'section' => $validated['section'],
            'language' => $validated['language'],
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
        ]);

        return response()->json([
            'snippet' => $snippet->only(['id', 'section', 'language', 'title', 'content']),
        ], 201);
    }

    public function destroy(Request $request, ClinicalSnippet $snippet): JsonResponse
    {
        if ($snippet->doctor_user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized snippet access.'], 403);
        }

        $snippet->delete();

        return response()->json(['deleted' => true]);
    }
}
