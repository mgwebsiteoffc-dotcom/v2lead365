<x-app-layout>
    <x-slot:title>{{ $meta['name'] }} Integration</x-slot:title>

    <div class="max-w-4xl mx-auto">
        <div class="mb-6 flex items-start justify-between">
            <div>
                <h2 class="text-xl font-bold text-gray-800"><x-icon :name="$meta['icon']" class="h-5 w-5 inline" /> {{ $meta['name'] }}</h2>
                <p class="text-gray-500 text-sm">Webhook Configuration — receive {{ $meta['name'] }} enquiries straight into your CRM</p>
            </div>
            @if($integration->is_active)
                <span class="badge badge-green">Active</span>
            @else
                <span class="badge badge-gray">Paused</span>
            @endif
        </div>

        <div class="card p-6 mb-6" x-data="{ show: false }">
            <h3 class="font-semibold text-gray-800 mb-4">Configuration</h3>

            <label class="block text-xs font-medium text-gray-500 mb-1">Webhook URL</label>
            <div class="flex gap-2 mb-4">
                <input type="text" readonly value="{{ $integration->webhookUrl() }}" id="p-url" class="input-field font-mono text-xs">
                <button type="button" class="btn-secondary btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('p-url').value)">Copy</button>
            </div>

            <label class="block text-xs font-medium text-gray-500 mb-1">Webhook Secret</label>
            <div class="flex gap-2 mb-4">
                <input :type="show ? 'text' : 'password'" readonly value="{{ $secret }}" id="p-secret" class="input-field font-mono text-xs">
                <button type="button" class="btn-secondary btn-sm" @click="show = !show" x-text="show ? 'Hide' : 'Show'"></button>
                <button type="button" class="btn-secondary btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('p-secret').value)">Copy</button>
            </div>

            <label class="block text-xs font-medium text-gray-500 mb-1">URL with secret (if {{ $meta['name'] }} cannot send custom headers)</label>
            <div class="flex gap-2 mb-5">
                <input type="password" readonly value="{{ $integration->webhookUrl() }}?secret={{ $secret }}" id="p-url-secret" class="input-field font-mono text-xs">
                <button type="button" class="btn-secondary btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('p-url-secret').value)">Copy</button>
            </div>

            <div class="flex gap-3">
                <form method="POST" action="{{ route('portal.toggle', $portal) }}">@csrf
                    <button class="btn-secondary btn-sm">{{ $integration->is_active ? 'Pause': 'Enable' }}</button>
                </form>
                <form method="POST" action="{{ route('portal.regenerate', $portal) }}"
                      onsubmit="return confirm('The current URL and secret will stop working. Continue?')">@csrf
                    <button class="text-xs text-gray-500 underline">Regenerate URL &amp; secret</button>
                </form>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-3 gap-3 mb-6">
            <div class="card p-4"><p class="text-xs text-gray-500">Total Leads</p><p class="text-2xl font-bold text-gray-800">{{ number_format($totalLeads) }}</p></div>
            <div class="card p-4"><p class="text-xs text-gray-500">This Month</p><p class="text-2xl font-bold text-gray-800">{{ number_format($monthLeads) }}</p></div>
            <div class="card p-4"><p class="text-xs text-gray-500">Last Received</p><p class="text-sm font-medium text-gray-700 mt-2">{{ $integration->last_webhook_at?->diffForHumans() ?? 'Never' }}</p></div>
        </div>

        <div class="card p-6 mb-6">
            <h3 class="font-semibold text-gray-800 mb-2">How to connect</h3>
            @if($portal === 'justdial')
            <ol class="list-decimal ml-5 text-sm text-gray-600 space-y-1">
                <li>Ask your JustDial account manager to enable the <b>Lead API</b> for your listing.</li>
                <li>Give them the <b>URL with secret</b> above. JustDial pushes each enquiry as a <b>GET</b> request with the lead details as query parameters.</li>
                <li>Our endpoint replies <code>RECEIVED</code> for every accepted lead, as JustDial expects.</li>
            </ol>
            <h4 class="font-medium text-gray-700 text-sm mt-4 mb-2">Field mapping</h4>
            <table class="w-full text-sm">
                <thead><tr class="text-left text-xs text-gray-500"><th class="py-1">JustDial field</th><th>CRM lead field</th></tr></thead>
                <tbody class="text-gray-700 divide-y divide-gray-50">
                    <tr><td class="py-1 font-mono">prefix, name</td><td>Name</td></tr>
                    <tr><td class="py-1 font-mono">mobile (or phone)</td><td>Phone (91 prefix removed)</td></tr>
                    <tr><td class="py-1 font-mono">email</td><td>Email</td></tr>
                    <tr><td class="py-1 font-mono">city</td><td>City</td></tr>
                    <tr><td class="py-1 font-mono">category</td><td>Campaign + custom field + tag</td></tr>
                    <tr><td class="py-1 font-mono">area, brancharea, pincode, company, parentid</td><td>Custom fields</td></tr>
                    <tr><td class="py-1 font-mono">leadid, leadtype, date, time, dncmobile, dncphone</td><td>Lead meta data</td></tr>
                </tbody>
            </table>
            @else
            <ol class="list-decimal ml-5 text-sm text-gray-600 space-y-1">
                <li>Share the <b>Webhook URL</b> and <b>Secret</b> with your {{ $meta['name'] }} account manager.</li>
                <li>{{ $meta['name'] }} must send a <b>POST</b> with JSON, passing the secret as <code>X-Webhook-Secret</code> header, <code>Authorization: Bearer</code>, or use the "URL with secret" above.</li>
            </ol>
            <h4 class="font-medium text-gray-700 text-sm mt-4 mb-2">Field mapping</h4>
            <table class="w-full text-sm">
                <thead><tr class="text-left text-xs text-gray-500"><th class="py-1">{{ $meta['name'] }} field</th><th>CRM lead field</th></tr></thead>
                <tbody class="text-gray-700 divide-y divide-gray-50">
                    <tr><td class="py-1 font-mono">name</td><td>Name</td></tr>
                    <tr><td class="py-1 font-mono">mobile</td><td>Phone (91 prefix removed)</td></tr>
                    <tr><td class="py-1 font-mono">email</td><td>Email</td></tr>
                    <tr><td class="py-1 font-mono">remark</td><td>Notes</td></tr>
                    <tr><td class="py-1 font-mono">project</td><td>Campaign + custom field "project" + tag</td></tr>
                    <tr><td class="py-1 font-mono">pid</td><td>Custom field "magicbricks_pid"</td></tr>
                    <tr><td class="py-1 font-mono">source, responsetype, account</td><td>Lead meta data</td></tr>
                </tbody>
            </table>
            @endif
        </div>

        <div class="card mb-6">
            <div class="p-4 border-b border-gray-100"><h3 class="font-semibold text-gray-800">Recent Leads</h3></div>
            @forelse($recentLeads as $lead)
                <a href="{{ route('leads.show', $lead) }}" class="p-4 flex items-center justify-between border-b border-gray-50 hover:bg-gray-50">
                    <div>
                        <p class="text-sm font-medium text-gray-800">{{ $lead->name }}</p>
                        <p class="text-xs text-gray-400">{{ $lead->phone }} @if($lead->source_campaign) · {{ $lead->source_campaign }} @endif</p>
                    </div>
                    <span class="text-xs text-gray-400">{{ $lead->created_at->diffForHumans() }}</span>
                </a>
            @empty
                <div class="p-8 text-center text-gray-400 text-sm">No leads received yet</div>
            @endforelse
        </div>
    </div>
</x-app-layout>
