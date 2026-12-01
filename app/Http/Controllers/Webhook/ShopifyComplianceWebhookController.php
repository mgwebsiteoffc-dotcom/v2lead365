<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\Integration;
use App\Models\Message;
use App\Models\ShopifyComplianceLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShopifyComplianceWebhookController extends Controller
{
    public function handle(Request $request)
    {
        if ($response = $this->rejectInvalidWebhook($request)) {
            return $response;
        }

        return match ($request->header('X-Shopify-Topic')) {
            'customers/data_request' => $this->processCustomerDataRequest($request),
            'customers/redact' => $this->processCustomerRedact($request),
            'shop/redact' => $this->processShopRedact($request),
            default => response()->json(['error' => 'Unsupported Shopify compliance topic'], 400),
        };
    }

    public function customerDataRequest(Request $request)
    {
        if ($response = $this->rejectInvalidWebhook($request, 'customers/data_request')) {
            return $response;
        }

        return $this->processCustomerDataRequest($request);
    }

    protected function processCustomerDataRequest(Request $request)
    {
        $hmacValid = true;

        $payload = json_decode($request->getContent(), true);
        $shopDomain = $payload['shop_domain'] ?? null;
        $customer = $payload['customer'] ?? [];
        $ordersRequested = $payload['orders_requested'] ?? [];

        $integration = $this->findIntegrationByShop($shopDomain);

        $log = ShopifyComplianceLog::create([
            'topic' => 'customers/data_request',
            'shop_domain' => $shopDomain,
            'shopify_customer_id' => $customer['id'] ?? null,
            'integration_id' => $integration?->id,
            'payload' => $payload,
            'status' => 'received',
            'notes' => $hmacValid ? 'HMAC valid' : 'HMAC missing or invalid',
        ]);

        try {
            $contact = $this->findContactByCustomerPayload($integration, $customer);

            $responseData = [
                'customer' => $customer,
                'contact' => $contact ? [
                    'id' => $contact->id,
                    'name' => $contact->name,
                    'phone' => $contact->phone,
                    'email' => $contact->email,
                    'custom_attributes' => $contact->custom_attributes,
                    'created_at' => $contact->created_at,
                    'updated_at' => $contact->updated_at,
                ] : null,
                'messages' => $contact
                    ? Message::where('contact_id', $contact->id)
                        ->select('id', 'direction', 'type', 'content', 'status', 'created_at')
                        ->orderBy('created_at', 'desc')
                        ->limit(200)
                        ->get()
                        ->toArray()
                    : [],
                'orders_requested' => $ordersRequested,
            ];

            $log->update([
                'response_data' => $responseData,
                'status' => 'processed',
                'processed_at' => now(),
            ]);

            return response()->json(['success' => true], 200);
        } catch (\Exception $e) {
            $log->update([
                'status' => 'failed',
                'notes' => ($log->notes ? $log->notes . ' | ' : '') . $e->getMessage(),
            ]);

            Log::error('Shopify customers/data_request failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false], 200);
        }
    }

    public function customerRedact(Request $request)
    {
        if ($response = $this->rejectInvalidWebhook($request, 'customers/redact')) {
            return $response;
        }

        return $this->processCustomerRedact($request);
    }

    protected function processCustomerRedact(Request $request)
    {
        $hmacValid = true;

        $payload = json_decode($request->getContent(), true);
        $shopDomain = $payload['shop_domain'] ?? null;
        $customer = $payload['customer'] ?? [];

        $integration = $this->findIntegrationByShop($shopDomain);

        $log = ShopifyComplianceLog::create([
            'topic' => 'customers/redact',
            'shop_domain' => $shopDomain,
            'shopify_customer_id' => $customer['id'] ?? null,
            'integration_id' => $integration?->id,
            'payload' => $payload,
            'status' => 'received',
            'notes' => $hmacValid ? 'HMAC valid' : 'HMAC missing or invalid',
        ]);

        try {
            $contact = $this->findContactByCustomerPayload($integration, $customer);

            if ($contact) {
                $contact->update([
                    'name' => 'Redacted Customer',
                    'email' => null,
                    'custom_attributes' => array_merge($contact->custom_attributes ?? [], [
                        'shopify_redacted' => true,
                        'shopify_redacted_at' => now()->toDateTimeString(),
                    ]),
                ]);
            }

            $log->update([
                'status' => 'processed',
                'processed_at' => now(),
                'response_data' => ['contact_id' => $contact?->id],
            ]);

            return response()->json(['success' => true], 200);
        } catch (\Exception $e) {
            $log->update([
                'status' => 'failed',
                'notes' => ($log->notes ? $log->notes . ' | ' : '') . $e->getMessage(),
            ]);

            Log::error('Shopify customers/redact failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false], 200);
        }
    }

    public function shopRedact(Request $request)
    {
        if ($response = $this->rejectInvalidWebhook($request, 'shop/redact')) {
            return $response;
        }

        return $this->processShopRedact($request);
    }

    protected function processShopRedact(Request $request)
    {
        $hmacValid = true;

        $payload = json_decode($request->getContent(), true);
        $shopDomain = $payload['shop_domain'] ?? null;

        $integration = $this->findIntegrationByShop($shopDomain);

        $log = ShopifyComplianceLog::create([
            'topic' => 'shop/redact',
            'shop_domain' => $shopDomain,
            'integration_id' => $integration?->id,
            'payload' => $payload,
            'status' => 'received',
            'notes' => $hmacValid ? 'HMAC valid' : 'HMAC missing or invalid',
        ]);

        try {
            if ($integration) {
                $integration->update([
                    'status' => 'inactive',
                    'error_message' => 'Shop redacted by Shopify compliance request',
                    'config' => array_merge($integration->config ?? [], [
                        'shop_redacted' => true,
                        'shop_redacted_at' => now()->toDateTimeString(),
                    ]),
                ]);
            }

            $log->update([
                'status' => 'processed',
                'processed_at' => now(),
                'response_data' => ['integration_id' => $integration?->id],
            ]);

            return response()->json(['success' => true], 200);
        } catch (\Exception $e) {
            $log->update([
                'status' => 'failed',
                'notes' => ($log->notes ? $log->notes . ' | ' : '') . $e->getMessage(),
            ]);

            Log::error('Shopify shop/redact failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false], 200);
        }
    }

    protected function rejectInvalidWebhook(Request $request, ?string $expectedTopic = null)
    {
        $topic = $request->header('X-Shopify-Topic');

        if (!$topic) {
            return response()->json(['error' => 'Missing Shopify topic'], 400);
        }

        if ($expectedTopic && $topic !== $expectedTopic) {
            return response()->json(['error' => 'Mismatched Shopify topic'], 400);
        }

        if (!$this->verifyHmac($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return null;
    }

    protected function verifyHmac(Request $request): bool
    {
        $hmacHeader = $request->header('X-Shopify-Hmac-Sha256');
        $secret = config('services.shopify.client_secret');

        if (!$hmacHeader || !$secret) {
            Log::warning('Shopify HMAC header missing or secret missing', [
                'header_present' => !empty($hmacHeader),
                'secret_present' => !empty($secret),
            ]);
            return false;
        }

        $calculatedHmac = base64_encode(
            hash_hmac('sha256', $request->getContent(), $secret, true)
        );

        $valid = hash_equals($hmacHeader, $calculatedHmac);

        Log::info('Shopify webhook HMAC verification', [
            'valid' => $valid,
        ]);

        return $valid;
    }

    protected function findIntegrationByShop(?string $shopDomain): ?Integration
    {
        if (!$shopDomain) return null;

        return Integration::where('type', 'shopify')
            ->where('config->shop_domain', $shopDomain)
            ->first();
    }

    protected function findContactByCustomerPayload(?Integration $integration, array $customer): ?Contact
    {
        if (!$integration) return null;

        $owner = $integration->user;
        $phone = $customer['phone'] ?? ($customer['default_address']['phone'] ?? null);
        $email = $customer['email'] ?? null;

        if ($phone) {
            $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
            $localPhone = substr($cleanPhone, -10);

            $contact = Contact::where('user_id', $owner->id)
                ->where('phone', $localPhone)
                ->first();

            if ($contact) return $contact;
        }

        if ($email) {
            return Contact::where('user_id', $owner->id)
                ->where('email', $email)
                ->first();
        }

        return null;
    }
}
