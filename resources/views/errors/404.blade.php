<x-guest-layout>
    <x-slot:title>Not Found</x-slot:title>

    <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100 text-center">
        <div class="text-6xl mb-4"><x-icon name="search" class="h-10 w-10" /></div>
        <h2 class="text-2xl font-bold text-gray-800 mb-2">Page Not Found</h2>
        <p class="text-gray-500 mb-6">The page you're looking for doesn't exist or has been moved.</p>
        <a href="{{ url('/') }}" class="btn-primary">← Go Home</a>
    </div>
</x-guest-layout>