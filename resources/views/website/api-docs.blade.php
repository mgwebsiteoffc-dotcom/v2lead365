@extends('website.layouts.app')

@section('title', 'API Documentation - Whatify WhatsApp API')
@section('meta_description', 'Whatify API documentation. Login, register, manage conversations, contacts, campaigns and send WhatsApp messages using our REST API.')

@section('content')
<div class="bg-gray-900 text-gray-100 min-h-screen">
    <div class="max-w-6xl mx-auto px-4 py-16">

        {{-- Header --}}
        <div class="mb-12">
            <h1 class="text-4xl font-bold text-white">Whatify API Documentation</h1>
            <p class="mt-4 text-lg text-gray-400">Integrate mobile apps, custom dashboards and third-party systems with Whatify.</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <span class="px-3 py-1 bg-green-900 text-green-300 rounded-full text-xs font-medium">v1.0</span>
                <span class="px-3 py-1 bg-blue-900 text-blue-300 rounded-full text-xs font-medium">REST API</span>
                <span class="px-3 py-1 bg-purple-900 text-purple-300 rounded-full text-xs font-medium">JSON</span>
                <span class="px-3 py-1 bg-yellow-900 text-yellow-300 rounded-full text-xs font-medium">Sanctum + API Key</span>
            </div>
        </div>

        {{-- Base URLs --}}
        <div class="grid md:grid-cols-2 gap-6 mb-12">
            <div class="p-6 bg-gray-800 rounded-xl">
                <h2 class="text-xl font-bold text-white mb-3">Mobile App API Base URL</h2>
                <code class="text-green-400 text-lg">{{ url('/api/v1') }}</code>
            </div>
            <div class="p-6 bg-gray-800 rounded-xl">
                <h2 class="text-xl font-bold text-white mb-3">External API Base URL</h2>
                <code class="text-green-400 text-lg">{{ url('/api/v1/external') }}</code>
            </div>
        </div>

        {{-- Auth Types --}}
        <div class="mb-12">
            <h2 class="text-2xl font-bold text-white mb-4">Authentication Types</h2>

            <div class="grid md:grid-cols-2 gap-6">
                <div class="bg-gray-800 rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-white mb-3">1. Mobile App / Dashboard API</h3>
                    <p class="text-gray-400 mb-3">Use Bearer token from login API.</p>
                    <pre class="bg-gray-900 rounded-lg p-4 text-sm text-blue-300 overflow-x-auto"><code>Authorization: Bearer your_sanctum_token</code></pre>
                </div>

                <div class="bg-gray-800 rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-white mb-3">2. External / Server API</h3>
                    <p class="text-gray-400 mb-3">Use API Key generated from dashboard.</p>
                    <pre class="bg-gray-900 rounded-lg p-4 text-sm text-yellow-300 overflow-x-auto"><code>X-API-Key: wfy_your_api_key_here</code></pre>
                </div>
            </div>
        </div>

        {{-- Mobile Auth APIs --}}
        <div class="mb-16">
            <h2 class="text-2xl font-bold text-white mb-6 pb-2 border-b border-gray-700">Mobile Authentication APIs</h2>

            {{-- Login --}}
            <div class="mb-10">
                <div class="flex items-center gap-3 mb-3">
                    <span class="px-3 py-1 rounded-lg text-xs font-bold uppercase bg-blue-900 text-blue-300">POST</span>
                    <code class="text-lg text-yellow-300">/login</code>
                </div>
                <h3 class="text-xl font-semibold text-white">Login</h3>
                <p class="text-gray-400 mt-1">Authenticate user and generate bearer token.</p>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left border-b border-gray-700">
                                <th class="py-2 pr-4 text-gray-500">Parameter</th>
                                <th class="py-2 pr-4 text-gray-500">Type</th>
                                <th class="py-2 pr-4 text-gray-500">Required</th>
                                <th class="py-2 text-gray-500">Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach([
                                ['email', 'string', 'Yes', 'User email'],
                                ['password', 'string', 'Yes', 'User password'],
                                ['device_name', 'string', 'Yes', 'Device name'],
                                ['device_token', 'string', 'No', 'Firebase device token'],
                                ['platform', 'string', 'No', 'ios, android, web'],
                            ] as [$param, $type, $required, $desc])
                                <tr class="border-b border-gray-800">
                                    <td class="py-2 pr-4"><code class="text-yellow-300">{{ $param }}</code></td>
                                    <td class="py-2 pr-4 text-purple-300">{{ $type }}</td>
                                    <td class="py-2 pr-4 {{ $required === 'Yes' ? 'text-red-400' : 'text-gray-500' }}">{{ $required }}</td>
                                    <td class="py-2 text-gray-400">{{ $desc }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    <p class="text-xs text-gray-500 mb-1">Request Body:</p>
                    <pre class="bg-gray-800 rounded-lg p-4 text-sm text-green-300 overflow-x-auto"><code>{
  "email": "john@example.com",
  "password": "password123",
  "device_name": "Samsung S24",
  "device_token": "firebase_token_here",
  "platform": "android"
}</code></pre>
                </div>

                <div class="mt-3">
                    <p class="text-xs text-gray-500 mb-1">Response:</p>
                    <pre class="bg-gray-800 rounded-lg p-4 text-sm text-blue-300 overflow-x-auto"><code>{
  "token": "1|abc123xyz456",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "9876543210",
    "role": "business_owner",
    "avatar": null,
    "business": {
      "company_name": "Acme Corp",
      "industry": "ecommerce",
      "logo": null
    },
    "wallet_balance": 1500.5,
    "is_onboarded": true,
    "unread_notifications": 3
  }
}</code></pre>
                </div>
            </div>

            {{-- Register --}}
            <div class="mb-10">
                <div class="flex items-center gap-3 mb-3">
                    <span class="px-3 py-1 rounded-lg text-xs font-bold uppercase bg-blue-900 text-blue-300">POST</span>
                    <code class="text-lg text-yellow-300">/register</code>
                </div>
                <h3 class="text-xl font-semibold text-white">Register</h3>
                <p class="text-gray-400 mt-1">Create a new business user account and return token.</p>

                <div class="mt-4">
                    <p class="text-xs text-gray-500 mb-1">Request Body:</p>
                    <pre class="bg-gray-800 rounded-lg p-4 text-sm text-green-300 overflow-x-auto"><code>{
  "name": "John Doe",
  "email": "john@example.com",
  "phone": "9876543210",
  "password": "Password@123",
  "password_confirmation": "Password@123",
  "device_name": "Samsung S24",
  "device_token": "firebase_token_here",
  "platform": "android",
  "referral_code": "ABCD1234"
}</code></pre>
                </div>

                <div class="mt-3">
                    <p class="text-xs text-gray-500 mb-1">Response:</p>
                    <pre class="bg-gray-800 rounded-lg p-4 text-sm text-blue-300 overflow-x-auto"><code>{
  "success": true,
  "message": "Registration successful",
  "token": "1|newUserToken",
  "user": {
    "id": 15,
    "name": "John Doe",
    "email": "john@example.com",
    "phone": "9876543210",
    "role": "business_owner",
    "status": "active",
    "wallet_balance": 0,
    "is_onboarded": false,
    "onboarding_step": 0
  }
}</code></pre>
                </div>
            </div>

            {{-- Logout --}}
            <div class="mb-10">
                <div class="flex items-center gap-3 mb-3">
                    <span class="px-3 py-1 rounded-lg text-xs font-bold uppercase bg-blue-900 text-blue-300">POST</span>
                    <code class="text-lg text-yellow-300">/logout</code>
                </div>
                <h3 class="text-xl font-semibold text-white">Logout</h3>
                <p class="text-gray-400 mt-1">Invalidate current token and optionally deactivate device token.</p>

                <div class="mt-4">
                    <p class="text-xs text-gray-500 mb-1">Header:</p>
                    <pre class="bg-gray-800 rounded-lg p-4 text-sm text-yellow-300 overflow-x-auto"><code>Authorization: Bearer your_token_here</code></pre>
                </div>
            </div>

            {{-- Profile --}}
            <div class="mb-10">
                <div class="flex items-center gap-3 mb-3">
                    <span class="px-3 py-1 rounded-lg text-xs font-bold uppercase bg-green-900 text-green-300">GET</span>
                    <code class="text-lg text-yellow-300">/profile</code>
                </div>
                <h3 class="text-xl font-semibold text-white">Profile</h3>
                <p class="text-gray-400 mt-1">Get authenticated user profile and business info.</p>
            </div>
        </div>

        {{-- Mobile App APIs --}}
        <div class="mb-16">
            <h2 class="text-2xl font-bold text-white mb-6 pb-2 border-b border-gray-700">Mobile App APIs</h2>

            <div class="grid md:grid-cols-2 gap-6">
                @foreach([
                    ['GET', '/dashboard/stats', 'Dashboard statistics'],
                    ['GET', '/notifications', 'List notifications'],
                    ['POST', '/notifications/read-all', 'Mark all notifications as read'],
                    ['GET', '/notifications/unread-count', 'Unread notifications count'],
                    ['POST', '/device-token', 'Register device token'],
                    ['DELETE', '/device-token', 'Remove device token'],
                    ['GET', '/conversations', 'List conversations'],
                    ['GET', '/conversations/{id}', 'Conversation details'],
                    ['GET', '/conversations/{id}/messages', 'Conversation messages'],
                    ['POST', '/conversations/{id}/reply', 'Reply to conversation'],
                    ['POST', '/conversations/{id}/assign', 'Assign conversation'],
                    ['POST', '/conversations/{id}/status', 'Update conversation status'],
                    ['POST', '/conversations/{id}/send-template', 'Send template in conversation'],
                    ['POST', '/conversations/{id}/toggle-bot', 'Toggle bot status'],
                    ['POST', '/conversations/{id}/note', 'Add internal note'],
                    ['GET', '/contacts', 'List contacts'],
                    ['GET', '/contacts/{id}', 'Contact details'],
                    ['GET', '/campaigns', 'List campaigns'],
                    ['GET', '/campaigns/{id}', 'Campaign details'],
                    ['GET', '/wallet', 'Wallet details'],
                    ['GET', '/automations', 'List automations'],
                    ['POST', '/automations/{id}/toggle', 'Toggle automation'],
                ] as [$method, $path, $desc])
                    <div class="bg-gray-800 rounded-xl p-4">
                        <div class="flex items-center gap-3 mb-2">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $method === 'GET' ? 'bg-green-900 text-green-300' : ($method === 'DELETE' ? 'bg-red-900 text-red-300' : 'bg-blue-900 text-blue-300') }}">
                                {{ $method }}
                            </span>
                            <code class="text-yellow-300 text-sm">{{ $path }}</code>
                        </div>
                        <p class="text-sm text-gray-400">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- External API --}}
        <div class="mb-16">
            <h2 class="text-2xl font-bold text-white mb-6 pb-2 border-b border-gray-700">External API (API Key Based)</h2>

            <div class="mb-8">
                <p class="text-gray-400 mb-4">All external APIs require:</p>
                <pre class="bg-gray-800 rounded-lg p-4 text-sm text-yellow-300 overflow-x-auto"><code>X-API-Key: wfy_your_api_key_here</code></pre>
            </div>

            {{-- Template variables explainer --}}
            <div class="mb-10 bg-gray-800 rounded-xl p-6 border border-gray-700">
                <h3 class="text-lg font-semibold text-white mb-3">How Template Variables Work</h3>
                <p class="text-gray-400 mb-3">WhatsApp templates use numbered placeholders — <code class="text-yellow-300">&#123;&#123;1&#125;&#125;</code>, <code class="text-yellow-300">&#123;&#123;2&#125;&#125;</code>, etc. — inside the <code class="text-yellow-300">body</code> and, optionally, a text <code class="text-yellow-300">header</code>. There is no fixed variable count across templates; it's defined per template when it was created and approved by Meta.</p>

                <p class="text-gray-400 mb-3">To find the exact count and order for a given template, call <code class="text-yellow-300">GET /templates</code> and read its <code class="text-yellow-300">body</code> (and <code class="text-yellow-300">header</code>) text. Count the distinct <code class="text-yellow-300">&#123;&#123;n&#125;&#125;</code> placeholders — that's the array length <code class="text-yellow-300">body_params</code> (or <code class="text-yellow-300">header_params</code>) must have, and index <code class="text-yellow-300">n</code> maps 1:1 to array position <code class="text-yellow-300">n - 1</code>.</p>

                <div class="mt-3">
                    <p class="text-xs text-gray-500 mb-1">Example — template body:</p>
                    <pre class="bg-gray-900 rounded-lg p-4 text-sm text-green-300 overflow-x-auto"><code>Hi &#123;&#123;1&#125;&#125;, your order &#123;&#123;2&#125;&#125; has shipped and will arrive by &#123;&#123;3&#125;&#125;.</code></pre>
                    <p class="text-xs text-gray-500 mt-2 mb-1">requires:</p>
                    <pre class="bg-gray-900 rounded-lg p-4 text-sm text-blue-300 overflow-x-auto"><code>"body_params": ["Priya", "ORD-4821", "Friday"]</code></pre>
                </div>

                <div class="mt-4">
                    <p class="text-xs text-gray-500 mb-1">Example — template with an IMAGE header, full request body:</p>
                    <pre class="bg-gray-900 rounded-lg p-4 text-sm text-blue-300 overflow-x-auto"><code>{
  "phone": "919876543210",
  "template_name": "shipping_update",
  "header_media_url": "https://cdn.example.com/order-4821.jpg",
  "body_params": ["Priya", "ORD-4821", "Friday"]
}</code></pre>
                    <p class="text-xs text-gray-500 mt-1">Same idea for VIDEO and DOCUMENT headers — just swap the file at that URL and the template's own header type.</p>
                </div>

                <ul class="mt-4 space-y-1.5 text-sm text-gray-400 list-disc list-inside">
                    <li><code class="text-yellow-300">header_params</code> only applies when the template's header is <strong class="text-gray-300">TEXT</strong> and itself contains a <code class="text-yellow-300">&#123;&#123;1&#125;&#125;</code> placeholder.</li>
                    <li>Templates with an <strong class="text-gray-300">IMAGE / VIDEO / DOCUMENT</strong> header require <code class="text-yellow-300">header_media_url</code> instead — a publicly reachable URL to the image/video/document. Meta fetches the file directly from that URL when the message is sent, so it must not require authentication and must stay reachable. If the template already has a default sample media URL saved (set when the template was created), <code class="text-yellow-300">header_media_url</code> can be omitted and that sample is used.</li>
                    <li>Templates with dynamic (non-static) button variables — e.g. a per-recipient URL suffix — are not currently supported via the external API; only static buttons on the approved template are sent as-is.</li>
                    <li>Both arrays are positional, not named — send plain strings in placeholder order, not <code class="text-yellow-300">{"1": "..."}</code> objects.</li>
                    <li>Sending too few, too many, or wrongly-ordered values is not validated locally — the request is forwarded to Meta as-is, and Meta will reject it. The failure surfaces as <code class="text-yellow-300">"success": false</code> with Meta's rejection reason in <code class="text-yellow-300">error_message</code>/<code class="text-yellow-300">meta_response</code> (see <a href="#send-template-message" class="text-emerald-400 hover:underline">Send Template Message</a> response shape).</li>
                </ul>
            </div>

            @foreach([
                [
                    'section' => 'Messages',
                    'endpoints' => [
                        [
                            'method' => 'POST',
                            'path' => '/send-message',
                            'title' => 'Send Text Message',
                            'desc' => 'Send a plain text WhatsApp message. Waits up to 8 seconds for Meta delivery confirmation before responding.',
                            'body' => '{"phone": "919876543210", "message": "Hello! Your order is confirmed.", "whatsapp_account_id": 1}',
                            'response' => '{"success": true, "message_id": 505, "status": "delivered", "contact_id": 123, "meta_response": {"success": true, "wamid": "wamid.xxx", "message_status": "accepted", "data": {"messaging_product": "whatsapp", "contacts": [{"input": "919876543210", "wa_id": "919876543210"}], "messages": [{"id": "wamid.xxx"}]}}}',
                            'params' => [
                                ['phone', 'string', 'Yes', 'Full phone with country code'],
                                ['message', 'string', 'Yes', 'Message text (max 4096 chars)'],
                                ['whatsapp_account_id', 'int', 'No', 'Which of your WhatsApp numbers to send from. Get the id from GET /whatsapp-accounts. If omitted, the first connected number (default_whatsapp_account_id) is used.'],
                            ],
                        ],
                        [
                            'method' => 'POST',
                            'path' => '/send-template',
                            'title' => 'Send Template Message',
                            'desc' => 'Send an approved template message with dynamic parameters. Waits up to 8 seconds for Meta delivery confirmation. See "How Template Variables Work" above for how to determine the required body_params/header_params count and order for a given template, and how header_media_url works for templates with an image/video/document header.',
                            'body' => '{"phone": "919876543210", "template_name": "order_confirmation", "body_params": ["John", "ORD-1234"]}',
                            'response' => '{"success": true, "message_id": 506, "status": "delivered", "contact_id": 123, "meta_response": {"success": true, "wamid": "wamid.xxx", "message_status": "accepted", "data": {}}}',
                            'params' => [
                                ['phone', 'string', 'Yes', 'Full phone with country code'],
                                ['template_name', 'string', 'Yes', 'Approved template name'],
                                ['body_params', 'array', 'No', 'Positional values for each numbered placeholder (1, 2, 3, ...) in the template body, in order. Length must exactly match the placeholder count — see GET /templates.'],
                                ['header_params', 'array', 'No', 'Positional values for the numbered placeholder(s) in the template header. Only valid when the header type is TEXT.'],
                                ['header_media_url', 'string', 'Conditional', 'Required for templates with an IMAGE, VIDEO, or DOCUMENT header — a publicly reachable URL to the media file. Omit if the template has a default sample media URL saved. Ignored for TEXT headers.'],
                                ['whatsapp_account_id', 'int', 'No', 'Which of your WhatsApp numbers to send from. Get the id from GET /whatsapp-accounts. The template must be approved on that number\'s WABA — filter templates with GET /templates?whatsapp_account_id=. If omitted, the first connected number is used.'],
                            ],
                        ],
                        [
                            'method' => 'GET',
                            'path' => '/messages/{id}',
                            'title' => 'Get Message Status',
                            'desc' => 'Check the delivery status of a sent message by its ID. Use this if send-message returns status "sent" (webhook pending) to poll for the final delivery result.',
                            'body' => null,
                            'response' => '{"success": true, "message_id": 505, "wamid": "wamid.xxx", "status": "failed", "sent": true, "delivered": false, "failed": true, "error_code": 131026, "error_message": "Re-engagement message", "meta_response": {"id": "wamid.xxx", "status": "failed", "errors": [{"code": 131026, "title": "Re-engagement message", "message": "Re-engagement message"}]}, "contact": {"id": 123, "name": "John", "phone": "919876543210"}, "timestamps": {"sent_at": "2024-03-17T10:30:00Z", "delivered_at": null, "read_at": null, "failed_at": "2024-03-17T10:30:05Z"}}',
                            'params' => [
                                ['id', 'int', 'Yes', 'Message ID returned from send-message or send-template'],
                            ],
                        ],
                    ],
                ],
                [
                    'section' => 'Contacts',
                    'endpoints' => [
                        [
                            'method' => 'GET',
                            'path' => '/contacts',
                            'title' => 'List Contacts',
                            'desc' => 'Retrieve paginated list of contacts with optional filters.',
                            'body' => null,
                            'response' => '{"current_page": 1, "data": [{"id": 1, "name": "John", "phone": "9876543210"}], "total": 100}',
                            'params' => [
                                ['phone', 'string', 'No', 'Search by phone'],
                                ['name', 'string', 'No', 'Search by name'],
                                ['tag', 'string', 'No', 'Filter by tag name'],
                                ['status', 'string', 'No', 'active, inactive, blocked'],
                                ['per_page', 'int', 'No', 'Items per page (default 50)'],
                            ],
                        ],
                        [
                            'method' => 'POST',
                            'path' => '/contacts',
                            'title' => 'Create Contact',
                            'desc' => 'Create a new contact or update existing one by phone number.',
                            'body' => '{"phone": "919876543210", "name": "Jane", "email": "jane@example.com", "tags": ["vip", "customer"], "custom_attributes": {"city": "Mumbai"}}',
                            'response' => '{"success": true, "contact": {"id": 124, "name": "Jane", "phone": "9876543210"}, "created": true}',
                            'params' => [
                                ['phone', 'string', 'Yes', 'Phone number'],
                                ['name', 'string', 'No', 'Contact name'],
                                ['email', 'string', 'No', 'Email address'],
                                ['tags', 'array', 'No', 'Tag names (auto-created)'],
                                ['custom_attributes', 'object', 'No', 'Custom key-value data'],
                            ],
                        ],
                    ],
                ],
                [
                    'section' => 'Other Endpoints',
                    'endpoints' => [
                        [
                            'method' => 'GET',
                            'path' => '/whatsapp-accounts',
                            'title' => 'List WhatsApp Numbers',
                            'desc' => 'List every WhatsApp sender number on your account. Use the id field as whatsapp_account_id on /send-message and /send-template to choose which number a message goes out from. When you have more than one connected number, always pass whatsapp_account_id explicitly — if you omit it, default_whatsapp_account_id (the first connected number by id) is used.',
                            'body' => null,
                            'response' => '{"whatsapp_accounts": [{"id": 1, "phone_number": "919876543210", "display_name": "Acme Support", "phone_number_id": "1234567890", "waba_id": "987654321", "status": "connected", "quality_rating": "GREEN", "connected_at": "2025-01-10T08:00:00Z", "is_default": true}, {"id": 2, "phone_number": "919812345678", "display_name": "Acme Sales", "phone_number_id": "2233445566", "waba_id": "112233445", "status": "connected", "quality_rating": "GREEN", "connected_at": "2025-03-02T12:00:00Z", "is_default": false}], "default_whatsapp_account_id": 1}',
                            'params' => [
                                ['status', 'string', 'No', 'Filter by status, e.g. connected'],
                            ],
                        ],
                        [
                            'method' => 'GET',
                            'path' => '/templates',
                            'title' => 'List Templates',
                            'desc' => 'Get all message templates with their status. The returned body and header text contain the template\'s literal numbered placeholders — use them to determine the body_params/header_params count and order required by Send Template Message. Each template\'s whatsapp_account_id tells you which WhatsApp number it belongs to.',
                            'body' => null,
                            'response' => '{"templates": [{"id": 1, "whatsapp_account_id": 1, "name": "order_update", "category": "utility", "language": "en", "status": "approved", "body": "Hi \u007b\u007b1\u007d\u007d, your order \u007b\u007b2\u007d\u007d has shipped and will arrive by \u007b\u007b3\u007d\u007d.", "header": null, "footer": "Reply STOP to unsubscribe", "buttons": null}]}',
                            'params' => [
                                ['whatsapp_account_id', 'int', 'No', 'Only templates for this WhatsApp number (see GET /whatsapp-accounts)'],
                                ['status', 'string', 'No', 'approved, pending, rejected'],
                                ['category', 'string', 'No', 'marketing, utility, authentication'],
                            ],
                        ],
                        [
                            'method' => 'GET',
                            'path' => '/wallet/balance',
                            'title' => 'Check Wallet Balance',
                            'desc' => 'Get current wallet balance and spending stats.',
                            'body' => null,
                            'response' => '{"balance": 1500.50, "currency": "INR", "total_recharged": 10000, "total_spent": 8499.50}',
                            'params' => [],
                        ],
                        [
                            'method' => 'GET',
                            'path' => '/ping',
                            'title' => 'Test Connection',
                            'desc' => 'Verify your API key is working.',
                            'body' => null,
                            'response' => '{"status": "ok", "timestamp": "2024-03-17T10:30:00Z"}',
                            'params' => [],
                        ],
                    ],
                ],
            ] as $section)
                <div class="mb-16">
                    <h3 class="text-xl font-bold text-white mb-6">{{ $section['section'] }}</h3>

                    @foreach($section['endpoints'] as $endpoint)
                        <div class="mb-10" id="{{ \Illuminate\Support\Str::slug($endpoint['title']) }}">
                            <div class="flex items-center gap-3 mb-3">
                                <span class="px-3 py-1 rounded-lg text-xs font-bold uppercase
                                    {{ $endpoint['method'] === 'GET' ? 'bg-green-900 text-green-300' : 'bg-blue-900 text-blue-300' }}">
                                    {{ $endpoint['method'] }}
                                </span>
                                <code class="text-lg text-yellow-300">{{ $endpoint['path'] }}</code>
                            </div>
                            <h4 class="text-xl font-semibold text-white">{{ $endpoint['title'] }}</h4>
                            <p class="text-gray-400 mt-1">{{ $endpoint['desc'] }}</p>

                            @if(!empty($endpoint['params']))
                                <div class="mt-4 overflow-x-auto">
                                    <table class="w-full text-sm">
                                        <thead>
                                            <tr class="text-left border-b border-gray-700">
                                                <th class="py-2 pr-4 text-gray-500">Parameter</th>
                                                <th class="py-2 pr-4 text-gray-500">Type</th>
                                                <th class="py-2 pr-4 text-gray-500">Required</th>
                                                <th class="py-2 text-gray-500">Description</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($endpoint['params'] as [$param, $type, $required, $desc])
                                                <tr class="border-b border-gray-800">
                                                    <td class="py-2 pr-4"><code class="text-yellow-300">{{ $param }}</code></td>
                                                    <td class="py-2 pr-4 text-purple-300">{{ $type }}</td>
                                                    <td class="py-2 pr-4 {{ $required === 'Yes' ? 'text-red-400' : 'text-gray-500' }}">{{ $required }}</td>
                                                    <td class="py-2 text-gray-400">{{ $desc }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            @if($endpoint['body'])
                                <div class="mt-4">
                                    <p class="text-xs text-gray-500 mb-1">Request Body:</p>
                                    <pre class="bg-gray-800 rounded-lg p-4 text-sm text-green-300 overflow-x-auto"><code>{{ json_encode(json_decode($endpoint['body']), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                                </div>
                            @endif

                            <div class="mt-3">
                                <p class="text-xs text-gray-500 mb-1">Response:</p>
                                <pre class="bg-gray-800 rounded-lg p-4 text-sm text-blue-300 overflow-x-auto"><code>{{ json_encode(json_decode($endpoint['response']), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        {{-- Error Codes --}}
        <div class="mb-16">
            <h2 class="text-2xl font-bold text-white mb-6 pb-2 border-b border-gray-700">Error Codes</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left border-b border-gray-700">
                            <th class="py-2 pr-4 text-gray-500">Code</th>
                            <th class="py-2 pr-4 text-gray-500">Status</th>
                            <th class="py-2 text-gray-500">Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach([
                            ['200', 'OK', 'Request successful'],
                            ['201', 'Created', 'Resource created successfully'],
                            ['401', 'Unauthorized', 'Invalid token or missing API key'],
                            ['403', 'Forbidden', 'Permission denied'],
                            ['404', 'Not Found', 'Resource not found'],
                            ['422', 'Validation Error', 'Validation failed / insufficient balance'],
                            ['429', 'Too Many Requests', 'Rate limit exceeded'],
                            ['500', 'Server Error', 'Internal server error'],
                        ] as [$code, $status, $desc])
                            <tr class="border-b border-gray-800">
                                <td class="py-2 pr-4"><code class="text-yellow-300">{{ $code }}</code></td>
                                <td class="py-2 pr-4 text-white">{{ $status }}</td>
                                <td class="py-2 text-gray-400">{{ $desc }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- CTA --}}
        <div class="bg-emerald-900 rounded-xl p-8 text-center">
            <h3 class="text-2xl font-bold text-white mb-3">Ready to Integrate?</h3>
            <p class="text-emerald-200 mb-6">Create your free account and generate API credentials in minutes.</p>
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 px-8 py-3 bg-emerald-600 text-white rounded-xl font-bold hover:bg-emerald-500">
                    Start Free Trial <i class="fas fa-arrow-right"></i>
                </a>
                <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 px-8 py-3 border border-emerald-500 text-emerald-200 rounded-xl font-semibold hover:bg-emerald-800">
                    Login
                </a>
            </div>
        </div>
    </div>
</div>
@endsection