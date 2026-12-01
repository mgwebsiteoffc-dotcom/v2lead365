<x-super-admin-layout>
    <x-slot:title>New Organization</x-slot:title>

    <a href="{{ route('super.organizations.index') }}" class="text-sm text-gray-400 hover:text-gray-200 mb-4 inline-block">← Back to Organizations</a>

    @if($errors->any())
        <div class="bg-red-900/40 border border-red-700 text-red-300 rounded-xl p-4 mb-6 text-sm">
            Please fix the errors below before submitting.
        </div>
    @endif

    <form method="POST" action="{{ route('super.organizations.store') }}" class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @csrf

        {{-- Organization details --}}
        <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 space-y-4">
            <h3 class="text-white font-semibold">🏢 Organization</h3>

            <div>
                <label class="block text-sm text-gray-300 mb-1">Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                       placeholder="Acme Realty Pvt Ltd">
                @error('name') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm text-gray-300 mb-1">Industry</label>
                <select name="industry" class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-gray-200">
                    <option value="">— Select —</option>
                    @foreach($industries as $key => $label)
                        <option value="{{ $key }}" {{ old('industry') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('industry') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm text-gray-300 mb-1">Contact Email</label>
                    <input type="email" name="email" value="{{ old('email') }}"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                           placeholder="hello@acme.com">
                    @error('email') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-300 mb-1">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone') }}"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                           placeholder="+91 98765 43210">
                    @error('phone') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm text-gray-300 mb-1">Website</label>
                <input type="url" name="website" value="{{ old('website') }}"
                       class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                       placeholder="https://acme.com">
                @error('website') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm text-gray-300 mb-1">City</label>
                    <input type="text" name="city" value="{{ old('city') }}"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400">
                    @error('city') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-300 mb-1">State</label>
                    <input type="text" name="state" value="{{ old('state') }}"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400">
                    @error('state') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm text-gray-300 mb-1">GSTIN</label>
                <input type="text" name="gstin" value="{{ old('gstin') }}"
                       class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400 font-mono text-sm">
                @error('gstin') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm text-gray-300 mb-1">Plan *</label>
                    <select name="plan" class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-gray-200">
                        @foreach(\App\Models\SubscriptionPlan::orderBy('sort_order')->pluck('name', 'plan_key') as $plan => $planName)
                            <option value="{{ $plan }}" {{ old('plan', 'free') === $plan ? 'selected' : '' }}>{{ $planName }}</option>
                        @endforeach
                    </select>
                    @error('plan') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm text-gray-300 mb-1">Plan Duration (days)</label>
                    <input type="number" name="plan_duration_days" value="{{ old('plan_duration_days', 30) }}" min="1" max="365"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400">
                    <p class="text-gray-500 text-xs mt-1">Ignored for the free plan.</p>
                    @error('plan_duration_days') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Admin user --}}
        <div class="space-y-6">
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 space-y-4">
                <h3 class="text-white font-semibold">👤 Admin User</h3>
                <p class="text-gray-500 text-xs">This user gets the <span class="text-gray-300">admin</span> role and can sign in immediately.</p>

                <div>
                    <label class="block text-sm text-gray-300 mb-1">Full Name *</label>
                    <input type="text" name="admin_name" value="{{ old('admin_name') }}" required
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                           placeholder="Rahul Sharma">
                    @error('admin_name') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm text-gray-300 mb-1">Email *</label>
                    <input type="email" name="admin_email" value="{{ old('admin_email') }}" required
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                           placeholder="rahul@acme.com">
                    @error('admin_email') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm text-gray-300 mb-1">Phone</label>
                    <input type="text" name="admin_phone" value="{{ old('admin_phone') }}"
                           class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400">
                    @error('admin_phone') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm text-gray-300 mb-1">Password *</label>
                        <input type="password" name="admin_password" required
                               class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400"
                               placeholder="Min 8 characters">
                        @error('admin_password') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm text-gray-300 mb-1">Confirm Password *</label>
                        <input type="password" name="admin_password_confirmation" required
                               class="w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400">
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="px-5 py-2.5 bg-blue-600 text-white rounded-xl text-sm font-medium hover:bg-blue-700">
                    Create Organization
                </button>
                <a href="{{ route('super.organizations.index') }}" class="px-5 py-2.5 bg-gray-700 text-gray-300 rounded-xl text-sm hover:bg-gray-600">
                    Cancel
                </a>
            </div>
        </div>
    </form>
</x-super-admin-layout>
