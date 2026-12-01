<x-super-admin-layout>
    <x-slot:title>Edit Plan</x-slot:title>

    <a href="{{ route('super.plans.index') }}" class="inline-block text-sm text-gray-400 hover:text-white mb-4">← Back</a>
    <h2 class="text-xl font-bold text-white mb-1">Edit Plan: {{ $plan->name }}</h2>
    <p class="text-sm text-gray-400 mb-6">{{ $orgCount }} organization(s) currently on this plan. Changes apply to them immediately.</p>

    @include('super-admin.plans._form')
</x-super-admin-layout>
