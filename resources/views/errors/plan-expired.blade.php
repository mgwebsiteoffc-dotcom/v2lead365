<x-guest-layout>
    <x-slot:title>Plan Expired</x-slot:title>

    <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100 text-center">
        <div class="text-6xl mb-4"><x-icon name="lock" class="h-10 w-10" /></div>
        <h2 class="text-2xl font-bold text-gray-800 mb-2">Plan Expired</h2>
        <p class="text-gray-500 mb-6">
            {{ auth()->user()->organization?->name ?? 'Your organization' }}'s plan has expired, so access is locked.
            Please ask your admin to renew the plan to continue using Lead365.
        </p>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-primary">Log out / Switch account</button>
        </form>
    </div>
</x-guest-layout>
