<x-guest-layout>
    <x-slot:title>Forbidden</x-slot:title>

    <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100 text-center">
        <div class="text-6xl mb-4"><x-icon name="ban" class="h-10 w-10" /></div>
        <h2 class="text-2xl font-bold text-gray-800 mb-2">Access Denied</h2>
        <p class="text-gray-500 mb-6">You don't have permission to access this page.</p>
        <a href="{{ route('dashboard') }}" class="btn-primary">← Go to Dashboard</a>
    </div>
</x-guest-layout>