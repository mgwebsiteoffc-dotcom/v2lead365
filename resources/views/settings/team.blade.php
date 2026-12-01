<x-app-layout>
    <x-slot:title>Team Management</x-slot:title>

    <div class="max-w-3xl mx-auto">
        <div class="mb-6">
            <h2 class="text-xl font-bold text-gray-800">⚙️ Settings</h2>
        </div>

        <!-- Nav -->
        <div class="flex gap-2 mb-6 overflow-x-auto">
            @foreach(['settings.index' => '🏢 Business', 'settings.team' => '👥 Team', 'settings.billing' => '💳 Billing'] as $route => $label)
                <a href="{{ route($route) }}"
                   class="px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors
                          {{ request()->routeIs($route) ? 'bg-blue-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50 border border-gray-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- Plan Info -->
        <div class="card p-4 mb-6 flex items-center justify-between bg-blue-50 border-blue-100">
            <div class="text-sm text-blue-700">
                <strong>{{ $members->count() }}</strong> of <strong>{{ $planLimits['users_limit'] === -1 ? '∞' : $planLimits['users_limit'] }}</strong> team members used
                ({{ ucfirst($organization->plan) }} plan)
            </div>
            @if(!$canAddMore)
                <a href="{{ route('settings.billing') }}" class="text-xs text-blue-600 hover:underline font-medium">Upgrade →</a>
            @endif
        </div>

        <!-- Add Team Member -->
        @if($canAddMore && auth()->user()->isAdmin())
            <div class="card p-6 mb-6" x-data="{ setPassword: {{ $errors->has('password') ? 'true' : 'false' }} }">
                <h3 class="font-semibold text-gray-800 mb-4">➕ Add Team Member</h3>
                <form method="POST" action="{{ route('settings.invite-member') }}">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Name <span class="text-red-500">*</span></label>
                            <input type="text" name="name" value="{{ old('name') }}" class="input-field @error('name') border-red-500 @enderror"
                                   placeholder="Priya Sharma" required>
                            @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Phone <span class="text-red-500">*</span></label>
                            <input type="tel" name="phone" value="{{ old('phone') }}" class="input-field @error('phone') border-red-500 @enderror"
                                   placeholder="9876543210" maxlength="10" required>
                            @error('phone') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="input-field @error('email') border-red-500 @enderror"
                                   placeholder="priya@company.com">
                            @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                            <select name="role" class="input-field">
                                <option value="agent">🧑‍💼 Sales Agent</option>
                                <option value="manager">📊 Manager</option>
                                <option value="admin">👑 Admin</option>
                            </select>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 mt-4 text-sm text-gray-600 cursor-pointer">
                        <input type="checkbox" x-model="setPassword" class="rounded border-gray-300">
                        Also set a password for this member (optional — they can always log in with phone + OTP)
                    </label>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-3" x-show="setPassword" x-cloak>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                            <input type="password" name="password" class="input-field @error('password') border-red-500 @enderror"
                                   placeholder="Min. 6 characters" :required="setPassword" autocomplete="new-password">
                            @error('password') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                            <input type="password" name="password_confirmation" class="input-field"
                                   placeholder="Re-enter password" :required="setPassword" autocomplete="new-password">
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn-primary btn-sm">Add Member</button>
                    </div>
                </form>
            </div>
        @endif

        <!-- Role Descriptions -->
        <div class="card p-4 mb-6">
            <div class="grid grid-cols-3 gap-3 text-xs text-gray-500">
                <div class="bg-gray-50 rounded-lg p-3">
                    <p class="font-semibold text-gray-700 mb-1">👑 Admin</p>
                    <p>Full access: settings, team, billing, all leads</p>
                </div>
                <div class="bg-gray-50 rounded-lg p-3">
                    <p class="font-semibold text-gray-700 mb-1">📊 Manager</p>
                    <p>View all leads, reports, assign team members</p>
                </div>
                <div class="bg-gray-50 rounded-lg p-3">
                    <p class="font-semibold text-gray-700 mb-1">🧑‍💼 Agent</p>
                    <p>View and manage assigned leads only</p>
                </div>
            </div>
        </div>

        <!-- Team Members List -->
        <div class="card">
            <div class="p-4 border-b border-gray-100">
                <h3 class="font-semibold text-gray-800">👥 Team Members ({{ $members->count() }})</h3>
            </div>

            <div class="divide-y divide-gray-50">
                @foreach($members as $member)
                    <div class="p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-3 hover:bg-gray-50">
                        <div class="flex items-center gap-3">
                            <img src="{{ $member->avatar_url }}" class="w-10 h-10 rounded-full object-cover border border-gray-200" alt="">
                            <div>
                                <div class="flex items-center gap-2">
                                    <p class="font-medium text-gray-800">{{ $member->name }}</p>
                                    @if($member->id === auth()->id())
                                        <span class="badge badge-blue text-xs">You</span>
                                    @endif
                                    @if(!$member->is_active)
                                        <span class="badge badge-red text-xs">Inactive</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-3 text-xs text-gray-400 mt-0.5">
                                    <span>📱 {{ $member->phone }}</span>
                                    @if($member->email)
                                        <span>📧 {{ $member->email }}</span>
                                    @endif
                                    <span>📥 {{ $member->leads_count }} leads</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            @php
                                $roleConfig = match($member->role) {
                                    'admin' => ['👑', 'Admin', 'badge-purple'],
                                    'manager' => ['📊', 'Manager', 'badge-blue'],
                                    'agent' => ['🧑‍💼', 'Agent', 'badge-gray'],
                                    default => ['👤', $member->role, 'badge-gray'],
                                };
                            @endphp
                            <span class="badge {{ $roleConfig[2] }} text-xs">{{ $roleConfig[0] }} {{ $roleConfig[1] }}</span>

                            @if(auth()->user()->isAdmin() && $member->id !== auth()->id())
                                <div x-data="{ open: false, editOpen: {{ (int) old('edit_member_id') === $member->id ? 'true' : 'false' }} }" class="relative">
                                    <button @click="open = !open" class="text-gray-400 hover:text-gray-600 p-1">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/>
                                        </svg>
                                    </button>

                                    <div x-show="open" @click.away="open = false" x-transition
                                         class="absolute right-0 mt-1 w-48 bg-white rounded-lg shadow-lg border z-50 py-1">
                                        <!-- Edit Profile -->
                                        <button type="button" @click="open = false; editOpen = true"
                                                class="w-full text-left px-3 py-1.5 text-xs hover:bg-gray-50 text-gray-700">
                                            ✏️ Edit Profile
                                        </button>

                                        <hr class="my-1">

                                        <!-- Toggle Active -->
                                        <form method="POST" action="{{ route('settings.toggle-member', $member) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="w-full text-left px-3 py-1.5 text-xs hover:bg-gray-50 {{ $member->is_active ? 'text-orange-600' : 'text-green-600' }}">
                                                {{ $member->is_active ? '⏸️ Deactivate' : '▶️ Activate' }}
                                            </button>
                                        </form>

                                        <!-- Remove -->
                                        <form method="POST" action="{{ route('settings.remove-member', $member) }}"
                                              onsubmit="return confirm('Remove {{ $member->name }} from the team? Their assigned leads will be unassigned.')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="w-full text-left px-3 py-1.5 text-xs text-red-600 hover:bg-red-50">
                                                🗑️ Remove
                                            </button>
                                        </form>
                                    </div>

                                    <!-- Edit Profile Modal -->
                                    <div x-show="editOpen" x-cloak
                                         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                                         @keydown.escape.window="editOpen = false">
                                        <div class="bg-white rounded-2xl p-6 max-w-md w-full text-left" @click.away="editOpen = false">
                                            <h3 class="font-semibold text-gray-800 mb-4">Edit {{ $member->name }}</h3>
                                            <form method="POST" action="{{ route('settings.update-member', $member) }}">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="edit_member_id" value="{{ $member->id }}">

                                                <div class="space-y-3">
                                                    <div>
                                                        <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                                                        <input type="text" name="name" value="{{ old('edit_member_id') == $member->id ? old('name') : $member->name }}" class="input-field" required>
                                                    </div>
                                                    <div>
                                                        <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                                                        <input type="tel" name="phone" value="{{ old('edit_member_id') == $member->id ? old('phone') : $member->phone }}" class="input-field" maxlength="10" required>
                                                    </div>
                                                    <div>
                                                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                                        <input type="email" name="email" value="{{ old('edit_member_id') == $member->id ? old('email') : $member->email }}" class="input-field">
                                                    </div>
                                                    <div>
                                                        <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                                                        <select name="role" class="input-field">
                                                            <option value="agent" {{ $member->role === 'agent' ? 'selected' : '' }}>🧑‍💼 Sales Agent</option>
                                                            <option value="manager" {{ $member->role === 'manager' ? 'selected' : '' }}>📊 Manager</option>
                                                            <option value="admin" {{ $member->role === 'admin' ? 'selected' : '' }}>👑 Admin</option>
                                                        </select>
                                                    </div>

                                                    @if($member->password)
                                                        <p class="text-xs text-gray-400">🔒 Password already set for this member.</p>
                                                    @else
                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Set Password (optional)</label>
                                                            <input type="password" name="password" class="input-field @error('password') border-red-500 @enderror" placeholder="Min. 6 characters" autocomplete="new-password">
                                                            @error('password') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                                                        </div>
                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                                                            <input type="password" name="password_confirmation" class="input-field" placeholder="Re-enter password" autocomplete="new-password">
                                                        </div>
                                                    @endif
                                                </div>

                                                <div class="flex gap-2 mt-5">
                                                    <button type="submit" class="btn-primary btn-sm flex-1">Save Changes</button>
                                                    <button type="button" @click="editOpen = false" class="btn-secondary btn-sm flex-1">Cancel</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Info -->
        <div class="card p-4 mt-6 bg-yellow-50 border-yellow-100">
            <p class="text-sm text-yellow-700">
                💡 <strong>Tip:</strong> Team members login using their phone number + OTP (or a password, if you set one when adding them). Share their phone number and ask them to login at <code class="bg-yellow-100 px-1 rounded">{{ url('/login') }}</code>
            </p>
        </div>
    </div>
</x-app-layout>