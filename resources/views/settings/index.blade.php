<x-app-layout>
    <x-slot:title>Settings</x-slot:title>

    <div class="max-w-3xl mx-auto">
        @php
            $canManageOrganization = auth()->user()->isManager();
        @endphp

        <div class="mb-6">
            <h2 class="text-xl font-bold text-gray-800">⚙️ Settings</h2>
            <p class="text-gray-500 text-sm">Manage your account and business settings</p>
        </div>

        <!-- Settings Navigation -->
        <div class="flex gap-2 mb-6 overflow-x-auto">
            @foreach([
                'settings.index' => '👤 Profile',
            ] as $route => $label)
                <a href="{{ route($route) }}"
                   class="px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors
                          {{ request()->routeIs($route) ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200' }}">
                    {{ $label }}
                </a>
            @endforeach

            @if($isAdmin)
                @foreach([
                    'settings.team' => '👥 Team',
                    'settings.billing' => '💳 Billing',
                ] as $route => $label)
                    <a href="{{ route($route) }}"
                       class="px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors
                              {{ request()->routeIs($route) ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200' }}">
                        {{ $label }}
                    </a>
                @endforeach
            @endif
        </div>

        <!-- Business Profile -->
        @if($canManageOrganization)
            <div class="card p-6 mb-6">
                <h3 class="font-semibold text-gray-800 mb-4">🏢 Business Profile</h3>
                <form method="POST" action="{{ route('settings.update-business') }}">
                    @csrf @method('PUT')

                <div class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Business Name</label>
                            <input type="text" name="name" value="{{ $organization->name }}" class="input-field" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Industry</label>
                            <select name="industry" class="input-field">
                                @foreach($industries as $key => $label)
                                    <option value="{{ $key }}" {{ $organization->industry === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                            <input type="tel" name="phone" value="{{ $organization->phone }}" class="input-field">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" name="email" value="{{ $organization->email }}" class="input-field">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Website</label>
                        <input type="url" name="website" value="{{ $organization->website }}" class="input-field" placeholder="https://yourwebsite.com">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">City</label>
                            <input type="text" name="city" value="{{ $organization->city }}" class="input-field">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">State</label>
                            <input type="text" name="state" value="{{ $organization->state }}" class="input-field">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">GSTIN</label>
                            <input type="text" name="gstin" value="{{ $organization->gstin }}" class="input-field" placeholder="22XXXXX1234X1XX">
                        </div>
                    </div>
                </div>

                    <div class="mt-4 pt-4 border-t">
                        <button type="submit" class="btn-primary btn-sm">Save Changes</button>
                    </div>
                </form>
            </div>
        @endif

        <!-- Personal Profile -->
        <div class="card p-6 mb-6">
            <h3 class="font-semibold text-gray-800 mb-4">👤 Personal Profile</h3>
            <form method="POST" action="{{ route('settings.update-profile') }}" enctype="multipart/form-data">
                @csrf @method('PUT')

                <div class="flex items-center gap-4 mb-4">
                    <img src="{{ $user->avatar_url }}" class="w-16 h-16 rounded-full object-cover border-2 border-gray-200" alt="">
                    <div>
                        <input type="file" name="avatar" accept="image/*" class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        <p class="text-xs text-gray-400 mt-1">JPG, PNG. Max 2MB.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                        <input type="text" name="name" value="{{ $user->name }}" class="input-field" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" value="{{ $user->email }}" class="input-field">
                    </div>
                </div>

                <div class="mt-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                    <input type="text" value="{{ $user->phone }}" class="input-field bg-gray-50" disabled>
                    <p class="text-xs text-gray-400 mt-1">Phone number cannot be changed (used for login)</p>
                </div>

                <div class="mt-4 pt-4 border-t">
                    <button type="submit" class="btn-primary btn-sm">Update Profile</button>
                </div>
            </form>
        </div>

        <!-- Password -->
        <div class="card p-6 mb-6">
            <h3 class="font-semibold text-gray-800 mb-4">🔒 Password</h3>
            <form method="POST" action="{{ route('settings.update-password') }}">
                @csrf @method('PUT')

                <div class="space-y-4 max-w-md">
                    @if($user->password)
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                            <input type="password" name="current_password" class="input-field" required>
                            @error('current_password') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                        <input type="password" name="password" class="input-field" required minlength="8">
                        @error('password') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                        <input type="password" name="password_confirmation" class="input-field" required>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t">
                    <button type="submit" class="btn-primary btn-sm">{{ $user->password ? 'Update' : 'Set' }} Password</button>
                </div>
            </form>
        </div>

        <!-- Notification Preferences -->
        <div class="card p-6 mb-6">
            <h3 class="font-semibold text-gray-800 mb-4">🔔 Notification Preferences</h3>
            <form method="POST" action="{{ route('settings.update-notifications') }}">
                @csrf @method('PUT')

                @php $prefs = $user->notification_preferences ?? []; @endphp

                <div class="space-y-3">
                    <label class="flex items-center justify-between p-3 bg-gray-50 rounded-lg cursor-pointer hover:bg-gray-100">
                        <div>
                            <p class="text-sm font-medium text-gray-700">📥 New Lead Notifications</p>
                            <p class="text-xs text-gray-400">Get notified when a new lead is captured</p>
                        </div>
                        <input type="checkbox" name="notify_new_lead" value="1"
                               {{ ($prefs['new_lead'] ?? true) ? 'checked' : '' }}
                               class="rounded text-blue-600 w-5 h-5">
                    </label>

                    <label class="flex items-center justify-between p-3 bg-gray-50 rounded-lg cursor-pointer hover:bg-gray-100">
                        <div>
                            <p class="text-sm font-medium text-gray-700">📅 Follow-up Reminders</p>
                            <p class="text-xs text-gray-400">Reminders for scheduled follow-ups</p>
                        </div>
                        <input type="checkbox" name="notify_follow_up" value="1"
                               {{ ($prefs['follow_up'] ?? true) ? 'checked' : '' }}
                               class="rounded text-blue-600 w-5 h-5">
                    </label>

                    <label class="flex items-center justify-between p-3 bg-gray-50 rounded-lg cursor-pointer hover:bg-gray-100">
                        <div>
                            <p class="text-sm font-medium text-gray-700">👤 Lead Assignment</p>
                            <p class="text-xs text-gray-400">When a lead is assigned to you</p>
                        </div>
                        <input type="checkbox" name="notify_lead_assigned" value="1"
                               {{ ($prefs['lead_assigned'] ?? true) ? 'checked' : '' }}
                               class="rounded text-blue-600 w-5 h-5">
                    </label>

                    <label class="flex items-center justify-between p-3 bg-gray-50 rounded-lg cursor-pointer hover:bg-gray-100">
                        <div>
                            <p class="text-sm font-medium text-gray-700">📧 Email Notifications</p>
                            <p class="text-xs text-gray-400">Also receive notifications via email</p>
                        </div>
                        <input type="checkbox" name="notify_email" value="1"
                               {{ ($prefs['email_notifications'] ?? false) ? 'checked' : '' }}
                               class="rounded text-blue-600 w-5 h-5">
                    </label>
                </div>

                <div class="mt-4 pt-4 border-t">
                    <button type="submit" class="btn-primary btn-sm">Save Preferences</button>
                </div>
            </form>
        </div>

        <!-- Danger Zone -->
        @if($canManageOrganization)
            <div class="card p-6 border-red-200">
                <h3 class="font-semibold text-red-600 mb-2">⚠️ Danger Zone</h3>
                <p class="text-sm text-gray-500 mb-4">Once you delete your account, there is no going back. All your data will be permanently deleted.</p>

            <div x-data="{ showDelete: false }">
                <button @click="showDelete = true" class="btn-sm text-red-600 border border-red-200 rounded-xl px-4 py-2 hover:bg-red-50 font-medium">
                    🗑️ Delete Account
                </button>

                <div x-show="showDelete" x-transition class="mt-4 p-4 bg-red-50 border border-red-200 rounded-xl">
                    <p class="text-sm text-red-700 mb-3 font-medium">Type "DELETE" to confirm account deletion:</p>
                    <form method="POST" action="{{ route('settings.delete-account') }}">
                        @csrf @method('DELETE')
                        <div class="flex gap-2">
                            <input type="text" name="confirm" class="input-field flex-1" placeholder="Type DELETE" required pattern="DELETE">
                            <button type="submit" class="btn-danger btn-sm" onclick="return confirm('This will permanently delete ALL your data. Are you absolutely sure?')">
                                Delete Everything
                            </button>
                            <button type="button" @click="showDelete = false" class="btn-secondary btn-sm">Cancel</button>
                        </div>
                    </form>
                </div>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>