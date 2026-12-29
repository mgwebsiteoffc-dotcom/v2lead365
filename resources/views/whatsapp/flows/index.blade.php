<x-app-layout>
    <x-slot:title>WhatsApp Flows</x-slot:title>

    @php
        $statusTone = ['published' => 'bg-emerald-50 text-emerald-700', 'draft' => 'bg-amber-50 text-amber-700', 'deprecated' => 'bg-gray-100 text-gray-600'];
        $industryLabel = ['real_estate' => 'Real Estate', 'coaching' => 'Coaching', 'clinic' => 'Clinic', 'gym' => 'Gym'];
        $published = $flows->getCollection()->where('status', 'published')->count();
        $publishedTotal = \App\Models\WhatsappFlow::where('user_id', auth()->user()->getBusinessOwner()?->id ?? auth()->user()->id)->where('status', 'published')->count();
        $flowTotal = \App\Models\WhatsappFlow::where('user_id', auth()->user()->getBusinessOwner()?->id ?? auth()->user()->id)->count();
    @endphp

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-gray-800"><x-icon name="workflow" class="h-4 w-4 inline text-blue-600" /> WhatsApp Flows</h2>
            <p class="text-gray-500 text-sm">Native Meta forms inside WhatsApp — no app switch, no website load. Build from a starter template, publish, and every completed flow lands here as a lead with an intent signal.</p>
        </div>
        <div class="flex items-center gap-2">
            <form method="POST" action="{{ route('whatsapp.flows.syncAll') }}" class="inline">
                @csrf
                <button class="btn-secondary btn-sm"><x-icon name="sync" class="h-4 w-4 inline" /> Sync from Meta</button>
            </form>
            <a href="{{ route('whatsapp.flows.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4 inline" /> Create Flow</a>
        </div>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Flows</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $flowTotal }}</p><p class="text-[11px] text-gray-500">across {{ $accounts->count() }} connected number{{ $accounts->count() === 1 ? '' : 's' }}</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Published</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $publishedTotal }}</p><p class="text-[11px] text-gray-500">live in WhatsApp right now</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Completions · 30 days</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $responses30 }}</p><p class="text-[11px] text-gray-500">each one adds +15 intent points</p></div>
        <div class="card p-4"><p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Starter templates</p><p class="text-2xl font-bold text-gray-800 mt-1">{{ $templates->count() }}</p><p class="text-[11px] text-gray-500">clone, edit copy, publish</p></div>
    </div>

    @if ($accounts->isEmpty())
        <div class="card p-4 mb-6 flex items-start gap-3 border-amber-200 bg-amber-50">
            <x-icon name="info" class="h-5 w-5 text-amber-600 mt-0.5" />
            <p class="text-sm text-amber-800">No connected WhatsApp number. Flows are created inside your WhatsApp Business account — <a href="{{ route('whatsapp-business.index') }}" class="font-semibold underline">connect a number</a> first, then come back to pick a template.</p>
        </div>
    @endif

    {{-- Starter Flow Library --}}
    <div class="card overflow-hidden mb-6">
        <div class="px-5 py-4 border-b border-gray-100">
            <h3 class="text-base font-semibold text-gray-800">Starter Flow Library</h3>
            <p class="text-gray-500 text-sm">Pre-built by industry. “Use template” creates a draft flow in your WhatsApp account — edit the copy, options and screens, then publish.</p>
        </div>
        <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4 p-5">
            @foreach ($templates as $template)
                <div class="border border-gray-200 rounded-lg p-4 flex flex-col">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <p class="text-sm font-semibold text-gray-800"><x-icon name="layers" class="h-4 w-4 inline text-blue-600" /> {{ $template->name }}</p>
                        <span class="badge bg-blue-50 text-blue-700">{{ $industryLabel[$template->industry] ?? ucfirst((string) $template->industry) }}</span>
                    </div>
                    <p class="text-xs text-gray-500 leading-relaxed flex-1">{{ $template->description }}</p>
                    <div class="mt-3">
                        @if ($accounts->isEmpty())
                            <span class="inline-flex items-center text-xs text-gray-400">Connect WhatsApp to use</span>
                        @else
                            <form method="POST" action="{{ route('whatsapp.flows.useTemplate') }}" class="flex items-center gap-2">
                                @csrf
                                <input type="hidden" name="template_id" value="{{ $template->id }}">
                                @if ($accounts->count() > 1)
                                    <select name="whatsapp_account_id" class="rounded-md border-gray-300 text-xs px-2 py-1.5" required>
                                        @foreach ($accounts as $account)
                                            <option value="{{ $account->id }}">{{ $account->display_name ?? $account->phone_number }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="hidden" name="whatsapp_account_id" value="{{ $accounts->first()->id }}">
                                @endif
                                <button type="submit" class="btn-secondary btn-sm">Use template</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Your flows --}}
    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="text-base font-semibold text-gray-800">Your Flows</h3>
                <p class="text-gray-500 text-sm">Drafts are created in Meta as drafts too — publish when the screens look right.</p>
            </div>
            @if ($accounts->count() > 1)
                <form method="GET" class="flex gap-2">
                    <select name="account_id" onchange="this.form.submit()" class="rounded-md border-gray-300 text-sm px-3 py-1.5">
                        <option value="">All Accounts</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" {{ (string) request('account_id') === (string) $account->id ? 'selected' : '' }}>{{ $account->display_name ?? $account->phone_number }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        @if ($flows->isEmpty())
            <div class="p-12 text-center">
                <x-icon name="workflow" class="h-10 w-10 text-gray-300 mx-auto mb-3" />
                <h3 class="text-base font-semibold text-gray-800 mb-1">No Flows yet</h3>
                <p class="text-sm text-gray-500 mb-5">Pick a starter template above or build one screen by screen.</p>
                @if ($accounts->isNotEmpty())
                    <a href="{{ route('whatsapp.flows.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4 inline" /> Build a Flow</a>
                @endif
            </div>
        @else
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Flow</th>
                        <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Account</th>
                        <th class="px-5 py-3 text-center text-xs font-medium text-gray-500 uppercase">Completions</th>
                        <th class="px-5 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($flows as $flow)
                        <tr class="hover:bg-gray-50">
                            <td class="px-5 py-4">
                                <a href="{{ route('whatsapp.flows.show', $flow) }}" class="text-sm font-medium text-gray-900 hover:text-emerald-600">{{ $flow->name }}</a>
                                <p class="text-xs text-gray-500 mt-0.5">{{ is_array($flow->screens) ? count($flow->screens) : 0 }} screen{{ (is_array($flow->screens) ? count($flow->screens) : 0) === 1 ? '' : 's' }} · Meta ID {{ $flow->flow_id_meta ?? 'not created yet' }}</p>
                            </td>
                            <td class="px-5 py-4 text-sm text-gray-500">{{ $flow->whatsappAccount?->display_name ?? $flow->whatsappAccount?->phone_number ?? 'N/A' }}</td>
                            <td class="px-5 py-4 text-center text-sm font-medium text-gray-800">{{ $responsesByFlow[$flow->id] ?? 0 }}</td>
                            <td class="px-5 py-4"><span class="badge {{ $statusTone[$flow->status] ?? $statusTone['draft'] }}">{{ ucfirst((string) $flow->status) }}</span></td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('whatsapp.flows.show', $flow) }}" class="text-gray-400 hover:text-gray-600" title="View"><x-icon name="eye" class="h-4 w-4" /></a>
                                    <a href="{{ route('whatsapp.flows.edit', $flow) }}" class="text-blue-500 hover:text-blue-700" title="Edit"><x-icon name="edit" class="h-4 w-4" /></a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="px-5 py-3">{{ $flows->links() }}</div>
        @endif
    </div>
</x-app-layout>
