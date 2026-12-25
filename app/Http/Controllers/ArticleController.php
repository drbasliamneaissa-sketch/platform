<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $locale = app()->getLocale();
        $selectedCategory = (string) $request->query('category', '');

        if (! in_array($selectedCategory, Post::CATEGORIES, true)) {
            $selectedCategory = '';
        }

        $posts = Post::query()
            ->with('author')
            ->published()
            ->when($selectedCategory !== '', fn ($query) => $query->where('category', $selectedCategory))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        return view('articles.index', [
            'posts' => $posts,
            'categories' => Post::CATEGORIES,
            'selectedCategory' => $selectedCategory,
            'locale' => $locale,
        ]);
    }

    public function show(string $slug): View
    {
        $locale = app()->getLocale();
        $post = Post::resolveByLocaleAndSlug($locale, $slug);

        if (! $post) {
            abort(404);
        }

        $post->load('author');

        $relatedPosts = Post::query()
            ->published()
            ->where('id', '!=', $post->id)
            ->where('category', $post->category)
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('articles.show', [
            'post' => $post,
            'relatedPosts' => $relatedPosts,
            'locale' => $locale,
        ]);
    }
}
