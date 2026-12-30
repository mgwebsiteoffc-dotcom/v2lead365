<x-super-admin-layout>
    <x-slot:title>{{ $organization->name }}</x-slot:title>

    @php
        $addons = $addonCatalog ?? \App\Support\AddonCatalog::all(false);
        $pendingCount = collect($addons)->keys()->filter(fn ($key) => $organization->addonRequestedAt($key) && !$organization->hasAddon($key))->count();
    @endphp

    <a href="{{ route('super.organizations.index') }}" class="inline-flex items-center gap-1.5 text-sm text-gray-400 hover:text-gray-200 mb-4">
        <x-icon name="arrow-right" class="w-4 h-4 rotate-180" /> Back to Organizations
    </a>

    {{-- Header: who they are, what they pay, what you can do --}}
    <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-bold text-white">{{ $organization->name }}</h2>
                    <span class="px-2 py-0.5 text-xs rounded-full font-medium {{ match ($organization->plan) {
                        'business' => 'bg-orange-900/50 text-orange-300',
                        'pro' => 'bg-purple-900/50 text-purple-300',
                        'starter' => 'bg-blue-900/50 text-blue-300',
                        default => 'bg-gray-700 text-gray-400',
                    } }}">{{ ucfirst($organization->plan ?: 'free') }} plan</span>
                    <span class="px-2 py-0.5 text-xs rounded-full font-medium {{ $organization->is_active ? 'bg-emerald-900/50 text-emerald-300' : 'bg-red-900/50 text-red-300' }}">{{ $organization->is_active ? 'Active' : 'Inactive' }}</span>
                    @if ($pendingCount > 0)
                        <a href="#addons" class="px-2 py-0.5 text-xs rounded-full font-medium bg-amber-900/50 text-amber-300 hover:bg-amber-900/70">{{ $pendingCount }} add-on request{{ $pendingCount > 1 ? 's' : '' }}</a>
                    @endif
                </div>
                <p class="text-sm text-gray-400 mt-2"><a href="{{ route('super.organizations.business', $organization) }}" class="hover:text-gray-200 underline decoration-dotted">{{ config('leadflow.industries.' . $organization->industry, $organization->industry) }}</a> • {{ $organization->city ?: '—' }}{{ $organization->state ? ', ' . $organization->state : '' }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ $organization->phone ?: '—' }} • {{ $organization->email ?: '—' }} • ID {{ $organization->id }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('super.invoices.index', ['organization_id' => $organization->id]) }}" class="px-3 py-2 bg-gray-700 hover:bg-gray-600 text-gray-200 rounded-xl text-xs font-medium">Invoices</a>
                <a href="{{ route('super.organizations.business', $organization) }}" class="px-3 py-2 bg-gray-700 hover:bg-gray-600 text-gray-200 rounded-xl text-xs font-medium">Business setup</a>
                <form method="POST" action="{{ route('super.organizations.impersonate', $organization) }}">
                    @csrf
                    <button type="submit" class="px-3 py-2 bg-yellow-600 hover:bg-yellow-700 text-white rounded-xl text-xs font-medium">Login as admin</button>
                </form>
                <form method="POST" action="{{ route('super.organizations.toggle', $organization) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="px-3 py-2 rounded-xl text-xs font-medium text-white {{ $organization->is_active ? 'bg-red-600 hover:bg-red-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">{{ $organization->is_active ? 'Deactivate' : 'Activate' }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            {{-- Plan --}}
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <h3 class="font-semibold text-white mb-4">Plan</h3>
                <form method="POST" action="{{ route('super.organizations.change-plan', $organization) }}" class="flex flex-wrap items-end gap-3 mb-5">
                    @csrf @method('PATCH')
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Change plan</label>
                        <select name="plan" class="px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-200 text-sm">
                            @foreach (\App\Models\SubscriptionPlan::orderBy('sort_order')->pluck('name', 'plan_key') as $plan => $planName)
                                <option value="{{ $plan }}" {{ $organization->plan === $plan ? 'selected' : '' }}>{{ $planName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Duration (days)</label>
                        <input type="number" name="duration_days" value="30" min="1" max="365" class="w-28 px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-200 text-sm">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-medium">Update plan</button>
                </form>

                @php
                    $limits = $organization->getPlanLimits();
                    $usage = [
                        ['Leads', $organization->leads_count, $limits['leads_limit'] ?? -1],
                        ['Users', $organization->users_count, $limits['users_limit'] ?? -1],
                        ['Forms', $organization->forms_count, $limits['forms_limit'] ?? -1],
                        ['Widgets', $organization->widgets_count, $limits['widgets_limit'] ?? -1],
                    ];
                @endphp
                <p class="text-xs text-gray-500 mb-2">
                    Usage on the <strong class="text-gray-300">{{ ucfirst($organization->plan ?: 'free') }}</strong> plan
                    @if ($organization->plan_expires_at)
                        • expires {{ $organization->plan_expires_at->format('d M Y') }}
                    @endif
                </p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    @foreach ($usage as [$label, $count, $limit])
                        @php
                            $unlimited = $limit < 0;
                            $pct = $unlimited ? 0 : ($limit > 0 ? min(100, round($count / $limit * 100)) : 100);
                            $bar = $pct >= 100 ? 'bg-red-500' : ($pct >= 80 ? 'bg-yellow-500' : 'bg-blue-500');
                        @endphp
                        <div class="bg-gray-700/40 rounded-lg p-3 text-center">
                            <p class="text-xl font-bold text-white">{{ number_format($count) }}<span class="text-sm font-medium text-gray-400"> / {{ $unlimited ? '∞' : number_format($limit) }}</span></p>
                            <p class="text-xs text-gray-400">{{ $label }}</p>
                            @unless ($unlimited)
                                <div class="w-full bg-gray-600 rounded-full h-1.5 mt-2">
                                    <div class="h-1.5 rounded-full {{ $bar }}" style="width: {{ $pct }}%"></div>
                                </div>
                            @endunless
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Feature modules — on/off for this customer (grouped like the sidebar) --}}
            <div id="modules" class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <h3 class="font-semibold text-white">Feature modules</h3>
                    <span class="text-xs text-gray-500">What this customer can use. Inside the app, their admin decides who sees what (Settings → Team access). <a href="{{ route('super.modules.index') }}" class="text-blue-300 hover:underline">Platform-wide switches</a></span>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ((array) config('leadflow.menu_groups', []) as $group)
                        <div class="rounded-lg border border-gray-700/60 bg-gray-900/40 p-3">
                            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-gray-500">{{ $group['label'] }}</p>
                            <div class="space-y-1.5">
                                @foreach ($group['modules'] ?? [] as $key)
                                    @php
                                        $module = config("leadflow.modules.{$key}");
                                        $platformOn = \App\Support\PlatformModules::isEnabled($key);
                                    @endphp
                                    @if (is_array($module) && ($module['status'] ?? 'live') === 'live')
                                        <form method="POST" action="{{ route('super.organizations.toggle-module', ['organization' => $organization, 'module' => $key]) }}" class="flex items-center justify-between gap-2">
                                            @csrf @method('PATCH')
                                            <span class="text-sm {{ $organization->hasModule($key) ? 'text-gray-200' : 'text-gray-500 line-through' }}">{{ $module['label'] }}</span>
                                            @if ($platformOn)
                                                <button type="submit" class="rounded-md px-2 py-1 text-xs font-medium {{ $organization->hasModule($key) ? 'bg-emerald-600/20 text-emerald-300' : 'bg-gray-700 text-gray-300 hover:bg-gray-600' }}">
                                                    {{ $organization->hasModule($key) ? 'On' : 'Off' }}
                                                </button>
                                            @else
                                                <span class="rounded-md bg-gray-700 px-2 py-1 text-xs text-gray-400">Off for all</span>
                                            @endif
                                        </form>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Add-ons --}}
            <div id="addons" class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                    <h3 class="font-semibold text-white">Add-ons</h3>
                    <span class="text-xs text-gray-500">Monthly extras on top of the plan</span>
                </div>

                @foreach ($addons as $key => $addon)
                    @php
                        $label = (string) ($addon['label'] ?? ucfirst(str_replace('_', ' ', $key)));
                        $price = '₹' . number_format((float) ($addon['price'] ?? 0)) . '/' . ($addon['period'] ?? 'month');
                        $state = $organization->addonState($key);
                        $enabled = $state['enabled'] === true;
                        $inPlan = $organization->planIncludesAddon($key);
                        $requestedAt = $organization->addonRequestedAt($key);
                        $since = $state['since'] ?? null;
                        $expiresAt = $organization->addonExpiresAt($key);
                        $expired = !empty($state['expired']);
                    @endphp
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 py-4 border-t border-gray-700/50">
                        <div>
                            <p class="text-sm font-medium text-white">
                                <x-icon name="{{ $addon['icon'] ?? 'package' }}" class="w-4 h-4 inline mr-1.5 -mt-0.5 text-gray-400" />{{ $label }}
                                <span class="text-gray-400 font-normal">· {{ $price }}</span>
                            </p>
                            <p class="text-xs text-gray-400 mt-1">
                                @if ($inPlan)
                                    <span class="text-emerald-400">Included in this plan package</span> — no extra charge.
                                @elseif ($enabled)
                                    <span class="text-emerald-400">Active</span>{{ $since ? ' since ' . \Illuminate\Support\Carbon::parse($since)->format('d M Y') : '' }}{{ $expiresAt ? ', renews ' . $expiresAt->format('d M Y') : '' }}{{ !empty($state['payment_id']) ? ' (paid)' : ' (granted manually)' }} — the customer can open it from the sidebar.gns.
                                @elseif ($expired)
                                    <span class="text-red-400">Expired {{ $expiresAt?->format('d M Y') }}</span> — the customer sees the renewal option in the marketplace; switch it on here once an offline payment is confirmed.
                                @elseif ($requestedAt)
                                    <span class="text-amber-400">Requested {{ \Illuminate\Support\Carbon::parse($requestedAt)->diffForHumans() }}</span> — enable it once the payment of {{ $price }} is confirmed.
                                @else
                                    <span class="text-gray-500">Not active</span> — the customer can buy it from the Add-ons marketplace or ask for it.
                                @endif
                            </p>
                        </div>
                        @unless ($inPlan)
                            <form method="POST" action="{{ route('super.organizations.toggle-addon', ['organization' => $organization, 'addon' => $key]) }}">
                                @csrf @method('PATCH')
                                <button type="submit"
                                        @if ($enabled) onclick="return confirm({{ \Illuminate\Support\Js::from('Switch off ' . $label . ' for ' . $organization->name . '? The customer will lose access immediately.') }})" @endif
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium text-white {{ $enabled ? 'bg-gray-600 hover:bg-red-600' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                                    <x-icon name="{{ $enabled ? 'toggle-off' : 'toggle-on' }}" class="w-3.5 h-3.5" /> {{ $enabled ? 'Disable' : 'Enable add-on' }}
                                </button>
                            </form>
                        @endunless
                    </div>
                @endforeach
            </div>

            {{-- Team --}}
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <h3 class="font-semibold text-white mb-4">Team members ({{ $users->count() }})</h3>
                <div class="space-y-2">
                    @forelse ($users as $user)
                        <div class="flex items-center justify-between p-3 bg-gray-700/30 rounded-lg">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full bg-gray-600 text-xs font-bold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-gray-200 truncate">{{ $user->name }}</p>
                                    <p class="text-xs text-gray-500 truncate">{{ $user->phone ?: '—' }} • {{ $user->email }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="text-xs font-medium px-2 py-0.5 rounded {{ match ($user->role) {
                                    'admin' => 'bg-purple-900/50 text-purple-300',
                                    'manager' => 'bg-blue-900/50 text-blue-300',
                                    default => 'bg-gray-700 text-gray-400',
                                } }}">{{ ucfirst($user->role) }}</span>
                                @if (! $user->is_active)
                                    <span class="text-xs text-red-400">Inactive</span>
                                @endif
                                <span class="text-xs text-gray-500">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No users yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- Invoices --}}
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-white">Invoices</h3>
                    <a href="{{ route('super.invoices.index', ['organization_id' => $organization->id]) }}" class="text-xs text-blue-400 hover:text-blue-300">View all</a>
                </div>
                <div class="space-y-2">
                    @forelse ($invoices as $invoice)
                        <div class="flex items-center justify-between p-3 bg-gray-700/30 rounded-lg">
                            <div>
                                <a href="{{ route('super.invoices.show', $invoice) }}" class="text-sm font-medium text-blue-400 hover:text-blue-300">{{ $invoice->invoice_number }}</a>
                                <p class="text-xs text-gray-500">{{ $invoice->plan_name }} ({{ ucfirst($invoice->billing_cycle) }}) • {{ $invoice->issued_at?->format('d M Y') }}</p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-semibold text-gray-200">₹{{ number_format($invoice->total, 2) }}</span>
                                <a href="{{ route('super.invoices.download', $invoice) }}" class="text-xs text-gray-400 hover:text-white inline-flex items-center gap-1"><x-icon name="download" class="w-3.5 h-3.5" /> PDF</a>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No invoices yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- Payments --}}
            @if ($payments->isNotEmpty())
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                    <h3 class="font-semibold text-white mb-4">Payment history</h3>
                    <div class="space-y-2">
                        @foreach ($payments as $payment)
                            <div class="flex items-center justify-between p-3 bg-gray-700/30 rounded-lg">
                                <div>
                                    <p class="text-sm text-gray-300">{{ $payment->description }}</p>
                                    <p class="text-xs text-gray-500">{{ $payment->razorpay_payment_id }} • {{ $payment->paid_at?->format('d M Y') }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-semibold text-gray-200">₹{{ number_format($payment->amount) }}</p>
                                    <span class="text-xs {{ $payment->status === 'captured' ? 'text-green-400' : 'text-red-400' }}">{{ ucfirst($payment->status) }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Sidebar --}}
        <div class="space-y-6">
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <h3 class="font-semibold text-white mb-3">Details</h3>
                <div class="space-y-2 text-sm">
                    @foreach ([
                        'Slug' => $organization->slug,
                        'GSTIN' => $organization->gstin ?? '—',
                        'Website' => $organization->website ?? '—',
                        'Created' => $organization->created_at->format('d M Y'),
                    ] as $label => $value)
                        <div class="flex justify-between gap-3">
                            <span class="text-gray-500">{{ $label }}</span>
                            <span class="text-gray-300 text-right max-w-[180px] truncate">{{ $value }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            @if (! empty($leadsPerMonth))
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                    <h3 class="font-semibold text-white mb-3">Leads per month</h3>
                    @php $maxLeads = max(1, max($leadsPerMonth)); @endphp
                    <div class="space-y-2">
                        @foreach ($leadsPerMonth as $month => $count)
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="text-gray-400">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->format('M Y') }}</span>
                                    <span class="text-gray-300">{{ $count }}</span>
                                </div>
                                <div class="w-full bg-gray-700 rounded-full h-2">
                                    <div class="h-2 rounded-full bg-blue-500" style="width: {{ ($count / $maxLeads) * 100 }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="bg-gray-800 border border-red-900/50 rounded-xl p-5">
                <h3 class="font-semibold text-red-400 mb-2">Danger zone</h3>
                <form method="POST" action="{{ route('super.organizations.destroy', $organization) }}"
                      onsubmit="return confirm('PERMANENTLY DELETE {{ $organization->name }}? This cannot be undone!')">
                    @csrf @method('DELETE')
                    <button type="submit" class="w-full py-2 bg-red-900/30 border border-red-800 text-red-400 rounded-xl text-xs font-medium hover:bg-red-900/50">
                        Permanently delete organization
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-super-admin-layout>
