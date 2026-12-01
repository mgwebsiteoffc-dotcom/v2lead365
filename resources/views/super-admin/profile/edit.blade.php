<x-super-admin-layout>
    <x-slot:title>My Profile</x-slot:title>

    @php
        $input = 'w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white focus:outline-none focus:border-red-500';
    @endphp

    <div class="max-w-2xl space-y-6">
        <form method="POST" action="{{ route('super.profile.update') }}" class="bg-gray-800 border border-gray-700 rounded-xl p-6 space-y-4">
            @csrf @method('PUT')
            <h2 class="text-lg font-semibold text-white">Profile &amp; Email</h2>

            <div>
                <label class="block text-sm text-gray-400 mb-1">Name</label>
                <input type="text" name="name" value="{{ old('name', $admin->name) }}" required class="{{ $input }}">
            </div>
            <div>
                <label class="block text-sm text-gray-400 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $admin->email) }}" required class="{{ $input }}">
            </div>
            <div>
                <label class="block text-sm text-gray-400 mb-1">Current password <span class="text-gray-500">(required to confirm changes)</span></label>
                <input type="password" name="current_password" required autocomplete="current-password" class="{{ $input }}">
            </div>

            <button class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg">Save profile</button>
        </form>

        <form method="POST" action="{{ route('super.profile.password') }}" class="bg-gray-800 border border-gray-700 rounded-xl p-6 space-y-4">
            @csrf @method('PUT')
            <h2 class="text-lg font-semibold text-white">Change Password</h2>

            <div>
                <label class="block text-sm text-gray-400 mb-1">Current password</label>
                <input type="password" name="current_password" required autocomplete="current-password" class="{{ $input }}">
            </div>
            <div>
                <label class="block text-sm text-gray-400 mb-1">New password</label>
                <input type="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $input }}">
            </div>
            <div>
                <label class="block text-sm text-gray-400 mb-1">Confirm new password</label>
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="{{ $input }}">
            </div>

            <button class="bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2 rounded-lg">Update password</button>
        </form>
    </div>
</x-super-admin-layout>
