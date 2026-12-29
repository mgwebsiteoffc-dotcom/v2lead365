<x-guest-layout>
    <x-slot:title>Setup Your Business</x-slot:title>

    <div class="bg-white rounded-2xl shadow-xl p-8 border border-gray-100">
        <!-- Progress -->
        <div class="flex items-center justify-center gap-2 mb-8">
            <div class="w-8 h-8 bg-blue-600 text-white rounded-full flex items-center justify-center text-sm font-bold">1</div>
            <div class="w-12 h-1 bg-gray-200 rounded"></div>
            <div class="w-8 h-8 bg-gray-200 text-gray-400 rounded-full flex items-center justify-center text-sm font-bold">2</div>
        </div>

        <div class="text-center mb-8">
            <h2 class="text-2xl font-bold text-gray-800">Setup Your Business</h2>
            <p class="text-gray-500 mt-1">Tell us about your business to customize your CRM</p>
        </div>

        <form method="POST" action="{{ route('onboarding.store') }}" x-data="{ loading: false }" @submit="loading = true">
            @csrf

            <!-- Name -->
            <div class="mb-4">
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Your Name</label>
                <input type="text"
                       name="name"
                       id="name"
                       value="{{ old('name', $user->name !== 'User' ? $user->name : '') }}"
                       placeholder="Rahul Sharma"
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('name') border-red-500 @enderror"
                       required>
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Email -->
            <div class="mb-4">
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email <span class="text-gray-400">(optional)</span></label>
                <input type="email"
                       name="email"
                       id="email"
                       value="{{ old('email', $user->email) }}"
                       placeholder="rahul@company.com"
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('email') border-red-500 @enderror">
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Business Name -->
            <div class="mb-4">
                <label for="business_name" class="block text-sm font-medium text-gray-700 mb-1">Business Name</label>
                <input type="text"
                       name="business_name"
                       id="business_name"
                       value="{{ old('business_name') }}"
                       placeholder="Sharma Properties"
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('business_name') border-red-500 @enderror"
                       required>
                @error('business_name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Industry -->
            <div class="mb-4">
                <label for="industry" class="block text-sm font-medium text-gray-700 mb-1">Industry</label>
                <select name="industry"
                        id="industry"
                        class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('industry') border-red-500 @enderror"
                        required>
                    <option value="">Select your industry</option>
                    @foreach($industries as $key => $label)
                        <option value="{{ $key }}" {{ old('industry') === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('industry')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Team Size -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Team Size</label>
                <div class="grid grid-cols-4 gap-2">
                    @foreach(['solo' => 'Just Me', '2-5' => '2-5', '5-10' => '5-10', '10+' => '10+'] as $value => $label)
                        <label class="cursor-pointer">
                            <input type="radio" name="team_size" value="{{ $value }}" class="hidden peer"
                                   {{ old('team_size', 'solo') === $value ? 'checked' : '' }}>
                            <div class="text-center py-2.5 px-2 border-2 border-gray-200 rounded-xl text-sm font-medium text-gray-600 peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:text-blue-700 transition-colors">
                                {{ $label }}
                            </div>
                        </label>
                    @endforeach
                </div>
                @error('team_size')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- City -->
            <div class="mb-6">
                <label for="city" class="block text-sm font-medium text-gray-700 mb-1">City <span class="text-gray-400">(optional)</span></label>
                <input type="text"
                       name="city"
                       id="city"
                       value="{{ old('city') }}"
                       placeholder="Mumbai"
                       class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            </div>

            <!-- Submit -->
            <button type="submit"
                    :disabled="loading"
                    class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-300 text-white font-semibold rounded-xl transition-colors duration-200 flex items-center justify-center gap-2">
                <span x-show="!loading">Continue →</span>
                <span x-show="loading" x-cloak class="flex items-center gap-2">
                    <svg class="animate-spin h-5 w-5" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    Setting up...
                </span>
            </button>
        </form>

        <p class="mt-4 text-center text-xs text-gray-400">
            This takes less than 2 minutes
        </p>
    </div>
</x-guest-layout>
