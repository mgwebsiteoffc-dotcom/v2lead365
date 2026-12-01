<x-super-admin-layout>
    <x-slot:title>{{ $organization->name }}</x-slot:title>

    <a href="{{ route('super.organizations.index') }}" class="text-sm text-gray-400 hover:text-gray-200 mb-4 inline-block">← Back</a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Info -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h2 class="text-xl font-bold text-white">{{ $organization->name }}</h2>
                        <p class="text-gray-400 text-sm">{{ config('leadflow.industries.' . $organization->industry, $organization->industry) }}</p>
                        <p class="text-gray-500 text-xs mt-1">
                            {{ $organization->city }}, {{ $organization->state }} •
                            {{ $organization->phone }} •
                            {{ $organization->email }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('super.organizations.impersonate', $organization) }}">
                            @csrf
                            <button class="px-3 py-1.5 bg-yellow-600 text-white rounded-lg text-xs font-medium hover:bg-yellow-700">
                                🎭 Login As
                            </button>
                        </form>
                        <form method="POST" action="{{ route('super.organizations.toggle', $organization) }}">
                            @csrf @method('PATCH')
                            <button class="px-3 py-1.5 {{ $organization->is_active ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700' }} text-white rounded-lg text-xs font-medium">
                                {{ $organization->is_active ? '⏸️ Deactivate' : '▶️ Activate' }}
                            </button>
                        </form>
                    </div>
                </div>

                @php
                    $limits = $organization->getPlanLimits();
                    $usage = [
                        ['📥', 'Leads', $organization->leads_count, $limits['leads_limit'] ?? -1],
                        ['👥', 'Users', $organization->users_count, $limits['users_limit'] ?? -1],
                        ['📋', 'Forms', $organization->forms_count, $limits['forms_limit'] ?? -1],
                        ['🖼️', 'Widgets', $organization->widgets_count, $limits['widgets_limit'] ?? -1],
                    ];
                @endphp
                <p class="text-xs text-gray-500 mb-2">Usage on <strong class="text-gray-300">{{ ucfirst($organization->plan ?: 'free') }}</strong> plan</p>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    @foreach($usage as [$icon, $label, $count, $limit])
                        @php
                            $unlimited = $limit < 0;
                            $pct = $unlimited ? 0 : ($limit > 0 ? min(100, round($count / $limit * 100)) : 100);
                            $bar = $pct >= 100 ? 'bg-red-500' : ($pct >= 80 ? 'bg-yellow-500' : 'bg-blue-500');
                        @endphp
                        <div class="bg-gray-700/50 rounded-lg p-3 text-center">
                            <span class="text-lg">{{ $icon }}</span>
                            <p class="text-xl font-bold text-white mt-1">
                                {{ number_format($count) }}<span class="text-sm font-medium text-gray-400"> / {{ $unlimited ? 'Unlimited' : number_format($limit) }}</span>
                            </p>
                            <p class="text-xs text-gray-400">{{ $label }}</p>
                            @unless($unlimited)
                                <div class="w-full bg-gray-600 rounded-full h-1.5 mt-2">
                                    <div class="h-1.5 rounded-full {{ $bar }}" style="width: {{ $pct }}%"></div>
                                </div>
                            @endunless
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Change Plan -->
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <h3 class="font-semibold text-white mb-3">📦 Change Plan</h3>
                <form method="POST" action="{{ route('super.organizations.change-plan', $organization) }}" class="flex gap-3 items-end">
                    @csrf @method('PATCH')
                    <div class="flex-1">
                        <label class="text-xs text-gray-400">Plan</label>
                        <select name="plan" class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-200 text-sm">
                            @foreach(\App\Models\SubscriptionPlan::orderBy('sort_order')->pluck('name', 'plan_key') as $plan => $planName)
                                <option value="{{ $plan }}" {{ $organization->plan === $plan ? 'selected' : '' }}>
                                    {{ $planName }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-28">
                        <label class="text-xs text-gray-400">Duration (days)</label>
                        <input type="number" name="duration_days" value="30" min="1" max="365"
                               class="w-full px-3 py-2 bg-gray-700 border border-gray-600 rounded-xl text-gray-200 text-sm">
                    </div>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-sm font-medium hover:bg-blue-700">
                        Update Plan
                    </button>
                </form>
                <p class="text-xs text-gray-500 mt-2">
                    Current: <strong class="text-gray-300">{{ ucfirst($organization->plan) }}</strong>
                    @if($organization->plan_expires_at)
                        • Expires: {{ $organization->plan_expires_at->format('d M Y') }}
                    @endif
                </p>
            </div>

            <!-- Team Members -->
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <h3 class="font-semibold text-white mb-3">👥 Team Members ({{ $users->count() }})</h3>
                <div class="space-y-2">
                    @foreach($users as $user)
                        <div class="flex items-center justify-between p-3 bg-gray-700/30 rounded-lg">
                            <div class="flex items-center gap-3">
                                <img src="{{ $user->avatar_url }}" class="w-8 h-8 rounded-full" alt="">
                                <div>
                                    <p class="text-sm font-medium text-gray-200">{{ $user->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $user->phone }} • {{ $user->email }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-medium px-2 py-0.5 rounded {{ match($user->role) {
                                    'admin' => 'bg-purple-900/50 text-purple-300',
                                    'manager' => 'bg-blue-900/50 text-blue-300',
                                    default => 'bg-gray-700 text-gray-400',
                                } }}">{{ ucfirst($user->role) }}</span>
                                @if(!$user->is_active)
                                    <span class="text-xs text-red-400">Inactive</span>
                                @endif
                                <span class="text-xs text-gray-500">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Invoices -->
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-white">🧾 Invoices</h3>
                    <a href="{{ route('super.invoices.index', ['organization_id' => $organization->id]) }}" class="text-xs text-blue-400 hover:text-blue-300">View all →</a>
                </div>
                @forelse($invoices as $invoice)
                    <div class="flex items-center justify-between p-3 bg-gray-700/30 rounded-lg mb-2">
                        <div>
                            <a href="{{ route('super.invoices.show', $invoice) }}" class="text-sm font-medium text-blue-400 hover:text-blue-300">{{ $invoice->invoice_number }}</a>
                            <p class="text-xs text-gray-500">{{ $invoice->plan_name }} ({{ ucfirst($invoice->billing_cycle) }}) • {{ $invoice->issued_at?->format('d M Y') }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-semibold text-gray-200">₹{{ number_format($invoice->total, 2) }}</span>
                            <a href="{{ route('super.invoices.download', $invoice) }}" class="text-xs text-gray-400 hover:text-white">📥 PDF</a>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No invoices yet.</p>
                @endforelse
            </div>

            <!-- Payments -->
            @if($payments->isNotEmpty())
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-6">
                    <h3 class="font-semibold text-white mb-3">💳 Payment History</h3>
                    <div class="space-y-2">
                        @foreach($payments as $payment)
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

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Quick Info -->
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                <h3 class="font-semibold text-white mb-3">ℹ️ Details</h3>
                <div class="space-y-2 text-sm">
                    @foreach([
                        ['ID', $organization->id],
                        ['Slug', $organization->slug],
                        ['GSTIN', $organization->gstin ?? '—'],
                        ['Website', $organization->website ?? '—'],
                        ['Created', $organization->created_at->format('d M Y')],
                    ] as [$label, $value])
                        <div class="flex justify-between">
                            <span class="text-gray-500">{{ $label }}</span>
                            <span class="text-gray-300 text-right max-w-[180px] truncate">{{ $value }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Leads per Month Chart (simple) -->
            @if(!empty($leadsPerMonth))
                <div class="bg-gray-800 border border-gray-700 rounded-xl p-5">
                    <h3 class="font-semibold text-white mb-3">📊 Leads / Month</h3>
                    <div class="space-y-2">
                        @php $maxLeads = max(1, max($leadsPerMonth)); @endphp
                        @foreach($leadsPerMonth as $month => $count)
                            <div>
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="text-gray-400">{{ $month }}</span>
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

            <!-- Danger Zone -->
            <div class="bg-gray-800 border border-red-900/50 rounded-xl p-5">
                <h3 class="font-semibold text-red-400 mb-2">⚠️ Danger Zone</h3>
                <form method="POST" action="{{ route('super.organizations.destroy', $organization) }}"
                      onsubmit="return confirm('PERMANENTLY DELETE {{ $organization->name }}? This cannot be undone!')">
                    @csrf @method('DELETE')
                    <button type="submit" class="w-full py-2 bg-red-900/30 border border-red-800 text-red-400 rounded-xl text-xs font-medium hover:bg-red-900/50">
                        🗑️ Permanently Delete Organization
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-super-admin-layout>