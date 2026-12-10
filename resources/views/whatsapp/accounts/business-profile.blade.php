@extends('layouts.app')
@section('title', 'Update WhatsApp Business Profile')
@section('page-title')
    <a href="{{ route('whatsapp.accounts.show', $account) }}" class="text-gray-400 hover:text-gray-600"><i class="fas fa-arrow-left mr-2"></i></a>
    Update WhatsApp Business Profile
@endsection

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-base font-semibold text-gray-900">Profile For +{{ $account->phone_number }}</h3>
        <p class="text-sm text-gray-500 mt-1">Update public WhatsApp Business profile details shown to customers.</p>
    </div>

    <form method="POST" action="{{ route('whatsapp.accounts.businessProfile.update', $account) }}" class="bg-white rounded-lg shadow p-6 space-y-5">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Display Name (Panel)</label>
                <input type="text" name="display_name" value="{{ old('display_name', $account->display_name) }}"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm" placeholder="Your Brand Name">
                <p class="text-xs text-gray-500 mt-1">This updates Whatify panel name. Meta verified name may require separate review.</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">About</label>
                <input type="text" name="about" maxlength="139" value="{{ old('about', $businessProfile['about'] ?? '') }}"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm" placeholder="Open 9AM to 6PM">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Email</label>
                <input type="email" name="email" value="{{ old('email', $businessProfile['email'] ?? '') }}"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm" placeholder="support@yourdomain.com">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Business Category / Vertical</label>
                <input type="text" name="vertical" value="{{ old('vertical', $businessProfile['vertical'] ?? '') }}"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm" placeholder="OTHER">
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700">Address</label>
                <input type="text" name="address" value="{{ old('address', $businessProfile['address'] ?? '') }}"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm" placeholder="Full business address">
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700">About Business (Description)</label>
                <textarea name="description" rows="3"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm"
                    placeholder="Tell customers about your business">{{ old('description', $businessProfile['description'] ?? '') }}</textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Website</label>
                <input type="url" name="website" value="{{ old('website', ($businessProfile['websites'][0] ?? '')) }}"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm" placeholder="https://example.com">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Second Website (Optional)</label>
                <input type="url" name="website_secondary" value="{{ old('website_secondary', ($businessProfile['websites'][1] ?? '')) }}"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm" placeholder="https://example.org">
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700">Logo URL</label>
                <input type="url" name="logo_url" value="{{ old('logo_url', $businessProfile['profile_picture_url'] ?? '') }}"
                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm" placeholder="https://cdn.example.com/logo.png">
                <p class="text-xs text-gray-500 mt-1">Provide a public HTTPS image URL for WhatsApp profile picture.</p>
            </div>
        </div>

        @if(!empty($businessProfile['profile_picture_url']))
            <div class="rounded-lg border border-gray-200 p-4">
                <p class="text-xs text-gray-500 mb-2">Current profile image</p>
                <img src="{{ $businessProfile['profile_picture_url'] }}" alt="WhatsApp profile" class="h-20 w-20 rounded-full object-cover border border-gray-200">
            </div>
        @endif

        <div class="flex items-center gap-3">
            <button type="submit" class="px-5 py-2.5 bg-emerald-600 text-white rounded-md text-sm font-medium hover:bg-emerald-700">
                <i class="fas fa-save mr-1"></i> Update Profile
            </button>
            <a href="{{ route('whatsapp.accounts.show', $account) }}" class="px-5 py-2.5 border border-gray-300 rounded-md text-sm hover:bg-gray-50">Cancel</a>
        </div>
    </form>
</div>
@endsection
