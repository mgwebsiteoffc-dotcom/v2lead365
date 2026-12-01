<x-super-admin-layout>
    <x-slot:title>New Plan</x-slot:title>

    <a href="{{ route('super.plans.index') }}" class="inline-block text-sm text-gray-400 hover:text-white mb-4">← Back</a>
    <h2 class="text-xl font-bold text-white mb-6">New Plan</h2>

    @include('super-admin.plans._form')
</x-super-admin-layout>
