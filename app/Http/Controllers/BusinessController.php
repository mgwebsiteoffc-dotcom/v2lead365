<?php

namespace App\Http\Controllers;

use App\Services\WhatsappApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class BusinessController extends Controller
{
    public function __construct(
        protected WhatsappApiService $whatsappApi
    ) {}

    public function edit()
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        $business = $owner->business;
        $industries = (array) (config('whatify.industries') ?: config('leadflow.industries', []));
        return view('settings.business', compact('business', 'industries'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'company_name' => 'required|string|max:255',
            'display_name' => 'nullable|string|max:255',
            'industry' => 'required|string',
            'website' => 'nullable|url',
            'email' => 'nullable|email|max:255',
            'description' => 'nullable|string|max:1000',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:10',
            'gstin' => 'nullable|string|max:20',
            'logo' => 'nullable|image|max:2048',
        ]);

        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        $business = $owner->business;

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $business->update($validated);

        $syncStats = $this->syncWhatsappProfiles($owner->id, $business);

        if ($syncStats['attempted'] === 0) {
            return back()->with('success', 'Business profile updated. No connected WhatsApp account found for sync.');
        }

        if ($syncStats['failed'] > 0) {
            return back()->with('success', "Business profile updated. WhatsApp sync: {$syncStats['success']} success, {$syncStats['failed']} failed.");
        }

        return back()->with('success', "Business profile updated and synced to {$syncStats['success']} WhatsApp account(s).");
    }

    protected function syncWhatsappProfiles(int $ownerUserId, $business): array
    {
        $accounts = \App\Models\WhatsappAccount::query()
            ->where('user_id', $ownerUserId)
            ->where('status', 'connected')
            ->get();

        $attempted = $accounts->count();
        $success = 0;
        $failed = 0;

        $fullAddress = trim(implode(', ', array_filter([
            $business->address,
            $business->city,
            $business->state,
            $business->pincode,
        ])));

        $about = null;
        if (!empty($business->description)) {
            $about = mb_substr($business->description, 0, 139);
        }
        if (empty($about)) {
            $about = $business->display_name ?: $business->company_name;
        }

        $profilePictureUrl = !empty($business->logo)
            ? url(Storage::disk('public')->url($business->logo))
            : null;

        $payload = [
            'about' => $about,
            'address' => $fullAddress ?: null,
            'description' => !empty($business->description) ? mb_substr($business->description, 0, 512) : null,
            'email' => $business->email ?? null,
            'websites' => !empty($business->website) ? [$business->website] : [],
            'profile_picture_url' => $profilePictureUrl,
            'vertical' => $this->mapIndustryToWhatsappVertical((string) ($business->industry ?? 'other')),
        ];

        foreach ($accounts as $account) {
            $result = $this->whatsappApi->updateBusinessProfile($account, $payload);

            if (!empty($result['success'])) {
                $success++;
                continue;
            }

            $failed++;
            Log::channel('whatsapp')->warning('Business settings sync to WhatsApp profile failed', [
                'account_id' => $account->id,
                'user_id' => $ownerUserId,
                'error' => $result['error'] ?? 'Unknown API error',
            ]);
        }

        return [
            'attempted' => $attempted,
            'success' => $success,
            'failed' => $failed,
        ];
    }

    protected function mapIndustryToWhatsappVertical(string $industry): string
    {
        $normalized = strtolower(trim($industry));

        $allowed = [
            'OTHER', 'AUTO', 'BEAUTY', 'APPAREL', 'EDU', 'ENTERTAIN', 'EVENT_PLAN',
            'FINANCE', 'GROCERY', 'GOVT', 'HOTEL', 'HEALTH', 'NONPROFIT',
            'PROF_SERVICES', 'RETAIL', 'TRAVEL', 'RESTAURANT', 'ALCOHOL',
            'ONLINE_GAMBLING', 'PHYSICAL_GAMBLING', 'OTC_DRUGS', 'MATRIMONY_SERVICE',
        ];

        $upper = strtoupper($normalized);
        if (in_array($upper, $allowed, true)) {
            return $upper;
        }

        $map = [
            'ecommerce' => 'RETAIL',
            'education' => 'EDU',
            'healthcare' => 'HEALTH',
            'real_estate' => 'PROF_SERVICES',
            'restaurant' => 'RESTAURANT',
            'travel' => 'TRAVEL',
            'saas' => 'PROF_SERVICES',
            'agency' => 'PROF_SERVICES',
            'retail' => 'RETAIL',
            'fitness' => 'HEALTH',
            'salon' => 'BEAUTY',
            'other' => 'OTHER',
        ];

        return $map[$normalized] ?? 'OTHER';
    }
}