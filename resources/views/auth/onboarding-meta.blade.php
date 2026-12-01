<x-guest-layout>
    <x-slot:title>Connect Meta</x-slot:title>

    <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100">
        <div class="flex items-center justify-center gap-2 mb-8">
            <div class="w-8 h-8 bg-green-500 text-white rounded-full flex items-center justify-center text-sm font-bold">1</div>
            <div class="w-12 h-1 bg-blue-600 rounded"></div>
            <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center text-sm font-bold">2</div>
            <div class="w-12 h-1 bg-gray-200 rounded"></div>
            <div class="w-8 h-8 bg-gray-200 text-gray-400 rounded-full flex items-center justify-center text-sm font-bold">3</div>
        </div>

        <div class="text-center mb-8">
            <h2 class="text-2xl font-bold text-gray-800">Connect Meta Ads</h2>
            <p class="text-gray-500 mt-1">Auto-sync your Facebook and Instagram leads</p>
        </div>

        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-blue-50 rounded-full mb-4">
                <svg class="w-10 h-10 text-blue-600" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                </svg>
            </div>
        </div>

        <div class="mb-6 space-y-3">
            <div class="flex items-center gap-3 text-sm text-gray-600">
                <span class="text-green-500">+</span>
                <span>Auto-sync leads from Facebook and Instagram ads</span>
            </div>
            <div class="flex items-center gap-3 text-sm text-gray-600">
                <span class="text-green-500">+</span>
                <span>Real-time notifications when a new lead arrives</span>
            </div>
            <div class="flex items-center gap-3 text-sm text-gray-600">
                <span class="text-green-500">+</span>
                <span>Auto-tag leads by campaign name</span>
            </div>
            <div class="flex items-center gap-3 text-sm text-gray-600">
                <span class="text-green-500">+</span>
                <span>No more downloading CSV files</span>
            </div>
        </div>

        <div class="w-full py-3 px-4 bg-blue-100 text-blue-700 font-semibold rounded-xl text-center mb-3">
            Meta integration setup coming soon
        </div>

        <form method="POST" action="{{ route('onboarding.skip-meta', [], false) }}">
            @csrf
            <button type="submit"
                    class="w-full py-3 px-4 bg-gray-100 hover:bg-gray-200 text-gray-600 font-medium rounded-xl transition-colors duration-200">
                Skip for now
            </button>
        </form>

        <p class="mt-4 text-center text-xs text-gray-400">
            You can connect Meta later from Settings once the integration route is added.
        </p>
    </div>
</x-guest-layout>
