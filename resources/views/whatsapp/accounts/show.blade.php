@extends('layouts.app')
@section('title', 'WhatsApp Account')
@section('page-title')
    <a href="{{ route('whatsapp.accounts.index') }}" class="text-gray-400 hover:text-gray-600"><i class="fas fa-arrow-left mr-2"></i></a>
    {{ $account->display_name ?? $account->phone_number }}
@endsection

@section('content')
<div class="space-y-6">
    {{-- Account Info --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-lg shadow p-6">
            <h3 class="text-base font-semibold mb-3 text-gray-800">Account Details</h3>
            <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                    <span class="text-gray-500">Phone Number:</span>
                    <span class="ml-2 font-medium">+{{ $account->phone_number }}</span>
                </div>
                <div>
                    <span class="text-gray-500">Status:</span>
                    <span class="ml-2 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium
                        {{ $account->status === 'connected' ? 'bg-green-100 text-green-700' : ($account->status === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') }}">
                        {{ ucfirst($account->status) }}
                    </span>
                </div>
                <div>
                    <span class="text-gray-500">Display Name:</span>
                    <span class="ml-2 font-medium">{{ $account->display_name ?? 'N/A' }}</span>
                </div>
                <div>
                    <span class="text-gray-500">Quality Rating:</span>
                    <span class="ml-2 inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium
                        {{ $account->quality_rating === 'GREEN' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                        {{ $account->quality_rating }}
                    </span>
                </div>
                <div>
                    <span class="text-gray-500">Phone Number ID:</span>
                    <span class="ml-2 font-mono text-xs">{{ $account->phone_number_id }}</span>
                </div>
                <div>
                    <span class="text-gray-500">WABA ID:</span>
                    <span class="ml-2 font-mono text-xs">{{ $account->waba_id }}</span>
                </div>
                <div>
                    <span class="text-gray-500">Connected:</span>
                    <span class="ml-2 font-medium">{{ $account->connected_at?->format('M d, Y h:i A') ?? 'N/A' }}</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-base font-semibold mb-3 text-gray-800">Stats</h3>
            <div class="space-y-3">
                @foreach([
                    ['Total Messages', $stats['total_messages'], 'fas fa-comments', 'blue'],
                    ['Messages Today', $stats['messages_today'], 'fas fa-comment', 'green'],
                    ['Open Conversations', $stats['conversations'], 'fas fa-inbox', 'yellow'],
                    ['Approved Templates', $stats['approved_templates'] . '/' . $stats['templates'], 'fas fa-file-alt', 'purple'],
                ] as [$label, $value, $icon, $color])
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded">
                        <div class="flex items-center gap-2">
                            <i class="{{ $icon }} text-{{ $color }}-500"></i>
                            <span class="text-sm text-gray-600">{{ $label }}</span>
                        </div>
                        <span class="font-semibold">{{ $value }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
{{-- Test Message --}}

@if($account->status === 'connected')
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-base font-semibold mb-3 text-gray-800">Send Test Message</h3>

        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
            <p class="text-sm text-yellow-800">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                <strong>Important:</strong> During testing with Meta's test number, you can only send messages to phone numbers that are added to your test recipients list in
                <a href="https://developers.facebook.com/apps/{{ config('whatify.whatsapp.app_id') }}/whatsapp-business/wa-dev-console/" target="_blank" class="underline font-semibold">Meta App Dashboard → WhatsApp → API Setup</a>.
            </p>
            <p class="text-xs text-yellow-700 mt-2">
                For production numbers (your own verified business number), you can send to any WhatsApp user who has opted in.
            </p>
        </div>

        <form method="POST" action="{{ route('whatsapp.accounts.testMessage', $account) }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Recipient Phone Number</label>
                    <input type="text" name="phone" placeholder="919876543210" required
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 px-3 py-2 border text-sm">
                    <p class="text-xs text-gray-500 mt-1">With country code, no + sign</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Message</label>
                    <input type="text" name="message" placeholder="Hello! This is a test message." required value="Hello from Whatify! This is a test message."
                           class="w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 px-3 py-2 border text-sm">
                </div>
            </div>
            <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 text-sm font-medium">
                <i class="fas fa-paper-plane mr-1"></i> Send Test Message
            </button>
        </form>

        @if(session('error'))
            <div class="mt-4 bg-red-50 border border-red-200 rounded-lg p-4">
                <p class="text-sm text-red-700"><i class="fas fa-times-circle mr-1"></i> {{ session('error') }}</p>
                @if(str_contains(session('error') ?? '', '133010'))
                    <div class="mt-2 text-xs text-red-600">
                        <p class="font-semibold">Error 133010: The recipient phone number is not registered as a test number.</p>
                        <p class="mt-1">To fix this:</p>
                        <ol class="list-decimal list-inside mt-1 space-y-0.5">
                            <li>Go to Meta App Dashboard → WhatsApp → API Setup</li>
                            <li>Under "To" section, click "Manage phone number list"</li>
                            <li>Add the recipient's WhatsApp number</li>
                            <li>Verify with the OTP sent to that number</li>
                            <li>Try sending again</li>
                        </ol>
                    </div>
                @endif
            </div>
        @endif
    </div>
@endif

    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-base font-semibold mb-3 text-gray-800">Inbound Webhook (Panel Messages)</h3>
        <p class="text-sm text-gray-500 mb-4">
            Register your endpoint to receive every incoming panel message via webhook.
            Deliveries are queued with a short delay to protect server stability.
        </p>

        <form method="POST" action="{{ route('whatsapp.accounts.webhook.update', $account) }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Webhook URL</label>
                <input type="url" name="webhook_url"
                       value="{{ old('webhook_url', $account->webhook_url) }}"
                       placeholder="https://your-domain.com/whatify/webhook"
                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 px-3 py-2 border text-sm">
            </div>

            @php($webhookEnabled = (bool) data_get($account->settings, 'inbound_webhook_enabled', false))

            <div class="flex items-center gap-3">
                <input type="hidden" name="webhook_enabled" value="0">
                <input id="webhook_enabled" type="checkbox" name="webhook_enabled" value="1"
                       {{ old('webhook_enabled', $webhookEnabled ? '1' : '0') == '1' ? 'checked' : '' }}
                       class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                <label for="webhook_enabled" class="text-sm text-gray-700">
                    Active (send all incoming panel messages to this endpoint)
                </label>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs bg-gray-50 border border-gray-200 rounded-md p-3">
                <div>
                    <span class="text-gray-500">Event:</span>
                    <code class="ml-1 bg-white px-1.5 py-0.5 rounded border">message.incoming</code>
                </div>
                <div>
                    <span class="text-gray-500">Signature Header:</span>
                    <code class="ml-1 bg-white px-1.5 py-0.5 rounded border">X-Whatify-Signature</code>
                </div>
                <div>
                    <span class="text-gray-500">Account Header:</span>
                    <code class="ml-1 bg-white px-1.5 py-0.5 rounded border">X-Whatify-Account-Id</code>
                </div>
                <div>
                    <span class="text-gray-500">Retry:</span>
                    <span class="ml-1">Automatic retries on non-2xx responses</span>
                </div>
            </div>

            <div class="flex gap-3 flex-wrap">
                <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-md hover:bg-emerald-700 text-sm font-medium">
                    <i class="fas fa-save mr-1"></i> Save Webhook
                </button>

                <button type="submit"
                        formaction="{{ route('whatsapp.accounts.webhook.test', $account) }}"
                        class="px-4 py-2 border border-gray-300 rounded-md text-sm hover:bg-gray-50">
                    <i class="fas fa-vial mr-1"></i> Test Webhook
                </button>
            </div>
        </form>
    </div>

    {{-- Actions --}}
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-base font-semibold mb-3 text-gray-800">Actions</h3>

        @if($account->status === 'pending')
            <div class="mb-4 rounded-md bg-amber-50 border border-amber-200 p-3 text-sm text-amber-800">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                This number is stuck in <strong>pending</strong> — it's either not registered for sending (error 133010 "Account not registered" when you try to send) or Meta hasn't confirmed the webhook subscription (on-behalf-of permission) yet, so it won't fully send or receive messages. This is usually a brief gap right after Embedded Signup. Try
                <strong>Retry Registration &amp; Subscription</strong> below; if it keeps failing, reconnect the number and make sure you complete every step of the popup, including the final "Grant Permission" screen.
            </div>
        @endif

        <div class="flex gap-3 flex-wrap">
            <form method="POST" action="{{ route('whatsapp.accounts.resubscribe', $account) }}">
                @csrf
                <button type="submit" class="px-4 py-2 border border-amber-300 text-amber-700 rounded-md text-sm hover:bg-amber-50">
                    <i class="fas fa-redo mr-1"></i> Retry Registration &amp; Subscription
                </button>
            </form>

            <form method="POST" action="{{ route('whatsapp.accounts.syncTemplates', $account) }}">
                @csrf
                <button type="submit" class="px-4 py-2 border border-gray-300 rounded-md text-sm hover:bg-gray-50">
                    <i class="fas fa-sync mr-1"></i> Sync Templates
                </button>
            </form>

            <a href="{{ route('whatsapp.templates.create') }}" class="px-4 py-2 border border-gray-300 rounded-md text-sm hover:bg-gray-50">
                <i class="fas fa-plus mr-1"></i> Create Template
            </a>

            @if($account->status === 'connected')
                <form method="POST" action="{{ route('whatsapp.accounts.disconnect', $account) }}"
                      onsubmit="return confirm('Are you sure you want to disconnect this number?')">
                    @csrf
                    <button type="submit" class="px-4 py-2 border border-red-300 text-red-600 rounded-md text-sm hover:bg-red-50">
                        <i class="fas fa-unlink mr-1"></i> Disconnect
                    </button>
                </form>
            @else
                <a href="{{ route('whatsapp.accounts.embeddedSignup') }}"
                   class="px-4 py-2 border border-emerald-300 text-emerald-600 rounded-md text-sm hover:bg-emerald-50">
                    <i class="fas fa-link mr-1"></i> Reconnect
                </a>
            @endif

            <form method="POST" action="{{ route('whatsapp.accounts.destroy', $account) }}"
                  onsubmit="return confirm('Delete this account permanently? This will also remove all inbox messages, templates, and flows linked to this number. This cannot be undone.')">
                @csrf @method('DELETE')
                <button type="submit" class="px-4 py-2 border border-red-300 text-red-600 rounded-md text-sm hover:bg-red-50">
                    <i class="fas fa-trash mr-1"></i> Delete
                </button>
            </form>
        </div>
    </div>
</div>
@endsection