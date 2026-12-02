<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\WebsiteCustomerStory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WebsiteCustomerStoryController extends Controller
{
    public function index(): View
    {
        $stories = WebsiteCustomerStory::query()
            ->orderBy('sort_order')
            ->orderByDesc('updated_at')
            ->paginate(20);

        $stats = [
            'total' => WebsiteCustomerStory::count(),
            'published' => WebsiteCustomerStory::where('is_published', true)->count(),
            'with_logos' => WebsiteCustomerStory::whereNotNull('logo_path')->count(),
            'with_videos' => WebsiteCustomerStory::whereNotNull('video_url')->count(),
        ];

        return view('super-admin.website-stories.index', compact('stories', 'stats'));
    }

    public function create(): View
    {
        return view('super-admin.website-stories.form', [
            'story' => new WebsiteCustomerStory(),
            'action' => route('super.website-stories.store'),
            'method' => 'POST',
            'heading' => 'Add a client or customer story',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateStory($request);
        $data = collect($validated)->except('logo')->toArray();
        $data['is_published'] = $request->boolean('is_published');

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('website/clients', 'public');
        }

        WebsiteCustomerStory::create($data);

        return redirect()->route('super.website-stories.index')
            ->with('success', 'Client story saved. It will appear on the public website when published.');
    }

    public function edit(WebsiteCustomerStory $story): View
    {
        return view('super-admin.website-stories.form', [
            'story' => $story,
            'action' => route('super.website-stories.update', $story),
            'method' => 'PUT',
            'heading' => 'Edit client story',
        ]);
    }

    public function update(Request $request, WebsiteCustomerStory $story): RedirectResponse
    {
        $validated = $this->validateStory($request);
        $data = collect($validated)->except('logo')->toArray();
        $data['is_published'] = $request->boolean('is_published');

        if ($request->boolean('remove_logo') && $story->logo_path) {
            Storage::disk('public')->delete($story->logo_path);
            $data['logo_path'] = null;
        }

        if ($request->hasFile('logo')) {
            if ($story->logo_path) {
                Storage::disk('public')->delete($story->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('website/clients', 'public');
        }

        $story->update($data);

        return redirect()->route('super.website-stories.index')
            ->with('success', 'Client story updated.');
    }

    public function toggle(WebsiteCustomerStory $story): RedirectResponse
    {
        $story->update(['is_published' => !$story->is_published]);

        return back()->with('success', $story->is_published
            ? 'Client story published on the website.'
            : 'Client story unpublished.');
    }

    public function destroy(WebsiteCustomerStory $story): RedirectResponse
    {
        if ($story->logo_path) {
            Storage::disk('public')->delete($story->logo_path);
        }

        $story->delete();

        return redirect()->route('super.website-stories.index')
            ->with('success', 'Client story deleted.');
    }

    private function validateStory(Request $request): array
    {
        return $request->validate([
            'client_name' => ['required', 'string', 'max:120'],
            'company' => ['required', 'string', 'max:160'],
            'role' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:100'],
            'industry' => ['nullable', 'string', 'max:100'],
            'quote' => ['nullable', 'string', 'max:3000'],
            'metric' => ['nullable', 'string', 'max:160'],
            'video_url' => [
                'nullable',
                'url',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (!$value) {
                        return;
                    }

                    $host = strtolower((string) parse_url($value, PHP_URL_HOST));
                    $allowedHosts = [
                        'youtube.com', 'www.youtube.com', 'm.youtube.com',
                        'youtube-nocookie.com', 'www.youtube-nocookie.com',
                        'youtu.be', 'www.youtu.be',
                        'vimeo.com', 'www.vimeo.com', 'player.vimeo.com',
                    ];

                    if (!in_array($host, $allowedHosts, true)) {
                        $fail('Use a public YouTube or Vimeo video URL.');
                    }
                },
            ],
            'video_caption' => ['nullable', 'string', 'max:180'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
        ]);
    }
}
