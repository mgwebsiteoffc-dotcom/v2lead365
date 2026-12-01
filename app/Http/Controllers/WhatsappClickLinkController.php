<?php

namespace App\Http\Controllers;

use App\Models\WhatsappClickLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WhatsappClickLinkController extends Controller
{
    public function index(): View
    {
        $organizationId = $this->organizationId();

        $links = WhatsappClickLink::where('organization_id', $organizationId)
            ->withCount([
                'clicks as captured_leads_count' => fn ($query) => $query->whereNotNull('lead_id'),
            ])
            ->latest('updated_at')
            ->paginate(20);

        $stats = [
            'links' => WhatsappClickLink::where('organization_id', $organizationId)->count(),
            'active' => WhatsappClickLink::where('organization_id', $organizationId)->where('is_active', true)->count(),
            'clicks' => (int) WhatsappClickLink::where('organization_id', $organizationId)->sum('clicks_count'),
            'captured' => \App\Models\WhatsappClick::whereHas('link', fn ($query) => $query->where('organization_id', $organizationId))
                ->whereNotNull('lead_id')->count(),
        ];

        return view('whatsapp.click-links.index', compact('links', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $rawPhoneNumber = $request->input('phone_number');
        $request->merge([
            'phone_number' => is_scalar($rawPhoneNumber)
                ? preg_replace('/[\s().-]+/', '', (string) $rawPhoneNumber)
                : '',
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone_number' => ['required', 'string', 'max:20', 'regex:/^\+?[1-9]\d{7,14}$/'],
            'campaign_name' => ['nullable', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:1000'],
            'tags' => ['nullable', 'string', 'max:500'],
        ], [
            'phone_number.regex' => 'Enter a WhatsApp number with country code, for example +919876543210.',
        ]);

        $phoneNumber = preg_replace('/\D+/', '', $validated['phone_number']);
        $tags = collect(explode(',', (string) ($validated['tags'] ?? '')))
            ->map(fn (string $tag) => Str::limit(trim(strip_tags($tag)), 50, ''))
            ->filter()
            ->unique(fn (string $tag) => Str::lower($tag))
            ->take(12)
            ->values()
            ->all();

        do {
            $slug = Str::lower(Str::random(12));
        } while (WhatsappClickLink::where('slug', $slug)->exists());

        WhatsappClickLink::create([
            'organization_id' => $this->organizationId(),
            'created_by' => auth()->id(),
            'name' => $validated['name'],
            'slug' => $slug,
            'phone_number' => $phoneNumber,
            'campaign_name' => $validated['campaign_name'] ?: null,
            'message' => trim($validated['message']),
            'tags' => $tags ?: null,
            'is_active' => true,
        ]);

        return redirect()->route('whatsapp-click-links.index')
            ->with('success', 'Tracked WhatsApp link created. Add UTM parameters to the URL in your ad or landing page to attribute incoming leads.');
    }

    public function toggle(WhatsappClickLink $link): RedirectResponse
    {
        $this->authorizeOrganization($link);
        $link->update(['is_active' => !$link->is_active]);

        return back()->with('success', $link->is_active ? 'WhatsApp link enabled.' : 'WhatsApp link paused.');
    }

    public function destroy(WhatsappClickLink $link): RedirectResponse
    {
        $this->authorizeOrganization($link);
        $link->delete();

        return back()->with('success', 'WhatsApp link and its click attribution history deleted.');
    }

    private function authorizeOrganization(WhatsappClickLink $link): void
    {
        abort_if((int) $link->organization_id !== $this->organizationId(), 404);
    }
}
