<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Team access</h1>
            <p class="text-sm text-gray-600 mt-1">Choose what each person on your team can open and use. Admins always have access to everything.</p>
        </div>

        @include('settings.partials.nav')

        @if (session('success'))
            <div class="rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
        @endif

        <form action="{{ route('settings.update-access') }}" method="POST">
            @csrf
            <div class="space-y-6">
                @foreach ($modules as $group => $items)
                    <div class="card p-0 overflow-hidden">
                        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex items-center gap-2">
                            <x-icon :name="['sales' => 'briefcase', 'operations' => 'layers', 'hr' => 'users'][$group] ?? 'grid'" class="h-5 w-5 text-gray-500" />
                            <h2 class="font-semibold text-gray-800">{{ ['sales' => 'Sales', 'operations' => 'Work tools', 'hr' => 'Team & HR', 'marketing' => 'Marketing', 'automation' => 'Automation'][$group] ?? ucfirst((string) $group) }}</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500 border-b border-gray-100">
                                        <th class="px-6 py-3 font-semibold">Person</th>
                                        @foreach ($items as $key => $module)
                                            <th class="px-4 py-3 font-medium text-center" title="{{ $module['name'] }}">
                                                <div class="flex flex-col items-center gap-1">
                                                    <x-icon :name="$module['icon']" class="h-5 w-5 text-gray-400" />
                                                    <span class="font-normal normal-case tracking-normal text-xs text-gray-600">{{ $module['name'] }}</span>
                                                </div>
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach ($members->where('role', '!=', 'admin') as $member)
                                        @php
                                            $granted = $member->accessibleModules();
                                            $isDefault = $member->module_access === null;
                                        @endphp
                                        <tr>
                                            <td class="px-6 py-3">
                                                <div class="font-medium text-gray-900">{{ $member->name }}</div>
                                                <div class="text-xs text-gray-500">{{ ucfirst((string) $member->role) }}{{ $isDefault ? ' · role default' : '' }}</div>
                                            </td>
                                            @foreach ($items as $key => $module)
                                                <td class="px-4 py-3 text-center">
                                                    <input type="checkbox" name="access[{{ $member->id }}][]" value="{{ $key }}"
                                                        {{ in_array($key, $granted, true) ? 'checked' : '' }}>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex items-center justify-between gap-4 mt-6">
                <p class="text-sm text-gray-500">Tick what each person should see. Their sidebar and permissions update as soon as you save.</p>
                <button type="submit" class="btn-primary">Save access</button>
            </div>
        </form>
    </div>
</x-app-layout>
