<x-guest-layout>
    <x-slot:title>All Set!</x-slot:title>

    <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100">
        <!-- Progress -->
        <div class="flex items-center justify-center gap-2 mb-8">
            <div class="w-8 h-8 bg-green-500 text-white rounded-full flex items-center justify-center text-sm font-bold"><x-icon name="check" class="h-4 w-4" /></div>
            <div class="w-12 h-1 bg-green-500 rounded"></div>
            <div class="w-8 h-8 bg-green-500 text-white rounded-full flex items-center justify-center text-sm font-bold"><x-icon name="check" class="h-4 w-4" /></div>
        </div>

        <div class="text-center mb-8">
            <div class="text-5xl mb-4"></div>
            <h2 class="text-2xl font-bold text-gray-800">You're All Set!</h2>
            <p class="text-gray-500 mt-1">Your CRM is ready to capture leads</p>
        </div>

        <!-- What's ready -->
        <div class="bg-gray-50 rounded-xl p-5 mb-6 space-y-3">
            <h3 class="font-semibold text-gray-700 text-sm">Here's what we set up for you:</h3>
            <div class="flex items-center gap-3 text-sm text-gray-600">
                <span class="text-green-500"><x-icon name="check" class="h-4 w-4" /></span>
                <span>Pipeline customized for <strong>{{ config('leadflow.industries.' . $organization->industry, 'your business') }}</strong></span>
            </div>
            <div class="flex items-center gap-3 text-sm text-gray-600">
                <span class="text-green-500"><x-icon name="check" class="h-4 w-4" /></span>
                <span>{{ $organization->pipelineStages->count() }} pipeline stages created</span>
            </div>
            <div class="flex items-center gap-3 text-sm text-gray-600">
                <span class="text-green-500"><x-icon name="check" class="h-4 w-4" /></span>
                <span>Lead forms & widgets ready to use</span>
            </div>
            <div class="flex items-center gap-3 text-sm text-gray-600">
                <span class="text-green-500"><x-icon name="check" class="h-4 w-4" /></span>
                <span>Dashboard with analytics</span>
            </div>
        </div>

        <!-- Quick Start Tips -->
        <div class="bg-blue-50 rounded-xl p-5 mb-6">
            <h3 class="font-semibold text-blue-700 text-sm mb-2">Quick Start:</h3>
            <ol class="text-sm text-blue-600 space-y-1 list-decimal list-inside">
                <li>Add your first lead manually or import from Excel</li>
                <li>Create a popup widget for your website</li>
                <li>Share a lead form link on WhatsApp</li>
            </ol>
        </div>

        <!-- Go to Dashboard -->
        <form method="POST" action="{{ route('onboarding.finish') }}">
            @csrf
            <button type="submit"
                    class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl transition-colors duration-200 flex items-center justify-center gap-2">
                Go to Dashboard
            </button>
        </form>
    </div>
</x-guest-layout>