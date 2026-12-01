<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShopifyHmacDebugController extends Controller
{
    public function test(Request $request)
    {
        $rawBody = $request->getContent();
        $headerHmac = $request->header('X-Shopify-Hmac-Sha256');
        $secret = config('services.shopify.client_secret');

        $calculatedHmac = base64_encode(
            hash_hmac('sha256', $rawBody, $secret, true)
        );

        $match = $headerHmac ? hash_equals($headerHmac, $calculatedHmac) : false;

        $response = [
            'status' => 'debug',
            'shopify_hmac_header_present' => !empty($headerHmac),
            'header_hmac' => $headerHmac,
            'calculated_hmac' => $calculatedHmac,
            'match' => $match,
            'shopify_secret_loaded' => !empty($secret),
            'body_sha256' => hash('sha256', $rawBody),
            'body_length' => strlen($rawBody),
            'request_method' => $request->method(),
            'headers' => [
                'x_shopify_topic' => $request->header('X-Shopify-Topic'),
                'x_shopify_shop_domain' => $request->header('X-Shopify-Shop-Domain'),
                'x_shopify_hmac_sha256' => $headerHmac,
            ],
            'payload' => json_decode($rawBody, true),
        ];

        Log::info('Shopify HMAC debug', $response);

        return response()->json($response, 200);
    }
}