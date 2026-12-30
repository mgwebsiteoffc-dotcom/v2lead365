<x-super-admin-layout>
    <x-slot:title>Edit {{ $addon->name }}</x-slot:title>

    <a href="{{ route('super.addons.index') }}" class="inline-block text-sm text-gray-400 hover:text-white mb-4">← Back to add-ons</a>
    <h2 class="text-xl font-bold text-white mb-6">Edit add-on</h2>

    @include('super-admin.addons._form')
</x-super-admin-layout>
