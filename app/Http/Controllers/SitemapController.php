<?php

namespace App\Http\Controllers;

use App\Models\MedicalGuide;
use App\Models\Post;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class SitemapController extends Controller
{
    /**
     * Generate a multilingual XML sitemap with xhtml:link hreflang alternates
     * for landing pages, published articles, and published medical Q&A guides.
     */
    public function index(): Response
    {
        $baseUrl = rtrim(url('/'), '/');
        $lastMod = now()->toAtomString();

        $homeAlternates = [
            'fr' => $baseUrl.'/',
            'en' => $baseUrl.'/en',
            'ar' => $baseUrl.'/ar',
            'x-default' => $baseUrl.'/',
        ];

        $articlesIndexAlternates = [
            'fr' => $baseUrl.'/fr/articles',
            'en' => $baseUrl.'/en/articles',
            'ar' => $baseUrl.'/ar/articles',
            'x-default' => $baseUrl.'/fr/articles',
        ];

        $guidesIndexAlternates = [
            'fr' => $baseUrl.'/fr/guides',
            'ar' => $baseUrl.'/ar/guides',
            'x-default' => $baseUrl.'/fr/guides',
        ];

        $urls = [
            ['loc' => $baseUrl.'/', 'priority' => '1.0', 'lastmod' => $lastMod, 'alternates' => $homeAlternates],
            ['loc' => $baseUrl.'/en', 'priority' => '0.9', 'lastmod' => $lastMod, 'alternates' => $homeAlternates],
            ['loc' => $baseUrl.'/ar', 'priority' => '0.9', 'lastmod' => $lastMod, 'alternates' => $homeAlternates],
            ['loc' => $baseUrl.'/fr/articles', 'priority' => '0.8', 'lastmod' => $lastMod, 'alternates' => $articlesIndexAlternates],
            ['loc' => $baseUrl.'/en/articles', 'priority' => '0.8', 'lastmod' => $lastMod, 'alternates' => $articlesIndexAlternates],
            ['loc' => $baseUrl.'/ar/articles', 'priority' => '0.8', 'lastmod' => $lastMod, 'alternates' => $articlesIndexAlternates],
            ['loc' => $baseUrl.'/fr/guides', 'priority' => '0.9', 'lastmod' => $lastMod, 'alternates' => $guidesIndexAlternates],
            ['loc' => $baseUrl.'/ar/guides', 'priority' => '0.9', 'lastmod' => $lastMod, 'alternates' => $guidesIndexAlternates],
        ];

        $publishedGuides = Schema::hasTable('medical_guides')
            ? MedicalGuide::query()->published()->orderByDesc('last_reviewed_at')->get()
            : collect();
        foreach ($publishedGuides as $guide) {
            $guideAlternates = [
                'fr' => $baseUrl.'/fr/guides/'.$guide->slug_fr,
                'ar' => $baseUrl.'/ar/guides/'.$guide->slug_ar,
                'x-default' => $baseUrl.'/fr/guides/'.$guide->slug_fr,
            ];
            $guideLastMod = ($guide->last_reviewed_at ?? $guide->updated_at ?? now())->toAtomString();

            foreach (['fr', 'ar'] as $loc) {
                $urls[] = [
                    'loc' => $guideAlternates[$loc],
                    'priority' => '0.8',
                    'lastmod' => $guideLastMod,
                    'alternates' => $guideAlternates,
                ];
            }
        }

        $publishedPosts = Schema::hasTable('posts')
            ? Post::query()->published()->orderByDesc('published_at')->get()
            : collect();
        foreach ($publishedPosts as $post) {
            $postAlternates = [
                'fr' => $baseUrl.'/fr/articles/'.$post->slug_fr,
                'en' => $baseUrl.'/en/articles/'.$post->slug_en,
                'ar' => $baseUrl.'/ar/articles/'.$post->slug_ar,
                'x-default' => $baseUrl.'/fr/articles/'.$post->slug_fr,
            ];
            $postLastMod = ($post->updated_at ?? $post->published_at ?? now())->toAtomString();

            foreach (['fr', 'en', 'ar'] as $loc) {
                $urls[] = [
                    'loc' => $postAlternates[$loc],
                    'priority' => '0.7',
                    'lastmod' => $postLastMod,
                    'alternates' => $postAlternates,
                ];
            }
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';

        foreach ($urls as $entry) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>'.e($entry['loc']).'</loc>';
            $xml[] = '    <lastmod>'.e($entry['lastmod']).'</lastmod>';
            $xml[] = '    <changefreq>weekly</changefreq>';
            $xml[] = '    <priority>'.e($entry['priority']).'</priority>';

            foreach ($entry['alternates'] as $hrefLang => $href) {
                $xml[] = sprintf(
                    '    <xhtml:link rel="alternate" hreflang="%s" href="%s" />',
                    e($hrefLang),
                    e($href)
                );
            }

            $xml[] = '  </url>';
        }

        $xml[] = '</urlset>';

        return response(implode("\n", $xml), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
