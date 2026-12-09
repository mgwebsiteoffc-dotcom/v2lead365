<x-super-admin-layout>
    <x-slot:title>Modules</x-slot:title>

    <div class="px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-white">Modules</h1>
            <p class="text-sm text-gray-400 mt-1">Switch a module on or off for <b class="text-gray-200">every customer</b> ({{ number_format($customers) }} organizations). A customer's admin can still choose who inside their team sees an enabled module.</p>
        </div>

        @if (session('success'))
            <div class="mb-6 rounded-lg border border-emerald-700/50 bg-emerald-900/30 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
        @endif

        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ($groups as $groupLabel => $modules)
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                    <h2 class="font-semibold text-white mb-4">{{ $groupLabel }}</h2>
                    <div class="divide-y divide-gray-700/60">
                        @foreach ($modules as $module)
                            <div class="flex items-center justify-between gap-4 py-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium {{ $module['enabled'] ? 'text-white' : 'text-gray-500' }}">
                                        {{ $module['label'] }}
                                        @if ($module['status'] !== 'live')<span class="ml-1.5 rounded bg-gray-700 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-gray-300">{{ $module['status'] }}</span>@endif
                                    </p>
                                    <p class="text-xs text-gray-400 mt-0.5">{{ $module['description'] }}</p>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $module['customers_on'] }} of {{ $customers }} customers have it switched on</p>
                                </div>
                                @if ($module['status'] === 'live')
                                    <form method="POST" action="{{ route('super.modules.toggle', $module['key']) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                                @if (!$module['enabled']) onclick="return confirm({{ \Illuminate\Support\Js::from('Enable ' . $module['label'] . ' for every customer? Each customer admin decides who inside their team sees it.') }})") @endif
                                                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors {{ $module['enabled'] ? 'bg-emerald-600/20 text-emerald-300 hover:bg-emerald-600/30' : 'bg-gray-700 text-gray-300 hover:bg-gray-600' }}">
                                            <x-icon :name="$module['enabled'] ? 'toggle-on' : 'toggle-off'" class="w-4 h-4" />
                                            {{ $module['enabled'] ? 'Available' : 'Off for all' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-500">Not released</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6 rounded-xl border border-gray-700 bg-gray-800/60 p-4 text-xs text-gray-400">
            Tip: use the Modules page for platform-wide decisions (for example turning Payroll off during a maintenance window). For one customer, use their <a href="{{ route('super.organizations.index') }}" class="text-blue-300 hover:underline">organization page</a>, which has the same switches per customer.
        </div>
    </div>
</x-super-admin-layout>
