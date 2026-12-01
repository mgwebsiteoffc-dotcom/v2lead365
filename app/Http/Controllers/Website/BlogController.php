<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    private const REDIRECTS = [
        'whatsapp-automation-for-lead-follow-up-in-india' => 'whatsapp-automation-lead-follow-up-india',
        'how-to-respond-to-leads-in-under-5-minutes' => '5-minute-rule-meta-lead-response-roi',
    ];

    public function index(Request $request): View
    {
        $query = BlogPost::published()
            ->with('category')
            ->latest('published_at');

        if ($request->category) {
            $category = BlogCategory::where('slug', $request->category)->first();
            if ($category) {
                $query->where('blog_category_id', $category->id);
            }
        }

        if ($request->tag) {
            $query->whereJsonContains('tags', $request->tag);
        }

        if ($request->search) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                  ->orWhere('body', 'like', "%{$s}%")
                  ->orWhere('excerpt', 'like', "%{$s}%");
            });
        }

        $categories = BlogCategory::where('is_active', true)->withCount('publishedPosts')->orderBy('sort_order')->get();
        $showFeatured = !$request->category && !$request->tag && !$request->search;
        $featuredPosts = $showFeatured
            ? BlogPost::published()->featured()->latest('published_at')->take(3)->get()
            : collect();

        if ($featuredPosts->isNotEmpty()) {
            $query->whereNotIn('id', $featuredPosts->pluck('id'));
        }

        $posts = $query->paginate(12)->withQueryString();

        return view('website.blog.index', compact('posts', 'categories', 'featuredPosts'));
    }

    public function show(string $slug): View|RedirectResponse
    {
        if (isset(self::REDIRECTS[$slug])) {
            return redirect()->route('blog.show', self::REDIRECTS[$slug], 301);
        }

        $post = BlogPost::where('slug', $slug)
            ->published()
            ->firstOrFail();

        $post->increment('views_count');

        $relatedPosts = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->where(function ($q) use ($post) {
                if ($post->blog_category_id) {
                    $q->where('blog_category_id', $post->blog_category_id);
                }
            })
            ->latest('published_at')
            ->take(3)
            ->get();

        $faqItems = $post->faq_schema ?: SeoService::blogFaqs($post->title, $post->excerpt);

        $schemas = [
            $post->article_schema,
            SeoService::faqSchema($faqItems),
            SeoService::blogHowToSchema($post->title, $post->url),
        ];

        $breadcrumbs = [
            ['name' => 'Home', 'url' => route('website.home')],
            ['name' => 'Blog', 'url' => route('blog.index')],
            ['name' => $post->title],
        ];

        return view('website.blog.show', compact('post', 'relatedPosts', 'schemas', 'breadcrumbs', 'faqItems'));
    }

    public function category(string $slug): View
    {
        $category = BlogCategory::where('slug', $slug)->firstOrFail();

        $posts = BlogPost::published()
            ->where('blog_category_id', $category->id)
            ->latest('published_at')
            ->paginate(12);

        return view('website.blog.category', compact('category', 'posts'));
    }
}
