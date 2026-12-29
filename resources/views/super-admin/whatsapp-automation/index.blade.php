<x-super-admin-layout>
    <x-slot:title>WhatsApp & Wallets</x-slot:title>

    <div x-data="{ adjustModal: false, adjustAiModal: false, adjustOrgId: null, adjustOrgName: '' }">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-6">
            <div class="min-w-0">
                <h2 class="text-xl font-bold text-white"><x-icon name="wallet" class="h-4 w-4 inline" /> WhatsApp Automation & Wallets</h2>
                <p class="text-sm text-gray-400">Curate the templates orgs can send from "Send WhatsApp" automations, set the per-message price, and manage org wallet balances.</p>
            </div>
        </div>

        @if(session('error'))
            <div class="mb-6 p-4 bg-red-900/30 border border-red-800 rounded-lg text-red-300 text-sm">{{ session('error') }}</div>
        @endif

        @if(!config('leadflow.whatsapp.whatify_api_key'))
            <div class="mb-6 p-4 bg-yellow-900/30 border border-yellow-800 rounded-lg text-yellow-300 text-sm">
                <x-icon name="alert-triangle" class="h-4 w-4 inline" /> <strong>WHATIFY_API_KEY</strong> is not set — the "Send WhatsApp" automation action will not send until the platform Whatify key is configured in the environment.
            </div>
        @endif

        <!-- Billing settings -->
        <div class="bg-gray-800 border border-gray-700 rounded-xl p-5 mb-6">
            <h3 class="font-semibold text-white mb-4">Billing Settings</h3>
            <form method="POST" action="{{ route('super.whatsapp-automation.update-settings') }}" class="flex flex-wrap items-end gap-4">
                @csrf
                <div>
                    <label class="block text-xs text-gray-400 mb-1">Price per message (₹)</label>
                    <input type="number" step="0.01" min="0" name="price_per_message"
                           value="{{ old('price_per_message', $setting->price_per_message) }}"
                           class="bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white w-40">
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-300 pb-2">
                    <input type="checkbox" name="is_active" value="1" {{ $setting->is_active ? 'checked' : '' }}
                           class="rounded bg-gray-900 border-gray-700">
                    Feature enabled
                </label>
                <button class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg">Save</button>
            </form>

            <div class="mt-4 pt-4 border-t border-gray-700">
                <p class="text-xs text-gray-400 mb-1">Delivery webhook — configure this URL in the Whatify dashboard so each message's delivery status (delivered/failed) is updated automatically:</p>
                <div class="flex items-center gap-2">
                    <code class="text-xs bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-gray-300 break-all flex-1">{{ route('whatify.delivery-webhook') }}?secret={{ $setting->webhook_secret }}</code>
                    <form method="POST" action="{{ route('super.whatsapp-automation.regenerate-webhook-secret') }}"
                          onsubmit="return confirm('Regenerate the webhook secret? You must update it in the Whatify dashboard.')">
                        @csrf
                        <button class="text-xs text-gray-400 hover:text-white whitespace-nowrap px-3 py-2 border border-gray-700 rounded-lg">Regenerate</button>
                    </form>
                </div>
                <p class="text-xs text-gray-500 mt-2">Billing does not depend on this webhook: the wallet is deducted immediately when Whatify's API accepts a message, and nothing is deducted if the API call fails.</p>
            </div>
        </div>

        <!-- Templates -->
        <div class="bg-gray-800 border border-gray-700 rounded-xl mb-6">
            <div class="p-5 border-b border-gray-700 flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="font-semibold text-white">Templates exposed to organizations</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Only enabled templates show up in the org automation builder — the rest of your Whatify account stays hidden.</p>
                </div>
                <form method="POST" action="{{ route('super.whatsapp-automation.sync-templates') }}" class="flex-shrink-0">
                    @csrf
                    <button class="px-3 py-2 bg-gray-700 hover:bg-gray-600 text-white text-xs font-medium rounded-lg whitespace-nowrap"><x-icon name="sync" class="h-4 w-4 inline" /> Sync from Whatify</button>
                </form>
            </div>

            <div class="divide-y divide-gray-700">
                @forelse($templates as $template)
                    <div class="p-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0 max-w-full">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-sm text-gray-200">{{ $template->template_name }}</span>
                                @if($template->category)
                                    <span class="text-[10px] px-1.5 py-0.5 bg-gray-700 text-gray-300 rounded">{{ $template->category }}</span>
                                @endif
                                <span class="text-xs px-1.5 py-0.5 rounded {{ $template->is_enabled ? 'bg-green-900/40 text-green-300' : 'bg-gray-700 text-gray-400' }}">
                                    {{ $template->is_enabled ? 'Visible to orgs' : 'Hidden' }}
                                </span>
                            </div>
                            @if($template->body)
                                <p class="text-xs text-gray-500 mt-1 truncate">{{ $template->body }}</p>
                            @endif

                            <form method="POST" action="{{ route('super.whatsapp-automation.update-template', $template) }}" class="mt-2 flex items-end gap-2">
                                @csrf @method('PATCH')
                                <div>
                                    <label class="block text-[10px] text-gray-500 mb-0.5">Display name shown to orgs (optional)</label>
                                    <input type="text" name="label" value="{{ $template->label }}" placeholder="Defaults to template name"
                                           class="bg-gray-900 border border-gray-700 rounded px-2 py-1 text-xs text-white w-56">
                                </div>
                                <input type="hidden" name="sort_order" value="{{ $template->sort_order }}">
                                <button class="text-xs text-blue-400 hover:text-blue-300 px-2 py-1">Save</button>
                            </form>
                        </div>

                        <div class="flex items-center gap-1.5 flex-shrink-0" title="Order in the picker list orgs see">
                            <form method="POST" action="{{ route('super.whatsapp-automation.update-template', $template) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="label" value="{{ $template->label }}">
                                <input type="hidden" name="sort_order" value="{{ $template->sort_order - 1 }}">
                                <button class="w-7 h-7 flex items-center justify-center bg-gray-700 hover:bg-gray-600 text-gray-300 rounded-lg" title="Move earlier in the list">↑</button>
                            </form>
                            <form method="POST" action="{{ route('super.whatsapp-automation.update-template', $template) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="label" value="{{ $template->label }}">
                                <input type="hidden" name="sort_order" value="{{ $template->sort_order + 1 }}">
                                <button class="w-7 h-7 flex items-center justify-center bg-gray-700 hover:bg-gray-600 text-gray-300 rounded-lg" title="Move later in the list">↓</button>
                            </form>
                            <form method="POST" action="{{ route('super.whatsapp-automation.toggle-template', $template) }}">
                                @csrf @method('PATCH')
                                <button class="text-xs px-3 py-1.5 rounded-lg font-medium whitespace-nowrap {{ $template->is_enabled ? 'bg-gray-700 text-gray-300 hover:bg-gray-600' : 'bg-green-700 text-white hover:bg-green-600' }}">
                                    {{ $template->is_enabled ? 'Hide' : 'Enable' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-sm text-gray-500">No templates synced yet — click "Sync from Whatify".</div>
                @endforelse
            </div>
        </div>

        <!-- Organizations & Wallets -->
        <div class="bg-gray-800 border border-gray-700 rounded-xl mb-6">
            <div class="p-5 border-b border-gray-700">
                <h3 class="font-semibold text-white">Organizations & Wallets</h3>
                <p class="text-xs text-gray-400 mt-0.5">Activate/deactivate a SaaS customer's account, or top up/deduct their WhatsApp wallet and AI credit wallet.</p>
            </div>
            <div class="divide-y divide-gray-700">
                @forelse($organizations as $org)
                    <div class="flex flex-wrap items-center justify-between gap-y-2 p-4">
                        <div class="min-w-0 max-w-full">
                            <a href="{{ route('super.organizations.show', $org) }}" class="font-medium text-gray-200 hover:text-blue-400 truncate block">{{ $org->name }}</a>
                            <p class="text-xs text-gray-500 mt-0.5">
                                <span class="w-2 h-2 inline-block rounded-full {{ $org->is_active ? 'bg-green-500' : 'bg-red-500' }}"></span>
                                <span class="ml-1">{{ $org->is_active ? 'Active' : 'Inactive' }}</span>
                                <span class="mx-1">·</span>
                                WhatsApp: ₹{{ number_format($org->wallet->balance ?? 0, 2) }}
                                <span class="mx-1">·</span>
                                AI: ₹{{ number_format($org->aiWallet->balance ?? 0, 2) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3 flex-shrink-0">
                            <button @click="adjustAiModal = true; adjustOrgId = {{ $org->id }}; adjustOrgName = @js($org->name)"
                                    class="text-xs text-blue-400 hover:text-blue-300 whitespace-nowrap">Adjust AI Wallet</button>
                            <button @click="adjustModal = true; adjustOrgId = {{ $org->id }}; adjustOrgName = @js($org->name)"
                                    class="text-xs text-blue-400 hover:text-blue-300 whitespace-nowrap">Adjust WhatsApp Wallet</button>
                            <form method="POST" action="{{ route('super.organizations.toggle', $org) }}">
                                @csrf @method('PATCH')
                                <button class="text-xs whitespace-nowrap {{ $org->is_active ? 'text-red-400 hover:text-red-300' : 'text-green-400 hover:text-green-300' }}"
                                        title="{{ $org->is_active ? 'Deactivate this organization' : 'Activate this organization' }}">
                                    {{ $org->is_active ? 'Deactivate': 'Activate' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-sm text-gray-500">No organizations yet.</div>
                @endforelse
            </div>
        </div>

        <!-- Recent wallet transactions -->
        <div class="bg-gray-800 border border-gray-700 rounded-xl mb-6">
            <div class="p-5 border-b border-gray-700">
                <h3 class="font-semibold text-white">Recent Wallet Transactions</h3>
            </div>
            <div class="divide-y divide-gray-700 max-h-[28rem] overflow-y-auto">
                @forelse($recentTransactions as $tx)
                    <div class="p-3 flex flex-wrap items-center justify-between gap-y-1 text-sm">
                        <div class="min-w-0">
                            <span class="text-gray-200">{{ $tx->organization?->name ?? '—' }}</span>
                            <span class="text-gray-500">{{ $tx->description }}</span>
                        </div>
                        <div class="flex items-center gap-3 flex-shrink-0">
                            <span class="text-xs px-1.5 py-0.5 rounded {{ $tx->status === 'completed' ? 'bg-green-900/40 text-green-300' : ($tx->status === 'failed' ? 'bg-red-900/40 text-red-300' : 'bg-yellow-900/40 text-yellow-300') }}">
                                {{ ucfirst($tx->status) }}
                            </span>
                            <span class="font-mono {{ $tx->type === 'credit' ? 'text-green-400' : 'text-red-400' }}">
                                {{ $tx->type === 'credit' ? '+' : '-' }}₹{{ number_format($tx->amount, 2) }}
                            </span>
                            <span class="text-xs text-gray-500">{{ $tx->created_at?->diffForHumans() }}</span>
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-sm text-gray-500">No wallet activity yet.</div>
                @endforelse
            </div>
        </div>

        <!-- Recent AI wallet transactions -->
        <div class="bg-gray-800 border border-gray-700 rounded-xl mb-6">
            <div class="p-5 border-b border-gray-700">
                <h3 class="font-semibold text-white">Recent AI Wallet Transactions</h3>
                <p class="text-xs text-gray-400 mt-0.5">Every AI charge (feature, provider, model, tokens) and every top-up, across all organizations.</p>
            </div>
            <div class="divide-y divide-gray-700 max-h-[28rem] overflow-y-auto">
                @forelse($recentAiTransactions as $tx)
                    <div class="p-3 flex flex-wrap items-center justify-between gap-y-1 text-sm">
                        <div class="min-w-0">
                            <span class="text-gray-200">{{ $tx->organization?->name ?? '—' }}</span>
                            <span class="text-gray-500">{{ $tx->description }}</span>
                            @if($tx->feature && $tx->type === 'debit')
                                <span class="ml-1 text-[11px] px-1.5 py-0.5 rounded bg-gray-700 text-gray-300">{{ $tx->featureLabel() }}@if($tx->provider) · {{ $tx->provider }}@endif</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-3 flex-shrink-0">
                            <span class="text-xs px-1.5 py-0.5 rounded {{ $tx->status === 'completed' ? 'bg-green-900/40 text-green-300' : 'bg-red-900/40 text-red-300' }}">
                                {{ ucfirst($tx->status) }}
                            </span>
                            <span class="font-mono {{ (float) $tx->amount >= 0 ? 'text-green-400' : 'text-red-400' }}">
                                {{ (float) $tx->amount >= 0 ? '+' : '' }}₹{{ number_format(abs((float) $tx->amount), 2) }}
                            </span>
                            <span class="text-xs text-gray-500">₹{{ number_format((float) $tx->balance_after, 2) }}</span>
                            <span class="text-xs text-gray-500">{{ $tx->created_at?->diffForHumans() }}</span>
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-sm text-gray-500">No AI wallet activity yet.</div>
                @endforelse
            </div>
        </div>

        <!-- Recent WhatsApp sends -->
        <div class="bg-gray-800 border border-gray-700 rounded-xl">
            <div class="p-5 border-b border-gray-700">
                <h3 class="font-semibold text-white">Recent Automation Sends</h3>
            </div>
            <div class="divide-y divide-gray-700 max-h-[28rem] overflow-y-auto">
                @forelse($recentMessages as $msg)
                    <div class="p-3 flex flex-wrap items-center justify-between gap-y-1 text-sm">
                        <div class="min-w-0">
                            <span class="text-gray-200">{{ $msg->organization?->name ?? '—' }}</span>
                            <span class="text-gray-500">→ {{ $msg->phone }}</span>
                            <span class="font-mono text-xs text-gray-500">{{ $msg->template_name }}</span>
                        </div>
                        <div class="flex items-center gap-3 flex-shrink-0">
                            <span class="text-xs px-1.5 py-0.5 rounded
                                {{ $msg->status === 'delivered' ? 'bg-green-900/40 text-green-300' : ($msg->status === 'failed' ? 'bg-red-900/40 text-red-300' : 'bg-gray-700 text-gray-400') }}">
                                {{ ucfirst($msg->status) }}
                            </span>
                            <span class="text-xs text-gray-500">₹{{ number_format($msg->price, 2) }}</span>
                            <span class="text-xs text-gray-500">{{ $msg->created_at?->diffForHumans() }}</span>
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-sm text-gray-500">Nothing sent yet.</div>
                @endforelse
            </div>
        </div>

        <!-- Adjust AI wallet modal -->
        <div x-show="adjustAiModal" x-cloak class="fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 w-full max-w-md" @click.outside="adjustAiModal = false">
                <h3 class="font-semibold text-white mb-4">Adjust AI Wallet — <span x-text="adjustOrgName"></span></h3>
                <form method="POST" action="{{ route('super.whatsapp-automation.adjust-ai-wallet') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="organization_id" :value="adjustOrgId">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Type</label>
                        <select name="type" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                            <option value="credit">Credit (add AI balance)</option>
                            <option value="debit">Debit (remove AI balance)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Amount (₹)</label>
                        <input type="number" step="0.01" min="0.01" name="amount" required
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Reason</label>
                        <input type="text" name="description" required maxlength="255" placeholder="e.g., Complimentary AI credits"
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                    </div>
                    <div class="flex items-center gap-2 pt-2">
                        <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg">Save</button>
                        <button type="button" @click="adjustAiModal = false" class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white text-sm rounded-lg">Cancel</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Adjust WhatsApp wallet modal -->
        <div x-show="adjustModal" x-cloak class="fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
            <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 w-full max-w-md" @click.outside="adjustModal = false">
                <h3 class="font-semibold text-white mb-4">Adjust WhatsApp Wallet — <span x-text="adjustOrgName"></span></h3>
                <form method="POST" action="{{ route('super.whatsapp-automation.adjust-wallet') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="organization_id" :value="adjustOrgId">
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Type</label>
                        <select name="type" class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                            <option value="credit">Credit (add funds)</option>
                            <option value="debit">Debit (remove funds)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Amount (₹)</label>
                        <input type="number" step="0.01" min="0.01" name="amount" required
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs text-gray-400 mb-1">Reason</label>
                        <input type="text" name="description" required maxlength="255" placeholder="e.g., Manual top-up via bank transfer"
                               class="w-full bg-gray-900 border border-gray-700 rounded-lg px-3 py-2 text-sm text-white">
                    </div>
                    <div class="flex items-center gap-2 pt-2">
                        <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg">Save</button>
                        <button type="button" @click="adjustModal = false" class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white text-sm rounded-lg">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-super-admin-layout>
