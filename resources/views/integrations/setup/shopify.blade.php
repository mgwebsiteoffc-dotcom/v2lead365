@extends('layouts.app')
@section('title', 'Connect Shopify')
@section('page-title')
    <a href="{{ route('integrations.index') }}" class="text-gray-400 hover:text-gray-600"><i class="fas fa-arrow-left mr-2"></i></a>
    Connect Shopify Store
@endsection

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    {{-- OAuth Connect (Primary Method) --}}
    <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
        <div class="bg-gradient-to-r from-[#96BF48] to-[#7AB55C] p-6 text-white">
            <div class="flex items-center gap-4">
                <div class="h-14 w-14 rounded-xl bg-white/20 flex items-center justify-center">
                    <i class="fab fa-shopify text-3xl"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold">Connect Your Shopify Store</h2>
                    <p class="text-green-100 text-sm">One-click OAuth connection — no API keys needed</p>
                </div>
            </div>
        </div>

        <div class="p-8">
            @if(!config('services.shopify.client_id'))
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                    <p class="text-sm text-yellow-800">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        Shopify integration is not configured yet. Please ask your admin to set up Shopify App credentials in
                        <strong>Admin → Settings → Shopify</strong>.
                    </p>
                </div>
            @else
                <form method="POST" action="{{ route('integrations.shopify.auth') }}" class="space-y-6">
                    @csrf

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Your Shopify Store URL *</label>
                        <div class="flex">
                            <input type="text" name="shop_domain" required
                                   value="{{ old('shop_domain') }}"
                                   placeholder="your-store"
                                   class="flex-1 rounded-l-lg border-gray-300 border-r-0 text-sm px-4 py-3 border focus:border-green-500 focus:ring-green-500">
                            <span class="inline-flex items-center px-4 bg-gray-100 border border-l-0 border-gray-300 rounded-r-lg text-sm text-gray-500">
                                .myshopify.com
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Enter just your store name or full URL (e.g., my-store or my-store.myshopify.com)</p>
                    </div>

                    <div class="bg-gray-50 rounded-xl p-4">
                        <p class="text-sm font-medium text-gray-700 mb-3">This will grant Whatify access to:</p>
                        <div class="grid grid-cols-2 gap-2">
                            <div class="flex items-center gap-2 text-sm text-gray-600">
                                <i class="fas fa-check-circle text-green-500 text-xs"></i> Read Orders
                            </div>
                            <div class="flex items-center gap-2 text-sm text-gray-600">
                                <i class="fas fa-check-circle text-green-500 text-xs"></i> Read Customers
                            </div>
                            <div class="flex items-center gap-2 text-sm text-gray-600">
                                <i class="fas fa-check-circle text-green-500 text-xs"></i> Read Checkouts
                            </div>
                            <div class="flex items-center gap-2 text-sm text-gray-600">
                                <i class="fas fa-check-circle text-green-500 text-xs"></i> Read Products
                            </div>
                            <div class="flex items-center gap-2 text-sm text-gray-600">
                                <i class="fas fa-check-circle text-green-500 text-xs"></i> Manage Webhooks
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full px-6 py-4 bg-[#96BF48] text-white rounded-xl font-bold text-lg hover:bg-[#7AB55C] transition-colors shadow-lg">
                        <i class="fab fa-shopify mr-2 text-xl"></i>
                        Connect Shopify Store
                    </button>

                    <p class="text-center text-xs text-gray-500">
                        You'll be redirected to Shopify to authorize the connection. You can revoke access anytime.
                    </p>
                </form>
            @endif
        </div>
    </div>

    {{-- What You Get --}}
    <div class="bg-white rounded-xl shadow p-6">
        <h3 class="text-base font-semibold mb-3 text-gray-800">What You Can Automate</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach([
                ['fas fa-check-circle text-green-500', 'Order Confirmations', 'Auto-send WhatsApp message when order is placed'],
                ['fas fa-truck text-blue-500', 'Shipping Updates', 'Notify customers when order ships with tracking link'],
                ['fas fa-shopping-cart text-orange-500', 'Abandoned Cart', 'Recover lost sales with cart reminder messages'],
                ['fas fa-money-bill text-yellow-500', 'COD Verification', 'Verify cash-on-delivery orders before shipping'],
                ['fas fa-users text-purple-500', 'Customer Sync', 'Auto-import Shopify customers as WhatsApp contacts'],
                ['fas fa-star text-pink-500', 'Review Requests', 'Ask for reviews after order delivery'],
            ] as [$icon, $title, $desc])
                <div class="flex items-start gap-3 p-3 rounded-lg border hover:bg-gray-50">
                    <i class="{{ $icon }} mt-0.5"></i>
                    <div>
                        <p class="text-sm font-medium text-gray-900">{{ $title }}</p>
                        <p class="text-xs text-gray-500">{{ $desc }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- How It Works --}}
    <div class="bg-white rounded-xl shadow p-6">
        <h3 class="text-base font-semibold mb-3 text-gray-800">How It Works</h3>
        <div class="space-y-4">
            @foreach([
                ['1', 'Connect', 'Enter your Shopify store URL and authorize Whatify'],
                ['2', 'Auto-Setup', 'We automatically register webhooks for orders, carts and customers'],
                ['3', 'Create Automations', 'Set up WhatsApp message flows for order events'],
                ['4', 'Messages Sent', 'Customers get WhatsApp notifications automatically'],
            ] as [$num, $title, $desc])
                <div class="flex items-start gap-4">
                    <div class="h-8 w-8 rounded-full bg-emerald-100 flex items-center justify-center text-sm font-bold text-emerald-700 flex-shrink-0">
                        {{ $num }}
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-900">{{ $title }}</p>
                        <p class="text-xs text-gray-500">{{ $desc }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection