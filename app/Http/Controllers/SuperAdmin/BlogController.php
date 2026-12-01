<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BlogController extends Controller
{
    /**
     * Blog dashboard
     */
    public function index(Request $request): View
    {
        $query = BlogPost::with('category')
            ->latest();

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->category) {
            $query->where('blog_category_id', $request->category);
        }
        if ($request->search) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        $posts = $query->paginate(20)->withQueryString();
        $categories = BlogCategory::orderBy('sort_order')->get();

        $stats = [
            'total' => BlogPost::count(),
            'published' => BlogPost::where('status', 'published')->count(),
            'draft' => BlogPost::where('status', 'draft')->count(),
            'total_views' => BlogPost::sum('views_count'),
        ];

        return view('super-admin.blog.index', compact('posts', 'categories', 'stats'));
    }

    /**
     * Create post form
     */
    public function create(): View
    {
        $categories = BlogCategory::where('is_active', true)->orderBy('sort_order')->get();
        return view('super-admin.blog.create', compact('categories'));
    }

    /**
     * Store post
     */
   public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:blog_posts,slug',
            'excerpt' => 'nullable|string|max:500',
            'body' => 'required|string|min:10',
            'blog_category_id' => 'nullable|exists:blog_categories,id',
            'featured_image' => 'nullable|image|max:5120',
            'featured_image_alt' => 'nullable|string|max:255',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:300',
            'meta_keywords' => 'nullable|string|max:255',
            'og_title' => 'nullable|string|max:255',
            'og_description' => 'nullable|string|max:300',
            'status' => 'required|in:draft,published,scheduled',
            'published_at' => 'nullable|date',
            'scheduled_at' => 'nullable|date|after:now',
            'is_featured' => 'nullable|boolean',
            'noindex' => 'nullable|boolean',
            'tags' => 'nullable|string',
            'author_name' => 'nullable|string|max:100',
            'faq_json' => 'nullable|json',
        ], [
            'body.required' => 'Blog post body content is required.',
            'body.min' => 'Blog post body must be at least 10 characters.',
        ]);
        $data = $validated;
        $data['super_admin_id'] = Auth::guard('super_admin')->id();
        $data['slug'] = $validated['slug'] ?: Str::slug($validated['title']);

        // Handle image
        if ($request->hasFile('featured_image')) {
            $data['featured_image'] = $request->file('featured_image')->store('blog', 'public');
        }

        // Handle tags
        if (!empty($data['tags'])) {
            $data['tags'] = array_map('trim', explode(',', $data['tags']));
        }

        // Handle FAQ schema
        if (!empty($data['faq_json'])) {
            $data['faq_schema'] = json_decode($data['faq_json'], true);
            unset($data['faq_json']);
        }

        // Auto-publish
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        // Author name default
        if (empty($data['author_name'])) {
            $data['author_name'] = Auth::guard('super_admin')->user()->name;
        }

        BlogPost::create($data);

        return redirect()->route('super.blog.index')
            ->with('success', 'Post created successfully!');
    }

    /**
     * Edit post
     */
    public function edit(BlogPost $post): View
    {
        $categories = BlogCategory::where('is_active', true)->orderBy('sort_order')->get();
        return view('super-admin.blog.edit', compact('post', 'categories'));
    }

/**
     * Update post
     */
    public function update(Request $request, BlogPost $post): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:blog_posts,slug,' . $post->id,
            'excerpt' => 'nullable|string|max:500',
            'body' => 'required|string|min:10',
            'blog_category_id' => 'nullable|exists:blog_categories,id',
            'featured_image' => 'nullable|image|max:5120',
            'featured_image_alt' => 'nullable|string|max:255',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:300',
            'meta_keywords' => 'nullable|string|max:255',
            'og_title' => 'nullable|string|max:255',
            'og_description' => 'nullable|string|max:300',
            'status' => 'required|in:draft,published,scheduled,archived',
            'published_at' => 'nullable|date',
            'is_featured' => 'nullable',
            'noindex' => 'nullable',
            'tags' => 'nullable|string',
            'author_name' => 'nullable|string|max:100',
            'faq_json' => 'nullable|string',
        ], [
            'body.required' => 'Blog post body content is required.',
            'body.min' => 'Blog post body must be at least 10 characters.',
        ]);

        $data = collect($validated)->except(['featured_image', 'faq_json', 'tags', 'is_featured', 'noindex'])->toArray();

        // Handle boolean checkboxes (unchecked = not sent in request)
        $data['is_featured'] = $request->boolean('is_featured');
        $data['noindex'] = $request->boolean('noindex');

        // Handle featured image
        if ($request->hasFile('featured_image')) {
            // Delete old image
            if ($post->featured_image) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($post->featured_image);
            }
            $data['featured_image'] = $request->file('featured_image')->store('blog', 'public');
        }

        // Handle tags
        if ($request->filled('tags')) {
            $data['tags'] = array_map('trim', explode(',', $request->tags));
        } else {
            $data['tags'] = null;
        }

        // Handle FAQ schema
        if ($request->filled('faq_json')) {
            $faqData = json_decode($request->faq_json, true);
            if (is_array($faqData) && count($faqData) > 0) {
                $data['faq_schema'] = $faqData;
            } else {
                $data['faq_schema'] = null;
            }
        }

        // Handle publish date
        if ($data['status'] === 'published' && !$post->published_at && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        // Handle empty blog_category_id
        if (empty($data['blog_category_id'])) {
            $data['blog_category_id'] = null;
        }

        // Update the post
        $post->update($data);

        return redirect()->route('super.blog.edit', $post)
            ->with('success', '✅ Post updated successfully!');
    }

    /**
     * Delete post
     */
    public function destroy(BlogPost $post): RedirectResponse
    {
        $post->delete();
        return redirect()->route('super.blog.index')->with('success', 'Post deleted.');
    }

    /**
     * Manage categories
     */
    public function categories(): View
    {
        $categories = BlogCategory::withCount('posts')->orderBy('sort_order')->get();
        return view('super-admin.blog.categories', compact('categories'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:100|unique:blog_categories,slug',
            'description' => 'nullable|string|max:500',
        ]);

        BlogCategory::create([
            'name' => $request->name,
            'slug' => $request->slug ?: Str::slug($request->name),
            'description' => $request->description,
        ]);

        return back()->with('success', 'Category created.');
    }

    public function destroyCategory(BlogCategory $category): RedirectResponse
    {
        $category->posts()->update(['blog_category_id' => null]);
        $category->delete();
        return back()->with('success', 'Category deleted.');
    }
}