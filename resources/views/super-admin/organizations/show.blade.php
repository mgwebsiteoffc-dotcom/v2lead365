<x-super-admin-layout>
    <x-slot:title>{{ $organization->name }}</x-slot:title>

    @php
        $planKey = (string) ($organization->plan ?: 'free');
        $planBadge = match ($planKey) {
            'business' => 'bg-orange-900/50 text-orange-300 ring-orange-700/40',
            'pro' => 'bg-purple-900/50 text-purple-300 ring-purple-700/40',
            'starter' => 'bg-blue-900/50 text-blue-300 ring-blue-700/40',
            default => 'bg-gray-700 text-gray-300 ring-gray-600/40',
        };
        $initials = collect(preg_split('/\s+/', trim((string) $organization->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
        $addons = (array) config('leadflow.addons', []);
        $pendingRequests = collect($addons)->keys()
            ->filter(fn ($key) => $organization->addonRequestedAt($key) && !$organization->hasAddon($key))
            ->values();
    @endphp

    <a href="{{ route('super.organizations.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-gray-400 hover:text-gray-200">
        <x-icon name="arrow-right" class="h-4 w-4 rotate-180" /> Back to Organizations
    </a>

    {{-- Profile header --}}
    <div class="mb-6 overflow-hidden rounded-xl border border-gray-700 bg-gray-800">
        <div class="h-1.5 bg-gradient-to-r from-blue-500 via-purple-500 to-emerald-500"></div>
        <div class="flex flex-col gap-5 p-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex min-w-0 items-start gap-4">
                <span class="flex h-14 w-14 flex-shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-blue-600 to-purple-600 text-lg font-bold text-white">{{ $initials ?: '?' }}</span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-bold text-white">{{ $organization->name }}</h2>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $planBadge }}">{{ ucfirst($planKey) }} plan</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $organization->is_active ? 'bg-emerald-900/50 text-emerald-300 ring-emerald-700/40' : 'bg-red-900/50 text-red-300 ring-red-700/40' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $organization->is_active ? 'bg-emerald-400' : 'bg-red-500' }}"></span>
                            {{ $organization->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        @if ($pendingRequests->isNotEmpty())
                            <a href="#addons" class="inline-flex items-center gap-1 rounded-full bg-amber-900/50 px-2.5 py-0.5 text-xs font-medium text-amber-300 ring-1 ring-inset ring-amber-700/40 hover:bg-amber-900/70">
                                <x-icon name="bell" class="h-3 w-3" /> {{ $pendingRequests->count() }} add-on request{{ $pendingRequests->count() > 1 ? 's' : '' }}
                            </a>
                        @endif
                    </div>
                    <p class="mt-1 text-sm text-gray-400">{{ config('leadflow.industries.' . $organization->industry, $organization->industry) }}</p>
                    <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500">
                        <span class="inline-flex items-center gap-1"><x-icon name="pin" class="h-3.5 w-3.5" />{{ $organization->city ?: '—' }}{{ $organization->state ? ', ' . $organization->state : '' }}</span>
                        <span class="inline-flex items-center gap-1"><x-icon name="phone" class="h-3.5 w-3.5" />{{ $organization->phone ?: '—' }}</span>
                        <span class="inline-flex items-center gap-1"><x-icon name="mail" class="h-3.5 w-3.5" />{{ $organization->email ?: '—' }}</span>
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('super.invoices.index', ['organization_id' => $organization->id]) }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-600 px-3.5 py-2 text-xs font-semibold text-gray-200 hover:bg-gray-700">
                    <x-icon name="receipt" class="h-4 w-4" /> Invoices
                </a>
                <form method="POST" action="{{ route('super.organizations.impersonate', $organization) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-yellow-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-yellow-500">
                        <x-icon name="log-in" class="h-4 w-4" /> Login as admin
                    </button>
                </form>
                <form method="POST" action="{{ route('super.organizations.toggle', $organization) }}">
                    @csrf @method('PATCH')
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold text-white {{ $organization->is_active ? 'bg-red-600 hover:bg-red-500' : 'bg-emerald-600 hover:bg-emerald-500' }}">
                        <x-icon name="power" class="h-4 w-4" /> {{ $organization->is_active ? 'Deactivate' : 'Activate' }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Main column --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Plan & usage --}}
            <section class="rounded-xl border border-gray-700 bg-gray-800 p-6">
                @php
                    $limits = $organization->getPlanLimits();
                    $usage = [
                        ['users', 'Leads', $organization->leads_count, $limits['leads_limit'] ?? -1],
                        ['user-check', 'Users', $organization->users_count, $limits['users_limit'] ?? -1],
                        ['form', 'Forms', $organization->forms_count, $limits['forms_limit'] ?? -1],
                        ['popup', 'Widgets', $organization->widgets_count, $limits['widgets_limit'] ?? -1],
                    ];
                @endphp
                <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-900/40 text-blue-300"><x-icon name="star" class="h-5 w-5" /></span>
                        <div>
                            <h3 class="font-semibold text-white">Plan &amp; usage</h3>
                            <p class="text-xs text-gray-400">
                                Current: <strong class="text-gray-200">{{ ucfirst($planKey) }}</strong>
                                @if ($organization->plan_expires_at)
                                    · expires {{ $organization->plan_expires_at->format('d M Y') }}
                                @endif
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('super.organizations.change-plan', $organization) }}" class="flex flex-wrap items-end gap-2">
                        @csrf @method('PATCH')
                        <div>
                            <label for="plan" class="mb-1 block text-xs text-gray-400">Change plan</label>
                            <select id="plan" name="plan" class="rounded-xl border border-gray-600 bg-gray-700 px-3 py-2 text-sm text-gray-200 focus:border-blue-500 focus:outline-none">
                                @foreach (\App\Models\SubscriptionPlan::orderBy('sort_order')->pluck('name', 'plan_key') as $plan => $planName)
                                    <option value="{{ $plan }}" {{ $organization->plan === $plan ? 'selected' : '' }}>{{ $planName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="duration_days" class="mb-1 block text-xs text-gray-400">Days</label>
                            <input id="duration_days" type="number" name="duration_days" value="30" min="1" max="365"
                                   class="w-24 rounded-xl border border-gray-600 bg-gray-700 px-3 py-2 text-sm text-gray-200 focus:border-blue-500 focus:outline-none">
                        </div>
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-blue-500">
                            <x-icon name="check" class="h-4 w-4" /> Update
                        </button>
                    </form>
                </div>

                <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                    @foreach ($usage as [$usageIcon, $label, $count, $limit])
                        @php
                            $unlimited = $limit < 0;
                            $pct = $unlimited ? 0 : ($limit > 0 ? min(100, round($count / $limit * 100)) : 100);
                            $bar = $pct >= 100 ? 'bg-red-500' : ($pct >= 80 ? 'bg-yellow-500' : 'bg-blue-500');
                            $tone = $pct >= 100 ? 'text-red-300 bg-red-900/40' : ($pct >= 80 ? 'text-yellow-300 bg-yellow-900/40' : 'text-blue-300 bg-blue-900/40');
                        @endphp
                        <div class="rounded-lg border border-gray-700/60 bg-gray-700/30 p-3">
                            <div class="flex items-center justify-between">
                                <span class="flex h-7 w-7 items-center justify-center rounded-md {{ $tone }}"><x-icon :name="$usageIcon" class="h-4 w-4" /></span>
                                <span class="text-xs text-gray-400">{{ $label }}</span>
                            </div>
                            <p class="mt-2 text-xl font-bold text-white">
                                {{ number_format($count) }}<span class="text-xs font-medium text-gray-400"> / {{ $unlimited ? 'Unlimited' : number_format($limit) }}</span>
                            </p>
                            @unless ($unlimited)
                                <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-gray-600">
                                    <div class="h-1.5 rounded-full {{ $bar }}" style="width: {{ $pct }}%"></div>
                                </div>
                            @endunless
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Add-ons --}}
            <section id="addons" class="scroll-mt-6 rounded-xl border border-gray-700 bg-gray-800 p-6">
                <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-900/40 text-amber-300"><x-icon name="megaphone" class="h-5 w-5" /></span>
                        <div>
                            <h3 class="font-semibold text-white">Add-ons</h3>
                            <p class="text-xs text-gray-400">Paid extras switched on for this organization in addition to its plan.</p>
                        </div>
                    </div>
                    @if ($pendingRequests->isNotEmpty())
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-900/50 px-2.5 py-1 text-xs font-medium text-amber-300 ring-1 ring-inset ring-amber-700/40">
                            <x-icon name="bell" class="h-3.5 w-3.5" /> {{ $pendingRequests->count() }} request{{ $pendingRequests->count() > 1 ? 's' : '' }} pending
                        </span>
                    @endif
                </div>

                <ul class="space-y-3">
                    @foreach ($addons as $key => $addon)
                        @php
                            $label = (string) ($addon['label'] ?? ucfirst(str_replace('_', ' ', $key)));
                            $price = (float) ($addon['price'] ?? 0);
                            $period = (string) ($addon['period'] ?? 'month');
                            $enabled = $organization->addonEnabled($key);
                            $inPlan = $organization->hasExplicitIntegration($key);
                            $active = $enabled || $inPlan;
                            $requestedAt = $organization->addonRequestedAt($key);
                            $since = $organization->addons()[$key]['since'] ?? null;
                        @endphp
                        <li class="rounded-xl border p-4 {{ $active ? 'border-emerald-800/60 bg-emerald-900/10' : 'border-gray-700 bg-gray-700/20' }}">
                            <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-lg {{ $active ? 'bg-emerald-900/50 text-emerald-300' : 'bg-gray-700 text-gray-400' }}">
                                        <x-icon :name="($addon['icon'] ?? 'package')" class="h-5 w-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="font-semibold text-white">{{ $label }}</p>
                                            @if ($active)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-900/50 px-2 py-0.5 text-xs font-medium text-emerald-300 ring-1 ring-inset ring-emerald-700/40">
                                                    <x-icon name="check-circle" class="h-3 w-3" /> {{ $enabled ? 'Enabled' : 'Included in plan' }}
                                                </span>
                                            @elseif ($requestedAt)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-900/50 px-2 py-0.5 text-xs font-medium text-amber-300 ring-1 ring-inset ring-amber-700/40">
                                                    <x-icon name="clock" class="h-3 w-3" /> Requested {{ \Illuminate\Support\Carbon::parse($requestedAt)->diffForHumans() }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 rounded-full bg-gray-700 px-2 py-0.5 text-xs font-medium text-gray-400 ring-1 ring-inset ring-gray-600/40">
                                                    <x-icon name="lock" class="h-3 w-3" /> Not enabled
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-1 text-xs leading-5 text-gray-400">{{ $addon['summary'] ?? '' }}</p>
                                        @if (!empty($addon['features']))
                                            <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1">
                                                @foreach ((array) $addon['features'] as $feature)
                                                    <li class="inline-flex items-center gap-1 text-xs text-gray-500"><x-icon name="check" class="h-3 w-3 text-emerald-500" />{{ $feature }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                        @if ($since)
                                            <p class="mt-2 text-xs text-gray-500">Enabled on {{ \Illuminate\Support\Carbon::parse($since)->format('d M Y') }}</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-row items-center justify-between gap-3 md:flex-col md:items-end">
                                    <div class="text-right">
                                        <p class="text-lg font-bold text-white">₹{{ number_format($price) }}<span class="text-xs font-medium text-gray-400">/{{ $period }}</span></p>
                                        <p class="text-xs text-gray-500">{{ $inPlan ? 'No extra charge on this plan' : 'Additional to plan' }}</p>
                                    </div>
                                    @unless ($inPlan)
                                        <form method="POST" action="{{ route('super.organizations.toggle-addon', ['organization' => $organization, 'addon' => $key]) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit"
                                                    @if ($enabled)
                                                        onclick="return confirm({{ \Illuminate\Support\Js::from('Disable ' . $label . ' for ' . $organization->name . '? The customer will lose access immediately.') }})"
                                                    @endif
                                                    class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold text-white {{ $enabled ? 'bg-gray-600 hover:bg-red-600' : 'bg-emerald-600 hover:bg-emerald-500' }}">
                                                <x-icon :name="$enabled ? 'toggle-off' : 'toggle-on'" class="h-4 w-4" /> {{ $enabled ? 'Disable' : 'Enable add-on' }}
                                            </button>
                                        </form>
                                    @endunless
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if ($pendingRequests->isNotEmpty())
                    <div class="mt-4 rounded-xl border border-amber-800/50 bg-amber-900/10 p-4">
                        <p class="flex items-center gap-2 text-xs font-semibold text-amber-200"><x-icon name="info" class="h-4 w-4" /> How to handle a request</p>
                        <ol class="mt-2 list-decimal space-y-1 pl-5 text-xs leading-5 text-amber-100/80">
                            <li>Confirm the payment of ₹{{ number_format((float) config('leadflow.addons.whatsapp_ads.price', 1999)) }}/month with the customer (the request is also logged under <a href="{{ route('super.support.index') }}" class="font-semibold text-amber-200 underline decoration-amber-500/50 hover:text-white">Support</a> as a billing ticket).</li>
                            <li>Press <strong>Enable add-on</strong> — access opens immediately for the whole workspace.</li>
                            <li>Customers see a "Restricted" screen with the price and a request button until it is enabled.</li>
                        </ol>
                    </div>
                @endif
            </section>

            {{-- Team members --}}
            <section class="rounded-xl border border-gray-700 bg-gray-800 p-6">
                <div class="mb-4 flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-purple-900/40 text-purple-300"><x-icon name="users" class="h-5 w-5" /></span>
                    <div>
                        <h3 class="font-semibold text-white">Team members <span class="ml-1 rounded-full bg-gray-700 px-2 py-0.5 text-xs font-medium text-gray-300">{{ $users->count() }}</span></h3>
                        <p class="text-xs text-gray-400">Seats on this workspace and their last login.</p>
                    </div>
                </div>
                <ul class="divide-y divide-gray-700/50 rounded-lg border border-gray-700/60">
                    @forelse ($users as $user)
                        <li class="flex items-center justify-between gap-3 p-3">
                            <div class="flex min-w-0 items-center gap-3">
                                @if ($user->avatar_url)
                                    <img src="{{ $user->avatar_url }}" class="h-9 w-9 flex-shrink-0 rounded-full object-cover" alt="">
                                @else
                                    <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-purple-600 to-blue-600 text-xs font-bold text-white">
                                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-100">{{ $user->name }}</p>
                                    <p class="truncate text-xs text-gray-500">{{ $user->phone ?: '—' }} · {{ $user->email }}</p>
                                </div>
                            </div>
                            <div class="flex flex-shrink-0 items-center gap-2">
                                <span class="rounded-md px-2 py-0.5 text-xs font-medium {{ match ($user->role) {
                                    'admin' => 'bg-purple-900/50 text-purple-300',
                                    'manager' => 'bg-blue-900/50 text-blue-300',
                                    default => 'bg-gray-700 text-gray-400',
                                } }}">{{ ucfirst($user->role) }}</span>
                                @if (! $user->is_active)
                                    <span class="rounded-md bg-red-900/50 px-2 py-0.5 text-xs text-red-300">Inactive</span>
                                @endif
                                <span class="inline-flex items-center gap-1 text-xs text-gray-500"><x-icon name="clock" class="h-3 w-3" />{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</span>
                            </div>
                        </li>
                    @empty
                        <li class="p-6 text-center text-sm text-gray-500">No users yet.</li>
                    @endforelse
                </ul>
            </section>

            {{-- Invoices --}}
            <section class="rounded-xl border border-gray-700 bg-gray-800 p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-900/40 text-blue-300"><x-icon name="receipt" class="h-5 w-5" /></span>
                        <div>
                            <h3 class="font-semibold text-white">Recent invoices</h3>
                            <p class="text-xs text-gray-400">Plan subscriptions and add-on charges issued to this organization.</p>
                        </div>
                    </div>
                    <a href="{{ route('super.invoices.index', ['organization_id' => $organization->id]) }}" class="inline-flex items-center gap-1 text-xs font-medium text-blue-400 hover:text-blue-300">View all <x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
                </div>
                <ul class="divide-y divide-gray-700/50 rounded-lg border border-gray-700/60">
                    @forelse ($invoices as $invoice)
                        <li class="flex items-center justify-between gap-3 p-3">
                            <div class="min-w-0">
                                <a href="{{ route('super.invoices.show', $invoice) }}" class="text-sm font-medium text-blue-400 hover:text-blue-300">{{ $invoice->invoice_number }}</a>
                                <p class="truncate text-xs text-gray-500">{{ $invoice->plan_name }} ({{ ucfirst($invoice->billing_cycle) }}) · {{ $invoice->issued_at?->format('d M Y') }}</p>
                            </div>
                            <div class="flex flex-shrink-0 items-center gap-3">
                                <span class="font-semibold text-gray-100">₹{{ number_format($invoice->total, 2) }}</span>
                                <a href="{{ route('super.invoices.download', $invoice) }}" title="Download PDF" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 hover:bg-gray-700 hover:text-white">
                                    <x-icon name="download" class="h-4 w-4" />
                                </a>
                            </div>
                        </li>
                    @empty
                        <li class="p-6 text-center text-sm text-gray-500">No invoices yet.</li>
                    @endforelse
                </ul>
            </section>

            {{-- Payments --}}
            @if ($payments->isNotEmpty())
                <section class="rounded-xl border border-gray-700 bg-gray-800 p-6">
                    <div class="mb-4 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-900/40 text-emerald-300"><x-icon name="credit-card" class="h-5 w-5" /></span>
                        <div>
                            <h3 class="font-semibold text-white">Payment history</h3>
                            <p class="text-xs text-gray-400">Razorpay payments captured for this organization.</p>
                        </div>
                    </div>
                    <ul class="divide-y divide-gray-700/50 rounded-lg border border-gray-700/60">
                        @foreach ($payments as $payment)
                            <li class="flex items-center justify-between gap-3 p-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm text-gray-200">{{ $payment->description }}</p>
                                    <p class="truncate text-xs text-gray-500">{{ $payment->razorpay_payment_id }} · {{ $payment->paid_at?->format('d M Y') }}</p>
                                </div>
                                <div class="flex-shrink-0 text-right">
                                    <p class="font-semibold text-gray-100">₹{{ number_format($payment->amount) }}</p>
                                    <span class="text-xs {{ $payment->status === 'captured' ? 'text-emerald-400' : 'text-red-400' }}">{{ ucfirst($payment->status) }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        {{-- Sidebar --}}
        <div class="space-y-6">
            {{-- Details --}}
            <section class="rounded-xl border border-gray-700 bg-gray-800 p-5">
                <div class="mb-4 flex items-center gap-2.5">
                    <x-icon name="info" class="h-4 w-4 text-gray-400" />
                    <h3 class="font-semibold text-white">Details</h3>
                </div>
                <dl class="space-y-2.5 text-sm">
                    @foreach ([
                        'ID' => $organization->id,
                        'Slug' => $organization->slug,
                        'GSTIN' => $organization->gstin ?? '—',
                        'Website' => $organization->website ?? '—',
                        'Created' => $organization->created_at->format('d M Y'),
                    ] as $label => $value)
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-gray-500">{{ $label }}</dt>
                            <dd class="max-w-[170px] truncate text-right text-gray-200">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            {{-- Leads per month --}}
            @if (! empty($leadsPerMonth))
                <section class="rounded-xl border border-gray-700 bg-gray-800 p-5">
                    <div class="mb-4 flex items-center gap-2.5">
                        <x-icon name="chart" class="h-4 w-4 text-gray-400" />
                        <h3 class="font-semibold text-white">Leads per month</h3>
                    </div>
                    @php $maxLeads = max(1, max($leadsPerMonth)); @endphp
                    <ul class="space-y-2.5">
                        @foreach ($leadsPerMonth as $month => $count)
                            <li>
                                <div class="mb-1 flex justify-between text-xs">
                                    <span class="text-gray-400">{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->format('M Y') }}</span>
                                    <span class="text-gray-200">{{ $count }}</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-gray-700">
                                    <div class="h-2 rounded-full bg-gradient-to-r from-blue-500 to-purple-500" style="width: {{ ($count / $maxLeads) * 100 }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Danger zone --}}
            <section class="rounded-xl border border-red-900/50 bg-gray-800 p-5">
                <div class="mb-2 flex items-center gap-2.5">
                    <x-icon name="alert-triangle" class="h-4 w-4 text-red-400" />
                    <h3 class="font-semibold text-red-400">Danger zone</h3>
                </div>
                <p class="mb-3 text-xs text-gray-500">Deleting removes the organization, its users and every record that belongs to it. Prefer deactivating unless the account must be erased.</p>
                <form method="POST" action="{{ route('super.organizations.destroy', $organization) }}"
                      onsubmit="return confirm('PERMANENTLY DELETE {{ $organization->name }}? This cannot be undone!')">
                    @csrf @method('DELETE')
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-red-800 bg-red-900/30 px-4 py-2.5 text-xs font-semibold text-red-300 hover:bg-red-900/50">
                        <x-icon name="trash" class="h-4 w-4" /> Permanently delete organization
                    </button>
                </form>
            </section>
        </div>
    </div>
</x-super-admin-layout>
