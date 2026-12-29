<x-super-admin-layout>
    <x-slot:title>Industries & fields</x-slot:title>

    <div class="max-w-6xl">
        <div class="mb-6 flex flex-col md:flex-row md:items-start md:justify-between gap-3">
            <div>
                <h2 class="flex items-center gap-2 text-xl font-bold text-white"><x-icon name="layers" class="h-5 w-5 text-gray-400" /> Industries &amp; fields</h2>
                <p class="mt-1 text-sm text-gray-400">
                    What every new organisation of an industry starts with: the wording (what a booking and an upfront payment are called), the lead fields its reps fill in,
                    and the intent signals that drive lead scoring. Organisation admins can still change their own copy inside the app.
                </p>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-6 p-4 bg-emerald-900/30 border border-emerald-800 rounded-lg text-emerald-300 text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-6 p-4 bg-red-900/30 border border-red-800 rounded-lg text-red-300 text-sm">{{ session('error') }}</div>
        @endif

        <div class="bg-gray-800 border border-gray-700 rounded-xl overflow-hidden">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-900/60 text-xs uppercase tracking-wider text-gray-500">
                    <tr>
                        <th class="px-5 py-3 text-left">Industry</th>
                        <th class="px-3 py-3 text-left">Booking is called</th>
                        <th class="px-3 py-3 text-left">Payment is called</th>
                        <th class="px-3 py-3 text-left w-24">Lead fields</th>
                        <th class="px-3 py-3 text-left w-24">Intent signals</th>
                        <th class="px-3 py-3 text-left w-28">Organisations</th>
                        <th class="px-3 py-3 text-left w-28">Preset</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-700">
                    @foreach ($rows as $row)
                        <tr class="hover:bg-gray-700/30">
                            <td class="px-5 py-3 font-medium text-white">{{ $row['label'] }}</td>
                            <td class="px-3 py-3 text-gray-300">{{ $row['booking'] }}</td>
                            <td class="px-3 py-3 text-gray-300">{{ $row['payment'] }}</td>
                            <td class="px-3 py-3 text-gray-300">{{ $row['fields'] }}</td>
                            <td class="px-3 py-3 text-gray-300">{{ $row['signals'] }}</td>
                            <td class="px-3 py-3 text-gray-300">{{ $row['organisations'] }}</td>
                            <td class="px-3 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $row['customised'] ? 'bg-blue-900/40 text-blue-300' : 'bg-gray-700 text-gray-400' }}">{{ $row['customised'] ? 'Customised' : 'Built-in' }}</span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('super.industries.edit', $row['key']) }}" class="px-3 py-1.5 bg-gray-700 hover:bg-gray-600 text-gray-200 rounded-lg text-xs font-medium">Edit preset</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="mt-4 text-xs text-gray-500">Built-in presets live in <code class="font-mono">config/leadflow.php</code>; anything edited here is stored per industry and takes effect immediately for new organisations.</p>
    </div>
</x-super-admin-layout>
