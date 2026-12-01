<x-super-admin-layout>
    <x-slot:title>Edit Signup Automation</x-slot:title>

    <a href="{{ route('super.signup-automations.index') }}" class="inline-block text-sm text-gray-400 hover:text-white mb-4">← Back</a>
    <h2 class="text-xl font-bold text-white mb-6">Edit: {{ $automation->name }}</h2>

    @include('super-admin.signup-automations._form')
</x-super-admin-layout>
