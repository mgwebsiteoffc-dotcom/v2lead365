<x-guest-layout>
    <x-slot:title>Server Error</x-slot:title>

    <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100 text-center">
        <div class="text-6xl mb-4"><x-icon name="alert-triangle" class="h-10 w-10" /></div>
        <h2 class="text-2xl font-bold text-gray-800 mb-2">Something Went Wrong</h2>
        <p class="text-gray-500 mb-6">We're working on fixing this. Please try again later.</p>
        <a href="{{ url('/') }}" class="btn-primary">← Go Home</a>
    </div>
</x-guest-layout>