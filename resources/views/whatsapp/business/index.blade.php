<x-app-layout>
    <x-slot:title>WhatsApp Business number</x-slot:title>

    @php
        $statusBadge = fn ($account) => match ($account->status) {
            'connected', 'active' => ['label' => 'Connected', 'class' => 'bg-emerald-50 text-emerald-700 ring-emerald-100'],
            'pending' => ['label' => 'Pending on Meta', 'class' => 'bg-amber-50 text-amber-700 ring-amber-100'],
            'disconnected' => ['label' => 'Disconnected', 'class' => 'bg-gray-100 text-gray-500 ring-gray-200'],
            default => ['label' => ucfirst((string) $account->status), 'class' => 'bg-gray-100 text-gray-600 ring-gray-200'],
        };
        $label = function ($account) {
            $digits = preg_replace('/\D+/', '', (string) ($account->phone_number ?? '')) ?? '';
            $phone = strlen($digits) >= 8 ? '+' . $digits : null;

            return ['phone' => $phone, 'text' => trim(($account->display_name ?: '') . ($phone ? ' · ' . $phone : '')) ?: 'WhatsApp number'];
        };
        $qualityTone = fn (string $quality) => match (strtoupper($quality)) {
            'GREEN', 'HIGH' => 'text-emerald-700 bg-emerald-50',
            'YELLOW', 'MEDIUM' => 'text-amber-700 bg-amber-50',
            'RED', 'LOW' => 'text-red-700 bg-red-50',
            default => 'text-gray-600 bg-gray-100',
        };
    @endphp

    <div class="mx-auto max-w-5xl space-y-6">
        <x-integration-tabs group="whatsapp" />

        {{-- ============================================================
            HEADER
        ============================================================ --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <div class="mb-2 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                    <x-icon name="whatsapp" class="h-3.5 w-3.5" /> Your own WhatsApp Business API number
                </div>
                <h2 class="text-xl font-bold tracking-tight text-gray-900">WhatsApp Business number (WABA)</h2>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-gray-500">
                    This is the number click-to-WhatsApp ads, tracked <code class="rounded bg-gray-100 px-1 py-0.5 text-xs">wa.me</code> links and inbound chats use.
                    It is normally linked <strong class="text-gray-700">in the same step as connecting your Facebook Page</strong>; here you see what was found,
                    retry anything Meta has not confirmed yet, or connect a number through Meta's Embedded Signup.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form method="post" action="{{ route('whatsapp-business.sync') }}">
                    @csrf
                    <button type="submit" {{ $hasPage ? '' : 'disabled title="Connect a Facebook Page first"' }} class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50">
                        <x-icon name="sync" class="mr-2 h-4 w-4" /> Find numbers from Facebook login
                    </button>
                </form>
                @if ($embedded['enabled'])
                    <a href="{{ route('whatsapp-business.embedded-signup') }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700" title="One Facebook login: WhatsApp number, Facebook Pages (lead sync) and ads management">
                        <x-icon name="facebook" class="mr-2 h-4 w-4" /> Connect with Meta
                    </a>
                @endif
                <a href="{{ route('whatsapp-business.manual') }}" class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50" title="Add with the phone number id + WABA id from Meta Business Suite">
                    <x-icon name="plus" class="mr-2 h-4 w-4" /> Add manually
                </a>
            </div>
        </div>

        {{-- ============================================================
            STATUS CARDS
        ============================================================ --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card p-5">
                <p class="text-xs font-medium text-gray-500">Primary number</p>
                @if ($primary && in_array($primary->status, ['connected', 'active'], true))
                    <p class="mt-2 text-lg font-bold text-gray-900">{{ $label($primary)['phone'] ?: $label($primary)['text'] }}</p>
                    <p class="mt-1 truncate text-xs text-gray-400" title="{{ $primary->display_name }}">{{ $primary->display_name ?: 'WhatsApp Business' }}</p>
                @else
                    <p class="mt-2 text-lg font-bold text-gray-400">Not connected</p>
                    <p class="mt-1 text-xs text-gray-400">Ads and links need one number</p>
                @endif
            </div>
            <div class="card p-5">
                <p class="text-xs font-medium text-gray-500">Numbers linked</p>
                <p class="mt-2 text-lg font-bold text-gray-900">{{ $accounts->filter(fn ($a) => $a->status !== 'disconnected')->count() }}</p>
                <p class="mt-1 text-xs text-gray-400">{{ $accounts->where('status', 'pending')->count() }} pending on Meta</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-medium text-gray-500">Facebook permissions</p>
                @if ($scopes['missing'] === [])
                    <p class="mt-2 text-lg font-bold text-emerald-700">Granted</p>
                    <p class="mt-1 text-xs text-gray-400">whatsapp_business_management · messaging</p>
                @else
                    <p class="mt-2 text-lg font-bold text-amber-700">{{ count($scopes['missing']) }} missing</p>
                    <p class="mt-1 text-xs text-gray-400">{{ implode(', ', $scopes['missing']) }}</p>
                @endif
            </div>
            <div class="card p-5">
                <p class="text-xs font-medium text-gray-500">Webhook subscription</p>
                @if ($accounts->contains(fn ($a) => !empty($a->settings['webhook_subscribed'] ?? null)))
                    <p class="mt-2 text-lg font-bold text-emerald-700">Active</p>
                    <p class="mt-1 text-xs text-gray-400">Meta delivers chats to Lead365</p>
                @else
                    <p class="mt-2 text-lg font-bold text-gray-400">Not yet</p>
                    <p class="mt-1 text-xs text-gray-400">Done automatically when a number connects</p>
                @endif
            </div>
        </div>

        {{-- ============================================================
            MISSING PERMISSIONS / NO NUMBER CALLOUTS
        ============================================================ --}}
        @if (! $hasPage)
            <div class="rounded-2xl border border-blue-200 bg-blue-50/70 p-5 text-sm text-blue-900">
                <p class="font-semibold">Connect your Facebook Page first</p>
                <p class="mt-1">Your WhatsApp Business number is found through the same Facebook login as the Page. After the Page is connected, Lead365 links the number automatically. No Page yet? <a href="{{ route('whatsapp-business.manual') }}" class="font-semibold underline">Add the number manually</a> with its ids from Meta Business Suite{{ $embedded['enabled'] ? ' or use Embedded Signup' : '' }}.</p>
                <a href="{{ $connectUrl }}" class="mt-3 inline-block rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Connect Facebook Page</a>
            </div>
        @elseif ($scopes['missing'] !== [] && ! $whatsappScopesRequested)
            <div class="rounded-2xl border border-gray-200 bg-gray-50 p-5 text-sm text-gray-700">
                <p class="font-semibold text-gray-900">WhatsApp permissions are not requested during the Facebook login on this installation</p>
                <p class="mt-1">Set <code class="rounded bg-white px-1 py-0.5 text-xs">META_WHATSAPP_SCOPES=whatsapp_business_management,whatsapp_business_messaging</code> so the next “Connect Facebook Page” links the number in the same step. Until then, use Embedded Signup below to connect a number.</p>
            </div>
        @elseif ($scopes['missing'] !== [] && $whatsappScopesRequested)
            <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-5 text-sm text-amber-900">
                <p class="font-semibold">This Facebook login did not grant the WhatsApp permissions</p>
                <p class="mt-1">Missing: {{ implode(', ', $scopes['missing']) }}. Reconnect Facebook — the login now asks for them — and Lead365 will link the number in the same step. Alternatively use Embedded Signup{{ $embedded['enabled'] ? '' : ' (ask your Lead365 admin to enable it)' }}.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <a href="{{ $connectUrl }}" class="inline-block rounded-xl bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Reconnect Facebook with WhatsApp permissions</a>
                    @if ($embedded['enabled'])
                        <a href="{{ route('whatsapp-business.embedded-signup') }}" class="inline-block rounded-xl border border-amber-300 bg-white px-4 py-2 text-sm font-semibold text-amber-800 hover:bg-amber-100">Embedded Signup</a>
                    @endif
                </div>
            </div>
        @elseif ($accounts->where('status', '!=', 'disconnected')->isEmpty())
            <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-5 text-sm text-amber-900">
                <p class="font-semibold">No WhatsApp Business number on this Facebook account yet</p>
                <p class="mt-1">Either create one with Meta's Embedded Signup (takes a phone number and an OTP), or link an existing number to your Page in Meta Business Suite → WhatsApp Manager and press “Find numbers from Facebook login”.</p>
                @if ($embedded['enabled'])
                    <a href="{{ route('whatsapp-business.embedded-signup') }}" class="mt-3 inline-block rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Start Embedded Signup</a>
                @else
                    <p class="mt-2 text-xs text-amber-700">Embedded Signup is not configured on this installation (needs the WhatsApp app id + config id).</p>
                @endif
            </div>
        @endif

        {{-- ============================================================
            NUMBERS TABLE
        ============================================================ --}}
        @if ($accounts->isEmpty())
            <div class="card">
                <x-empty-state icon="smartphone" title="No numbers yet" message="Once a Facebook Page is connected, Lead365 looks for WhatsApp Business numbers on the same login, registers them for the Cloud API and subscribes the app to their webhooks, all in one go." />
            </div>
        @else
            <div class="card overflow-hidden">
                <div class="border-b border-gray-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-gray-900">Linked numbers</h3>
                    <p class="text-xs text-gray-500">“Connected” means Meta confirmed both the Cloud API registration and the webhook subscription.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead>
                            <tr class="text-left text-xs uppercase tracking-wide text-gray-400">
                                <th class="px-5 py-2.5 font-medium">Number</th>
                                <th class="px-3 py-2.5 font-medium">WhatsApp Business account</th>
                                <th class="px-3 py-2.5 font-medium">Status</th>
                                <th class="px-3 py-2.5 font-medium">Quality</th>
                                <th class="px-3 py-2.5 font-medium">Setup steps</th>
                                <th class="px-5 py-2.5 text-right font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @foreach ($accounts as $account)
                                @php
                                    $badge = $statusBadge($account);
                                    $settings = is_array($account->settings) ? $account->settings : [];
                                    $isPrimary = !empty($settings['is_primary'] ?? null) || ($primary?->id === $account->id);
                                @endphp
                                <tr class="align-top hover:bg-gray-50/60">
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-2">
                                            <p class="font-semibold text-gray-900">{{ $label($account)['phone'] ?: '—' }}</p>
                                            @if ($isPrimary)
                                                <span class="rounded-full bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-blue-700">Primary</span>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-xs text-gray-500">{{ $account->display_name ?: 'Unverified name' }}</p>
                                        <p class="mt-0.5 font-mono text-[11px] text-gray-400">phone_number_id {{ $account->phone_number_id }}</p>
                                    </td>
                                    <td class="px-3 py-3.5 text-xs text-gray-600">
                                        <p class="font-medium text-gray-800">{{ $settings['waba_name'] ?? '' ?: $account->waba_id }}</p>
                                        <p class="mt-0.5 font-mono text-[11px] text-gray-400">waba {{ $account->waba_id }}</p>
                                        @if (!empty($settings['meta_business_name'] ?? null))
                                            <p class="mt-0.5 text-gray-500">{{ $settings['meta_business_name'] }}</p>
                                        @endif
                                        @if (!empty($settings['meta_page_ids'] ?? null))
                                            <p class="mt-0.5 text-gray-500">Page(s) {{ implode(', ', (array) $settings['meta_page_ids']) }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $badge['class'] }}">{{ $badge['label'] }}</span>
                                        @if (!empty($settings['last_meta_check_at'] ?? null))
                                            <p class="mt-1 text-[11px] text-gray-400">checked {{ \Illuminate\Support\Carbon::parse($settings['last_meta_check_at'])->diffForHumans() }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $qualityTone((string) $account->quality_rating) }}">{{ $account->quality_rating ?: 'UNKNOWN' }}</span>
                                        @if (!empty($settings['messaging_limit'] ?? null))
                                            <p class="mt-1 text-[11px] text-gray-400">limit {{ $settings['messaging_limit'] }} msgs/24h</p>
                                        @endif
                                        @if (!empty($settings['code_verification_status'] ?? null) && $settings['code_verification_status'] !== 'NOT_VERIFIED')
                                            <p class="mt-0.5 text-[11px] text-gray-400">{{ str_replace('_', ' ', $settings['code_verification_status']) }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5 text-xs">
                                        <ul class="space-y-1">
                                            <li class="flex items-center gap-1.5 {{ !empty($settings['cloud_api_registered']) ? 'text-emerald-700' : 'text-gray-400' }}">
                                                <span class="flex h-4 w-4 items-center justify-center rounded-full {{ !empty($settings['cloud_api_registered']) ? 'bg-emerald-100' : 'bg-gray-100' }}"><x-icon :name="!empty($settings['cloud_api_registered']) ? 'check' : 'circle'" class="h-4 w-4 inline" /></span>
                                                Cloud API registered (can send)
                                            </li>
                                            <li class="flex items-center gap-1.5 {{ !empty($settings['webhook_subscribed']) ? 'text-emerald-700' : 'text-gray-400' }}">
                                                <span class="flex h-4 w-4 items-center justify-center rounded-full {{ !empty($settings['webhook_subscribed']) ? 'bg-emerald-100' : 'bg-gray-100' }}"><x-icon :name="!empty($settings['webhook_subscribed']) ? 'check' : 'circle'" class="h-4 w-4 inline" /></span>
                                                App subscribed to webhooks (can receive)
                                            </li>
                                        </ul>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            @if ($account->status !== 'disconnected')
                                                <form method="post" action="{{ route('whatsapp-business.retry', $account) }}">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg border border-gray-200 px-2 py-1 text-xs font-semibold text-gray-600 hover:bg-gray-50" title="Re-run Cloud API registration and webhook subscription">Retry setup</button>
                                                </form>
                                                @unless ($isPrimary)
                                                    <form method="post" action="{{ route('whatsapp-business.primary', $account) }}">
                                                        @csrf
                                                        <button type="submit" class="rounded-lg border border-blue-200 px-2 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50" title="Use for click-to-WhatsApp ads and tracked links">Make primary</button>
                                                    </form>
                                                @endunless
                                                @if (!empty($account->access_token) && $account->phone_number_id)
                                                    <a href="{{ route('whatsapp-business.profile', $account) }}" class="rounded-lg border border-gray-200 px-2 py-1 text-xs font-semibold text-gray-600 hover:bg-gray-50" title="Name, address, websites customers see">Profile</a>
                                                @endif
                                                <form method="post" action="{{ route('whatsapp-business.disconnect', $account) }}" onsubmit="return confirm('Disconnect this WhatsApp number from Lead365? Meta keeps the number itself.');">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600" title="Disconnect" aria-label="Disconnect"><x-icon name="x" class="h-4 w-4" /></button>
                                                </form>
                                            @else
                                                <form method="post" action="{{ route('whatsapp-business.sync') }}">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg bg-blue-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-blue-700">Reconnect</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- ============================================================
            ONE META APP, THREE CONNECTIONS
        ============================================================ --}}
        <div class="card p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900">Meta app permissions</h3>
                    <p class="mt-1 text-xs leading-5 text-gray-500">
                        One Meta app connection covers all three. The status below is read from the Facebook login stored for your Pages;
                        anything missing is fixed by signing in again (the Embedded Signup configuration of the app must list the permission).
                    </p>
                </div>
                @if ($embedded['enabled'])
                    <a href="{{ route('whatsapp-business.embedded-signup') }}" class="btn-secondary btn-sm inline-flex items-center"><x-icon name="facebook" class="mr-2 h-4 w-4" /> Connect with Meta</a>
                @else
                    <a href="{{ $connectUrl }}" class="btn-secondary btn-sm inline-flex items-center"><x-icon name="facebook" class="mr-2 h-4 w-4" /> Reconnect Facebook</a>
                @endif
            </div>
            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
                @foreach ($permissionGroups as $group)
                    @php
                        $groupIcon = ['whatsapp' => 'whatsapp', 'leads' => 'facebook', 'ads' => 'megaphone'][$group['key']] ?? 'check-circle';
                        $groupLinks = [
                            'whatsapp' => ['Connect number', $embedded['enabled'] ? route('whatsapp-business.embedded-signup') : route('whatsapp-business.manual')],
                            'leads' => ['Facebook Pages & forms', route('meta.index')],
                            'ads' => ['WhatsApp campaigns', $adsUrl ?: route('meta.index')],
                        ][$group['key']];
                    @endphp
                    <div class="rounded-xl border p-4 {{ $group['granted'] ? 'border-emerald-200 bg-emerald-50/40' : 'border-gray-200 bg-white' }}">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg {{ $group['granted'] ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                <x-icon :name="$groupIcon" class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-800">{{ $group['title'] }}</p>
                                <p class="mt-0.5 text-xs leading-5 text-gray-500">{{ $group['detail'] }}</p>
                                <p class="mt-2 text-xs font-medium {{ $group['granted'] ? 'text-emerald-700' : 'text-amber-700' }}">
                                    @if ($group['granted'])
                                        <x-icon name="check-circle" class="mr-1 h-4 w-4 inline" /> Permission granted
                                    @elseif ($hasPage)
                                        <x-icon name="alert-triangle" class="mr-1 h-4 w-4 inline" /> Missing: {{ implode(', ', $group['missing']) }}
                                    @else
                                        <x-icon name="info" class="mr-1 h-4 w-4 inline" /> Connect Facebook to check
                                    @endif
                                </p>
                                <a href="{{ $groupLinks[1] }}" class="mt-2 inline-block text-xs font-semibold text-blue-700 hover:underline">{{ $groupLinks[0] }} →</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ============================================================
            HOW IT WORKS + WEBHOOK
        ============================================================ --}}
        <div class="grid gap-4 lg:grid-cols-3">
            <div class="card p-5 lg:col-span-2">
                <h3 class="text-sm font-semibold text-gray-900">How the number gets linked</h3>
                <ol class="mt-3 space-y-3 text-sm">
                    @foreach ([
                        ['Connect with Meta', '“Connect with Meta” (Embedded Signup) or “Connect Facebook Page” asks for the Page and WhatsApp permissions in one login.'],
                        ['Numbers are found automatically', 'Right after the Page is saved, Lead365 lists the WhatsApp Business accounts on that login and their phone numbers.'],
                        ['Registered + subscribed', 'Each number is registered for the Cloud API (so it can send) and the Lead365 app is subscribed to the WABA webhooks (so chats arrive). Status is shown above.'],
                        ['Primary number drives ads', 'Click-to-WhatsApp campaigns and tracked links open a chat with the primary number; change it any time with “Make primary”.'],
                    ] as $index => [$title, $body])
                        <li class="flex gap-3">
                            <span class="flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">{{ $index + 1 }}</span>
                            <span><span class="font-medium text-gray-800">{{ $title }}</span><span class="block text-xs leading-5 text-gray-500">{{ $body }}</span></span>
                        </li>
                    @endforeach
                </ol>
                @if ($adsUrl)
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ $adsUrl }}" class="btn-primary btn-sm inline-flex items-center"><x-icon name="megaphone" class="mr-2 h-4 w-4" /> Run a WhatsApp campaign</a>
                        <a href="{{ $ctwaUrl }}" class="btn-secondary btn-sm">Click-to-WhatsApp ads workspace</a>
                    </div>
                @endif
            </div>
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-900">Meta app webhook (one-time)</h3>
                <p class="mt-1 text-xs leading-5 text-gray-500">For Meta to deliver chats, the WhatsApp webhook on the Meta app must point at Lead365. The app subscribes each WABA automatically; the callback itself is configured once in the App Dashboard → WhatsApp → Configuration.</p>
                <dl class="mt-3 space-y-2 text-xs">
                    <div>
                        <dt class="font-medium text-gray-500">Callback URL</dt>
                        <dd class="mt-0.5 break-all rounded-lg bg-gray-50 px-2 py-1 font-mono text-gray-800">{{ $webhookUrl }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-gray-500">Verify token</dt>
                        <dd class="mt-0.5 {{ $webhookVerifyTokenSet ? 'text-emerald-700' : 'text-amber-700' }}">{{ $webhookVerifyTokenSet ? 'Configured on the server (META_VERIFY_TOKEN)' : 'Not configured on the server yet' }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-gray-500">Webhook fields</dt>
                        <dd class="mt-0.5 text-gray-700">messages, message_status, message_template_status_update</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</x-app-layout>
