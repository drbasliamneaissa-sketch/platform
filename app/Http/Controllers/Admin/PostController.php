<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Post;
use App\Services\DoctorStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PostController extends Controller
{
    public function index(): View
    {
        $posts = Post::query()
            ->with('author')
            ->latest('id')
            ->get();

        return view('admin.posts.index', [
            'posts' => $posts,
            'locale' => app()->getLocale(),
        ]);
    }

    public function create(): View
    {
        return view('admin.posts.form', [
            'post' => new Post(['is_published' => false]),
            'categories' => Post::CATEGORIES,
            'locale' => app()->getLocale(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePost($request);

        $coverPath = null;
        $doctorId = $request->user()->doctor_id ?: (currentDoctor()?->id ?? Doctor::where('slug', (string) config('tenancy.default_slug', 'baslimane'))->value('id'));

        if ($request->hasFile('cover_image')) {
            $file = $request->file('cover_image');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $coverPath = DoctorStorage::putPostCover(
                (int) $doctorId,
                $file,
                'post_'.Str::random(12).'.'.$ext
            );
        }

        $isPublished = (bool) ($validated['is_published'] ?? false);

        Post::create([
            'doctor_id' => $doctorId,
            'author_id' => $request->user()->id,
            'category' => $validated['category'],
            'cover_image' => $coverPath,
            'title_ar' => trim($validated['title_ar']),
            'title_fr' => trim($validated['title_fr']),
            'title_en' => trim($validated['title_en']),
            'slug_ar' => $validated['slug_ar'],
            'slug_fr' => $validated['slug_fr'],
            'slug_en' => $validated['slug_en'],
            'excerpt_ar' => trim((string) ($validated['excerpt_ar'] ?? '')),
            'excerpt_fr' => trim((string) ($validated['excerpt_fr'] ?? '')),
            'excerpt_en' => trim((string) ($validated['excerpt_en'] ?? '')),
            'body_ar' => trim($validated['body_ar']),
            'body_fr' => trim($validated['body_fr']),
            'body_en' => trim($validated['body_en']),
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
        ]);

        return redirect()
            ->route('admin.posts.index')
            ->with('status', __('admin_post_created_notice'));
    }

    public function edit(Post $post): View
    {
        return view('admin.posts.form', [
            'post' => $post,
            'categories' => Post::CATEGORIES,
            'locale' => app()->getLocale(),
        ]);
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $validated = $this->validatePost($request, $post);

        $coverPath = $post->cover_image;
        if ($request->hasFile('cover_image')) {
            $oldPath = $coverPath;
            $file = $request->file('cover_image');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $coverPath = DoctorStorage::putPostCover(
                (int) $post->doctor_id,
                $file,
                'post_'.Str::random(12).'.'.$ext
            );
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        $isPublished = (bool) ($validated['is_published'] ?? false);

        $post->update([
            'category' => $validated['category'],
            'cover_image' => $coverPath,
            'title_ar' => trim($validated['title_ar']),
            'title_fr' => trim($validated['title_fr']),
            'title_en' => trim($validated['title_en']),
            'slug_ar' => $validated['slug_ar'],
            'slug_fr' => $validated['slug_fr'],
            'slug_en' => $validated['slug_en'],
            'excerpt_ar' => trim((string) ($validated['excerpt_ar'] ?? '')),
            'excerpt_fr' => trim((string) ($validated['excerpt_fr'] ?? '')),
            'excerpt_en' => trim((string) ($validated['excerpt_en'] ?? '')),
            'body_ar' => trim($validated['body_ar']),
            'body_fr' => trim($validated['body_fr']),
            'body_en' => trim($validated['body_en']),
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($post->published_at ?? now()) : null,
        ]);

        return redirect()
            ->route('admin.posts.index')
            ->with('status', __('admin_post_updated_notice'));
    }

    public function togglePublish(Post $post): RedirectResponse
    {
        $newState = ! $post->is_published;

        $post->update([
            'is_published' => $newState,
            'published_at' => $newState ? ($post->published_at ?? now()) : $post->published_at,
        ]);

        return redirect()
            ->route('admin.posts.index')
            ->with('status', $newState ? __('admin_post_published_notice') : __('admin_post_unpublished_notice'));
    }

    public function destroy(Post $post): RedirectResponse
    {
        if ($post->cover_image && Storage::disk('public')->exists($post->cover_image)) {
            Storage::disk('public')->delete($post->cover_image);
        }

        $post->delete();

        return redirect()
            ->route('admin.posts.index')
            ->with('status', __('admin_post_deleted_notice'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePost(Request $request, ?Post $post = null): array
    {
        // Populate slugs automatically if left empty in the admin form
        $request->merge([
            'slug_ar' => filled($request->input('slug_ar'))
                ? Post::makeSlug((string) $request->input('slug_ar'), 'ar')
                : Post::makeSlug((string) $request->input('title_ar'), 'ar'),
            'slug_fr' => filled($request->input('slug_fr'))
                ? Post::makeSlug((string) $request->input('slug_fr'), 'fr')
                : Post::makeSlug((string) $request->input('title_fr'), 'fr'),
            'slug_en' => filled($request->input('slug_en'))
                ? Post::makeSlug((string) $request->input('slug_en'), 'en')
                : Post::makeSlug((string) $request->input('title_en'), 'en'),
        ]);

        $doctorId = (int) ($post?->doctor_id ?: ($request->user()?->doctor_id ?: currentDoctor()?->id));

        return $request->validate([
            'category' => ['required', 'string', Rule::in(Post::CATEGORIES)],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'title_ar' => ['required', 'string', 'max:255'],
            'title_fr' => ['required', 'string', 'max:255'],
            'title_en' => ['required', 'string', 'max:255'],
            'slug_ar' => ['required', 'string', 'max:255', Rule::unique('posts', 'slug_ar')->where('doctor_id', $doctorId)->ignore($post?->id)],
            'slug_fr' => ['required', 'string', 'max:255', Rule::unique('posts', 'slug_fr')->where('doctor_id', $doctorId)->ignore($post?->id)],
            'slug_en' => ['required', 'string', 'max:255', Rule::unique('posts', 'slug_en')->where('doctor_id', $doctorId)->ignore($post?->id)],
            'excerpt_ar' => ['nullable', 'string', 'max:600'],
            'excerpt_fr' => ['nullable', 'string', 'max:600'],
            'excerpt_en' => ['nullable', 'string', 'max:600'],
            'body_ar' => ['required', 'string'],
            'body_fr' => ['required', 'string'],
            'body_en' => ['required', 'string'],
            'is_published' => ['nullable', 'boolean'],
        ]);
    }
}
