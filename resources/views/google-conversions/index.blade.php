<x-app-layout>
    <x-slot:title>Google Conversions</x-slot:title>

    <div class="max-w-5xl mx-auto">
        <x-integration-tabs group="google" />
        <div class="mb-6 flex items-center gap-3">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-red-50"><x-icon name="target" class="h-6 w-6" /></div>
            <div>
                <h2 class="page-title">Google Ads Offline Conversions</h2>
                <p class="text-sm text-gray-500">Tell Google which leads became qualified or won, so Smart Bidding finds more of them</p>
            </div>
        </div>

        @if(!$integration || !$integration->hasAccountSelected())
            <div class="card">
                <x-empty-state
                    icon="target"
                    title="Connect Google Ads first"
                    message="Link a Google Ads account before sending offline conversions."
                    :action="route('google-ads.index')"
                    actionLabel="Go to Google Ads"
                    actionIcon="search" />
            </div>
        @else
            @php $actions = $integration->conversion_actions ?? []; @endphp

            <div class="grid grid-cols-3 gap-3 mb-6">
                <div class="card p-4"><p class="text-xs text-gray-500">Leads with Google click ID</p><p class="text-2xl font-bold text-gray-800">{{ number_format($stats['leads_with_gclid']) }}</p></div>
                <div class="card p-4"><p class="text-xs text-gray-500">Conversions sent</p><p class="text-2xl font-bold text-green-600">{{ number_format($stats['sent']) }}</p></div>
                <div class="card p-4"><p class="text-xs text-gray-500">Failed</p><p class="text-2xl font-bold text-red-600">{{ number_format($stats['failed']) }}</p></div>
            </div>

            <!-- Conversion actions -->
            <div class="card p-6 mb-6">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-gray-800"><x-icon name="target" class="h-4 w-4 inline" /> Conversion Actions in {{ $integration->customer_name }}</h3>
                    <form method="POST" action="{{ route('google-conversions.refresh') }}">@csrf
                        <button class="btn-secondary btn-sm"><x-icon name="sync" class="h-4 w-4 inline" /> Refresh</button>
                    </form>
                </div>

                @if(count($actions))
                    <div class="flex flex-wrap gap-2 mb-4">
                        @foreach($actions as $a)<span class="badge badge-gray">{{ $a['name'] }}</span>@endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500 mb-4">No "Import → Clicks" conversion actions yet. Create one below (or in Google Ads → Goals → Conversions).</p>
                @endif

                <form method="POST" action="{{ route('google-conversions.create-action') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">New conversion action name</label>
                        <input type="text" name="name" class="input-field" placeholder="CRM Qualified Lead" required maxlength="100">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 mb-1">Category</label>
                        <select name="category" class="input-field">
                            <option value="QUALIFIED_LEAD">Qualified lead</option>
                            <option value="CONVERTED_LEAD">Converted lead</option>
                            <option value="PURCHASE">Purchase</option>
                            <option value="BOOK_APPOINTMENT">Book appointment</option>
                            <option value="CONTACT">Contact</option>
                            <option value="SUBMIT_LEAD_FORM">Submit lead form</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4 inline" /> Create in Google Ads</button>
                </form>
            </div>

            <!-- Stage mapping -->
            <form method="POST" action="{{ route('google-conversions.save') }}" class="card mb-6">
                @csrf
                <div class="p-4 border-b border-gray-100">
                    <h3 class="font-semibold text-gray-800"><x-icon name="link" class="h-4 w-4 inline" /> Stage → Conversion Mapping</h3>
                    <p class="text-xs text-gray-500">When a lead that came from a Google ad (has a click ID) moves into a stage, the mapped conversion is uploaded once.</p>
                </div>
                <div class="divide-y divide-gray-50">
                    @foreach($stages as $stage)
                        <div class="p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                            <div class="md:col-span-3 flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full" style="background-color: {{ $stage->color }}"></span>
                                <span class="text-sm font-medium text-gray-800">{{ $stage->name }}</span>
                            </div>
                            <div class="md:col-span-5">
                                <select name="stages[{{ $stage->id }}][action]" class="input-field text-sm">
                                    <option value="">— No conversion —</option>
                                    @foreach($actions as $a)
                                        <option value="{{ $a['resource_name'] }}" {{ $stage->google_conversion_action === $a['resource_name'] ? 'selected' : '' }}>{{ $a['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <input type="number" step="0.01" min="0" name="stages[{{ $stage->id }}][multiplier]" value="{{ $stage->google_value_multiplier ?? 1 }}" class="input-field text-sm" title="Value multiplier applied to the lead's deal value">
                            </div>
                            <label class="md:col-span-2 flex items-center gap-2 text-sm text-gray-600">
                                <input type="checkbox" name="stages[{{ $stage->id }}][enabled]" value="1" {{ $stage->google_event_enabled ? 'checked' : '' }} class="rounded text-blue-600"> Enabled
                            </label>
                        </div>
                    @endforeach
                </div>
                <div class="p-4 border-t border-gray-100"><button type="submit" class="btn-primary btn-sm"><x-icon name="database" class="h-4 w-4 inline" /> Save Mapping</button></div>
            </form>

            <!-- Recent uploads -->
            <div class="card mb-6">
                <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-800"><x-icon name="clock" class="h-4 w-4 inline" /> Recent Uploads</h3>
                    @if($stats['failed'])
                        <form method="POST" action="{{ route('google-conversions.retry-failed') }}">@csrf
                            <button class="btn-secondary btn-sm"><x-icon name="sync" class="h-4 w-4 inline" /> Retry failed</button>
                        </form>
                    @endif
                </div>
                <div class="divide-y divide-gray-50">
                    @forelse($events as $e)
                        <div class="p-4 flex items-center justify-between text-sm">
                            <div>
                                <p class="font-medium text-gray-800">@include('partials.lead-link', ['lead' => $e->lead, 'class' => 'font-medium text-gray-800']){{ $e->lead ? '' : 'Lead #'.$e->lead_id }} → {{ $e->conversion_action_name ?? 'conversion' }}</p>
                                <p class="text-xs text-gray-400">{{ $e->pipelineStage?->name }} · {{ $e->created_at->diffForHumans() }}</p>
                                @if($e->error_message)<p class="text-xs text-red-500">{{ $e->error_message }}</p>@endif
                            </div>
                            <span class="badge {{ $e->status === 'sent' ? 'badge-green' : ($e->status === 'failed' ? 'badge-red' : 'badge-gray') }}">{{ ucfirst($e->status) }}</span>
                        </div>
                    @empty
                        <p class="p-6 text-center text-sm text-gray-400">No conversions uploaded yet.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
