<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Payment;
use App\Models\SupportTicket;
use App\Models\SuperAdmin;
use App\Notifications\SupportTicketUpdate;
use App\Services\AddonService;
use App\Support\AddonCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

/**
 * Add-ons marketplace: extras a customer buys on top of their plan, so they
 * never have to upgrade just for one capability (WhatsApp Ads ₹1,999/mo, AI
 * Chat, …). Admins buy; managers can browse. Payment goes through Razorpay
 * (same checkout as the AI wallet); when Razorpay is not configured the
 * customer can "request" the add-on instead, which opens a support ticket.
 */
class MarketplaceController extends Controller
{
    public function __construct(protected AddonService $addonService) {}

    public function index(Request $request): View
    {
        $organization = $this->organization();
        $catalog = AddonCatalog::all();

        $items = [];
        foreach ($catalog as $key => $addon) {
            $state = $organization->addonState($key);
            $items[$key] = $addon + [
                'url' => $this->launchUrl($key),
                'included_in_plan' => $organization->planIncludesAddon($key),
                'active' => $state['enabled'] === true,
                'expired' => ! empty($state['expired']),
                'expires_at' => $organization->addonExpiresAt($key),
                'requested_at' => $organization->addonRequestedAt($key),
            ];
        }

        $active = array_filter($items, fn ($i) => $i['active'] && !$i['included_in_plan']);

        $purchases = Payment::where('organization_id', $this->organizationId())
            ->where('type', AddonService::PAYMENT_TYPE)
            ->latest()
            ->take(12)
            ->get();

        return view('marketplace.index', [
            'items' => $items,
            'active' => $active,
            'purchases' => $purchases,
            'organization' => $organization,
            'razorpayReady' => filled(config('leadflow.razorpay.key')) && filled(config('leadflow.razorpay.secret')),
            'canBuy' => (bool) ($request->user()?->role === 'admin'),
        ]);
    }

    /** Where an active add-on opens from the marketplace (null → stay on the page). */
    protected function launchUrl(string $key): ?string
    {
        $routes = [
            'whatsapp_ads' => 'whatsapp-ads.index',
            'whatsapp_flows' => 'whatsapp-flows.index',
            'ai_chat' => 'ai-chat.index',
            'ai_qualification' => 'ai-qualification.index',
            'call_intelligence' => 'calls.index',
            'speed_to_lead' => 'dashboard',
        ];

        $route = $routes[$key] ?? null;

        return $route && \Illuminate\Support\Facades\Route::has($route) ? route($route) : null;
    }

    /** Create a Razorpay order for one add-on (AJAX; the page opens Checkout with it). */
    public function purchase(Request $request): JsonResponse
    {
        $validated = $request->validate(['addon' => ['required', 'string', 'max:60']]);

        $organization = $this->organization();
        $addon = AddonCatalog::live($validated['addon']);
        abort_if($addon === null, 404);

        if ($organization->planIncludesAddon($addon['key'])) {
            return response()->json(['success' => false, 'message' => ($addon['label'] ?? $addon['key']) . ' is already included in your plan.'], 422);
        }

        if (! filled(config('leadflow.razorpay.key')) || ! filled(config('leadflow.razorpay.secret'))) {
            return response()->json(['success' => false, 'message' => 'Online payment is not configured yet. Use "Request add-on" instead and our team will enable it.'], 422);
        }

        try {
            $result = $this->addonService->createPurchaseOrder($organization, $request->user(), $addon);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Could not start payment: ' . $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'key' => config('leadflow.razorpay.key'),
            'order_id' => $result['order']['id'],
            'amount' => $result['order']['amount'],
            'payment_id' => $result['payment']->id,
            'addon' => $addon['label'] ?? $addon['key'],
        ]);
    }

    /** Razorpay Checkout handler redirects here with the payment + signature. */
    public function verify(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'payment_id' => 'required|exists:payments,id',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $payment = Payment::where('id', $validated['payment_id'])
            ->where('organization_id', $this->organizationId())
            ->where('type', AddonService::PAYMENT_TYPE)
            ->firstOrFail();

        try {
            $this->addonService->confirmPurchase($payment, $validated['razorpay_payment_id'], $validated['razorpay_signature']);
        } catch (\Throwable $e) {
            return redirect()->route('marketplace.index')->withErrors(['error' => 'Payment verification failed. If money was deducted it will be reconciled automatically — contact support with payment ID ' . $validated['razorpay_payment_id'] . '.']);
        }

        $key = (string) ($payment->razorpay_data['addon_key'] ?? '');
        $label = AddonCatalog::get($key)['label'] ?? ucfirst(str_replace('_', ' ', $key));

        return redirect()->route('marketplace.index')->with('success', "{$label} is now active on your workspace.");
    }

    /** Checkout dismissed / payment failed — mark the attempt so it shows in history. */
    public function failed(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payment_id' => 'required|exists:payments,id',
            'reason' => 'nullable|string|max:255',
        ]);

        $payment = Payment::where('id', $validated['payment_id'])
            ->where('organization_id', $this->organizationId())
            ->where('type', AddonService::PAYMENT_TYPE)
            ->firstOrFail();

        $this->addonService->markFailed($payment, $validated['reason'] ?? 'Cancelled or declined at checkout');

        return response()->json(['success' => true]);
    }

    /** No online payment: ask the team to enable the add-on (opens a support ticket). */
    public function request(Request $request): RedirectResponse
    {
        $validated = $request->validate(['addon' => ['required', 'string', 'max:60']]);

        $organization = $this->organization();
        $addon = AddonCatalog::get($validated['addon']);
        abort_if($addon === null, 404);

        $label = (string) ($addon['label'] ?? ucfirst(str_replace('_', ' ', $addon['key'])));
        $price = '₹' . number_format((float) ($addon['price'] ?? 0)) . '/' . ($addon['period'] ?? 'month');

        if ($organization->hasAddon($addon['key'])) {
            return redirect()->route('marketplace.index')->with('success', "{$label} is already active on this workspace.");
        }

        $user = $request->user();
        $subject = "Add-on request: {$label} ({$price})";
        $description = implode("\n", array_filter([
            "Organisation: {$organization->name}",
            'Current plan: ' . ucfirst((string) ($organization->plan ?: 'free')),
            'Requested by: ' . ($user?->name ?? '-') . ($user?->email ? " ({$user->email})" : ''),
            '',
            "Please enable the {$label} add-on ({$price}, in addition to the plan) for this organisation.",
            'Enable it from Super Admin → Organizations → ' . $organization->name . ' → Add-ons once the payment is confirmed.',
        ]));

        try {
            $ticket = SupportTicket::create([
                'organization_id' => $organization->id,
                'user_id' => $user?->id,
                'subject' => $subject,
                'description' => $description,
                'category' => 'billing',
                'priority' => 'medium',
                'status' => 'open',
            ]);

            $staff = SuperAdmin::where('is_active', true)->get();
            if ($staff->isNotEmpty()) {
                Notification::send($staff, new SupportTicketUpdate($ticket, "Add-on request {$ticket->ticket_number}: {$subject}", 'staff'));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $organization->markAddonRequested($addon['key']);

        return redirect()->route('marketplace.index')->with('success', "Request sent — our team will enable {$label} for your workspace.");
    }
}
