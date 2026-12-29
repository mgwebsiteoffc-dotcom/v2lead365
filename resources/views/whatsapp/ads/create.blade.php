<x-app-layout>
    <x-slot:title>Create WhatsApp campaign</x-slot:title>

    @php
        $countryOptions = collect($countries)->map(fn (string $name, string $code) => ['code' => $code, 'name' => $name])->values()->all();
        $pageList = collect($pages)->values()->all();
        $firstUsableAccount = null;
        foreach ($accountsByPage as $pageId => $accounts) {
            foreach ($accounts as $account) {
                if (($account['usable'] ?? false) && $firstUsableAccount === null) {
                    $firstUsableAccount = $account;
                    break 2;
                }
            }
        }
        $defaultCurrency = $firstUsableAccount['currency'] ?? 'INR';
        $today = now()->format('Y-m-d');
    @endphp

    <div class="space-y-6" x-data="campaignWizard()" x-cloak>
        {{-- ============================================================
            HEADER + STEPPER
        ============================================================ --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <a href="{{ $indexUrl }}" class="mb-2 inline-flex items-center gap-1 text-xs font-semibold text-gray-500 hover:text-gray-800">← WhatsApp campaigns</a>
                <h2 class="page-title">New click-to-WhatsApp campaign</h2>
                <p class="mt-1 max-w-3xl text-sm leading-6 text-gray-500">
                    Five steps, in the same order as Ads Manager: setup, ad, audience, budget, review. Nothing is sent to Meta until you press publish.
                </p>
            </div>
            <div class="flex items-center gap-2 text-xs">
                @if ($aiAvailable)
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-violet-50 px-3 py-1 font-semibold text-violet-700"><x-icon name="sparkles" class="h-3.5 w-3.5" /> AI creative ready</span>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 font-semibold text-gray-500" title="Ask your Lead365 admin to configure the Gemini API key"><x-icon name="sparkles" class="h-3.5 w-3.5" /> AI creative not configured</span>
                @endif
                <span class="rounded-full bg-gray-100 px-3 py-1 font-semibold text-gray-600">Wallet ₹<span x-text="walletBalance.toFixed(2)"></span></span>
            </div>
        </div>

        <ol class="grid grid-cols-5 gap-2" role="list" aria-label="Steps">
            <template x-for="(label, index) in steps" :key="label">
                <li>
                    <button type="button" @click="goTo(index + 1)"
                            class="flex w-full items-center gap-2 rounded-xl border px-3 py-2.5 text-left transition-colors"
                            :class="step === index + 1 ? 'border-blue-500 bg-blue-50' : (maxStep >= index + 1 ? 'border-gray-200 bg-white hover:border-blue-200' : 'border-gray-100 bg-gray-50 cursor-not-allowed')">
                        <span class="flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full text-xs font-bold"
                              :class="step === index + 1 ? 'bg-blue-600 text-white' : (maxStep > index + 1 ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600')" x-text="index + 1"></span>
                        <span class="hidden text-xs font-semibold sm:block" :class="step === index + 1 ? 'text-blue-800' : 'text-gray-600'" x-text="label"></span>
                    </button>
                </li>
            </template>
        </ol>

        <form method="post" action="{{ $storeUrl }}" enctype="multipart/form-data" @submit="onSubmit" id="campaign-form" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
            @csrf
            <input type="hidden" name="format" x-model="form.format">
            <input type="hidden" name="image_path" x-model="form.image_path">
            <input type="hidden" name="video_path" x-model="form.video_path">
            <input type="hidden" name="video_url" x-model="form.video_url">
            <input type="hidden" name="ai_prompt" x-model="form.ai_prompt">

            {{-- ============================================================
                LEFT: STEP CONTENT
            ============================================================ --}}
            <div class="space-y-6">
                @if ($errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        <p class="font-semibold">Please fix the following:</p>
                        <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                <p x-show="error" x-cloak x-text="error" class="rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700"></p>

                {{-- STEP 1 · SETUP --}}
                <section x-show="step === 1" class="card space-y-5 p-6">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">1 · Setup</h3>
                        <p class="text-xs text-gray-500">Where the ad lives and what it is for.</p>
                    </div>

                    @unless ($readiness['ready'])
                        <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4 text-sm">
                            <p class="font-semibold text-amber-900">Some requirements are still open</p>
                            <ul class="mt-2 space-y-1.5 text-amber-800">
                                <li class="flex items-start gap-2"><span x-text="readiness.page ? '' : '○'" class="font-bold"></span> Facebook Page connected @unless($readiness['page'])<a class="ml-1 font-semibold underline" href="{{ route('meta.index') }}">Connect</a>@endunless</li>
                                <li class="flex items-start gap-2"><span x-text="readiness.token ? '' : '○'" class="font-bold"></span> Ads permission granted @unless($readiness['token'])<a class="ml-1 font-semibold underline" href="{{ $metaConnectUrl }}">{{ $metaConnectLabel }}</a>@endunless</li>
                                <li class="flex items-start gap-2"><span x-text="readiness.ad_account ? '' : '○'" class="font-bold"></span>
                                    <span>Usable ad account found @unless($readiness['ad_account'])<span class="block text-xs font-normal text-gray-500">The Facebook user needs a role on an ad account and the login must include <span class="font-mono">ads_read</span> / <span class="font-mono">ads_management</span> (or <span class="font-mono">pages_manage_ads</span>). <a class="font-semibold underline" href="{{ $metaConnectUrl }}">{{ $metaConnectLabel }}</a></span>@endunless</span>
                                </li>
                                <li class="flex items-start gap-2"><span x-text="readiness.whatsapp ? '' : '○'" class="font-bold"></span> WhatsApp Business number linked to the Page @unless($readiness['whatsapp'])<a class="ml-1 font-semibold underline" href="{{ route('whatsapp-business.index') }}">Connect number</a>@endunless</li>
                            </ul>
                            <p class="mt-2 text-xs text-amber-700">You can build and save the campaign now; publishing unlocks once these are done.</p>
                        </div>
                    @endunless

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="meta_integration_id" class="mb-1 block text-sm font-medium text-gray-700">Facebook Page <span class="text-red-500">*</span></label>
                            <select id="meta_integration_id" name="meta_integration_id" x-model.number="form.meta_integration_id" @change="onPageChange()" class="input-field" required>
                                <option value="">Select a Page…</option>
                                @foreach ($pageList as $page)
                                    <option value="{{ $page['id'] }}">{{ $page['page_name'] }}{{ $page['has_token'] ? '' : ' (token missing — reconnect)' }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-500">The Page that is linked to your WhatsApp Business number in Meta. <a href="{{ route('meta.index') }}" class="font-semibold text-blue-700 hover:underline">Manage Pages</a></p>
                        </div>
                        <div>
                            <label for="ad_account_id" class="mb-1 block text-sm font-medium text-gray-700">Ad account <span class="text-red-500">*</span></label>
                            <select id="ad_account_id" name="ad_account_id" x-model="form.ad_account_id" class="input-field" required :disabled="accounts.length === 0">
                                <option value="">{{ $readiness['ad_account'] ? 'Select an ad account…' : 'No ad account found for this Facebook user' }}</option>
                                <template x-for="account in accounts" :key="account.id">
                                    <option :value="account.id" x-text="account.name + ' (' + account.account_id + ')' + (account.usable ? '' : ' — not usable')" :disabled="!account.usable"></option>
                                </template>
                            </select>
                            <p class="mt-1 text-xs text-gray-500">Billing currency: <strong x-text="currency"></strong>. Ads Manager shows the same account.</p>
                        </div>
                        <div>
                            <label for="name" class="mb-1 block text-sm font-medium text-gray-700">Campaign name <span class="text-red-500">*</span></label>
                            <input id="name" type="text" name="name" x-model="form.name" maxlength="191" class="input-field" placeholder="e.g. Diwali offer — WhatsApp enquiries" required>
                            <p class="mt-1 text-xs text-gray-500">Used for the campaign, ad set, creative and ad in Ads Manager.</p>
                        </div>
                        <div>
                            <label for="objective" class="mb-1 block text-sm font-medium text-gray-700">Objective <span class="text-red-500">*</span></label>
                            <select id="objective" name="objective" x-model="form.objective" class="input-field" required>
                                @foreach ($objectives as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-gray-500">All objectives optimise for <strong>conversations</strong> — Meta delivers to people likely to message you.</p>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="mb-1 block text-sm font-medium text-gray-700">WhatsApp number customers will chat with</span>
                            @if (count($whatsappNumbers) > 1)
                                <div class="flex flex-wrap items-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm">
                                    <x-icon name="whatsapp" class="h-4 w-4 text-emerald-600" />
                                    <select x-model="form.whatsapp_phone" class="input-field w-auto py-1 text-sm">
                                        <template x-for="number in whatsappNumbers" :key="number.phone">
                                            <option :value="number.phone" x-text="number.label + (number.primary ? ' — primary' : '') + (number.status === 'pending' ? ' (pending on Meta)' : '')"></option>
                                        </template>
                                    </select>
                                    <span class="text-xs text-gray-500">from your connected WhatsApp Business numbers — <a href="{{ route('whatsapp-business.index') }}" class="font-semibold text-blue-700 hover:underline">manage</a></span>
                                </div>
                            @elseif ($whatsappPhone)
                                <div class="flex flex-wrap items-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm">
                                    <x-icon name="whatsapp" class="h-4 w-4 text-emerald-600" />
                                    <span class="font-semibold text-gray-800">{{ $whatsappPhone }}</span>
                                    <span class="text-xs text-gray-500">from your connected WhatsApp Business number</span>
                                </div>
                            @else
                                <div class="flex flex-wrap items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-sm">
                                    <span class="text-gray-700">No WhatsApp Business number connected yet — connect one before publishing so ads open the right chat.</span>
                                    <a href="{{ route('whatsapp-business.index') }}" class="text-xs font-semibold text-blue-700 hover:underline">Connect number</a>
                                </div>
                            @endif
                        </div>
                        <div class="sm:col-span-2">
                            <span class="mb-1 block text-sm font-medium text-gray-700">After publishing</span>
                            <div class="grid gap-2 sm:grid-cols-2">
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3" :class="form.publish_mode === 'paused' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-blue-200'">
                                    <input type="radio" name="publish_mode" value="paused" x-model="form.publish_mode" class="mt-1">
                                    <span><span class="block text-sm font-semibold text-gray-800">Start paused</span><span class="block text-xs text-gray-500">Check it in Ads Manager, then resume from Lead365. Recommended the first time.</span></span>
                                </label>
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3" :class="form.publish_mode === 'active' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-blue-200'">
                                    <input type="radio" name="publish_mode" value="active" x-model="form.publish_mode" class="mt-1">
                                    <span><span class="block text-sm font-semibold text-gray-800">Go live right away</span><span class="block text-xs text-gray-500">Starts spending as soon as Meta approves the ad.</span></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- STEP 2 · AD --}}
                <section x-show="step === 2" class="space-y-6">
                    <div class="card space-y-5 p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-base font-semibold text-gray-900">2 · Ad</h3>
                                <p class="text-xs text-gray-500">What people see in Feed and what their WhatsApp composer says after they tap.</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700"><x-icon name="sparkles" class="h-3.5 w-3.5" /> Generate with AI</span>
                        </div>

                        {{-- Format: Normal · Video · Carousel — the button is always WhatsApp --}}
                        <div>
                            <span class="mb-2 block text-sm font-medium text-gray-700">Ad format</span>
                            <div class="grid gap-2 sm:grid-cols-3">
                                <button type="button" @click="setFormat('image')"
                                        class="flex items-start gap-3 rounded-xl border p-3 text-left transition-colors"
                                        :class="form.format === 'image' ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-100' : 'border-gray-200 bg-white hover:border-blue-200'">
                                    <span class="mt-0.5 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg" :class="form.format === 'image' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-500'"><x-icon name="popup" class="h-4 w-4" /></span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-gray-900">Normal</span>
                                        <span class="block text-xs leading-5 text-gray-500">One image with headline and text — the standard feed ad.</span>
                                    </span>
                                </button>
                                <button type="button" @click="setFormat('video')"
                                        class="flex items-start gap-3 rounded-xl border p-3 text-left transition-colors"
                                        :class="form.format === 'video' ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-100' : 'border-gray-200 bg-white hover:border-blue-200'">
                                    <span class="mt-0.5 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg" :class="form.format === 'video' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-500'"><x-icon name="video" class="h-4 w-4" /></span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-gray-900">Video</span>
                                        <span class="block text-xs leading-5 text-gray-500">MP4 or MOV up to {{ $uploadLimits['video_mb'] }} MB — autoplays silently in feed, optional thumbnail.</span>
                                    </span>
                                </button>
                                <button type="button" @click="setFormat('carousel')"
                                        class="flex items-start gap-3 rounded-xl border p-3 text-left transition-colors"
                                        :class="form.format === 'carousel' ? 'border-blue-500 bg-blue-50 ring-2 ring-blue-100' : 'border-gray-200 bg-white hover:border-blue-200'">
                                    <span class="mt-0.5 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg" :class="form.format === 'carousel' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-500'"><x-icon name="grid" class="h-4 w-4" /></span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold text-gray-900">Carousel</span>
                                        <span class="block text-xs leading-5 text-gray-500">{{ $carouselLimits['min'] }}–{{ $carouselLimits['max'] }} swipeable cards, each with its own image and headline.</span>
                                    </span>
                                </button>
                            </div>
                            <div class="mt-2 flex flex-wrap items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50/60 px-3 py-2 text-xs text-emerald-900">
                                <x-icon name="lock" class="h-3.5 w-3.5 flex-shrink-0" />
                                <span>Button: <strong class="font-semibold">Send message</strong> → opens WhatsApp<span x-show="whatsappPhone" x-text="' with ' + whatsappPhone"></span>. Every format is a click-to-WhatsApp ad; the call to action is fixed.</span>
                            </div>
                        </div>

                        {{-- AI brief --}}
                        <div class="rounded-xl border border-violet-200 bg-violet-50/40 p-4">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="ai_brand" class="mb-1 block text-xs font-medium text-gray-600">Brand / business name</label>
                                    <input id="ai_brand" type="text" x-model="ai.brand" maxlength="120" class="input-field text-sm py-1.5" placeholder="e.g. Sharma Sweets">
                                </div>
                                <div>
                                    <label for="ai_offer" class="mb-1 block text-xs font-medium text-gray-600">Offer or details to use (optional)</label>
                                    <input id="ai_offer" type="text" x-model="ai.offer" maxlength="300" class="input-field text-sm py-1.5" placeholder="e.g. 20% off until 30 Nov, free delivery in Jaipur">
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="ai_product" class="mb-1 block text-xs font-medium text-gray-600">What are you advertising? <span class="text-red-500">*</span></label>
                                    <textarea id="ai_product" rows="2" x-model="ai.product" maxlength="600" class="input-field text-sm" placeholder="e.g. Home-made Diwali gift boxes with dry fruits and sweets, delivered across Jaipur"></textarea>
                                </div>
                                <div>
                                    <label for="ai_audience" class="mb-1 block text-xs font-medium text-gray-600">Audience (optional)</label>
                                    <input id="ai_audience" type="text" x-model="ai.audience" maxlength="300" class="input-field text-sm py-1.5" placeholder="e.g. working parents aged 28–45 in Jaipur">
                                </div>
                                <div>
                                    <label for="ai_goal" class="mb-1 block text-xs font-medium text-gray-600">Goal (optional)</label>
                                    <input id="ai_goal" type="text" x-model="ai.goal" maxlength="300" class="input-field text-sm py-1.5" placeholder="e.g. pre-orders on WhatsApp">
                                </div>
                                <div>
                                    <label for="ai_tone" class="mb-1 block text-xs font-medium text-gray-600">Tone (optional)</label>
                                    <input id="ai_tone" type="text" x-model="ai.tone" maxlength="120" class="input-field text-sm py-1.5" placeholder="friendly, festive, premium…">
                                </div>
                                <div>
                                    <label for="ai_language" class="mb-1 block text-xs font-medium text-gray-600">Language</label>
                                    <select id="ai_language" x-model="ai.language" class="input-field text-sm py-1.5">
                                        @foreach (['English', 'Hindi', 'Hinglish', 'Tamil', 'Telugu', 'Kannada', 'Malayalam', 'Marathi', 'Gujarati', 'Bengali', 'Punjabi'] as $language)
                                            <option value="{{ $language }}">{{ $language }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <span class="mb-1 block text-xs font-medium text-gray-600">Brand asset for the image (optional)</span>
                                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-dashed border-violet-300 bg-white px-3 py-2 text-xs text-gray-600 hover:border-violet-500">
                                        <x-icon name="upload" class="h-4 w-4" />
                                        <span x-text="ai.referenceFile ? ai.referenceFile.name : (ai.reference_path ? 'Brand asset attached' : 'Upload logo or product photo (JPG/PNG)')"></span>
                                        <input type="file" class="hidden" accept="image/png,image/jpeg,image/webp" @change="onReferenceFile">
                                    </label>
                                    <p class="mt-1 text-xs text-gray-500">Used only as a visual reference so colours and product look stay on-brand.</p>
                                </div>
                            </div>
                            <div class="mt-3 flex flex-wrap items-center gap-3">
                                <button type="button" @click="generateCopy()" :disabled="ai.loading || !ai.product || ai.product.trim().length < 3 || !aiAvailable"
                                        class="inline-flex items-center gap-2 rounded-xl bg-violet-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-violet-700 disabled:cursor-not-allowed disabled:opacity-50">
                                    <span x-show="ai.loading" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                    <span x-text="ai.loading ? 'Writing…' : 'Generate 3 ad copy sets'"></span>
                                </button>
                                <p class="text-xs text-gray-500">
                                    @if ($aiAvailable)
                                        Charged to your wallet only when the workspace has token pricing configured{{ $aiCopyCostHint > 0 ? ' (≈ ₹' . number_format($aiCopyCostHint, 2) . ' per generation)' : '' }}.
                                    @else
                                        Ask your Lead365 admin to enable AI creative.
                                    @endif
                                </p>
                            </div>
                            <p x-show="ai.error" x-text="ai.error" class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-700"></p>
                            <p x-show="ai.warning" x-text="ai.warning" class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800"></p>

                            {{-- Variations --}}
                            <template x-if="ai.variations.length > 0">
                                <div class="mt-4 grid gap-3 md:grid-cols-3">
                                    <template x-for="(variation, index) in ai.variations" :key="index">
                                        <button type="button" @click="applyVariation(index)"
                                                class="rounded-xl border p-3 text-left transition-colors"
                                                :class="ai.selected === index ? 'border-violet-500 bg-white ring-2 ring-violet-200' : 'border-gray-200 bg-white hover:border-violet-300'">
                                            <p class="text-[11px] font-semibold uppercase tracking-wider text-violet-600">Variation <span x-text="index + 1"></span></p>
                                            <p class="mt-1 text-sm font-semibold text-gray-900" x-text="variation.headline"></p>
                                            <p class="mt-1 text-xs leading-5 text-gray-600" x-text="variation.primary_text"></p>
                                            <p class="mt-2 text-xs text-gray-500"><span class="font-medium text-gray-700">WhatsApp:</span> <span x-text="variation.welcome_message || '—'"></span></p>
                                            <span class="mt-2 inline-block text-xs font-semibold text-violet-700" x-text="ai.selected === index ? ' Applied to the ad' : 'Use this one'"></span>
                                        </button>
                                    </template>
                                </div>
                            </template>
                        </div>

                        {{-- Media · Normal: single image --}}
                        <div x-show="form.format === 'image'">
                            <span class="mb-2 block text-sm font-medium text-gray-700">Image <span class="text-xs font-normal text-gray-400">· square 1:1 works best; 1080×1080 px recommended</span></span>
                            <div class="grid gap-4 sm:grid-cols-[200px_minmax(0,1fr)]">
                                <div class="relative aspect-square overflow-hidden rounded-xl border border-gray-200 bg-gray-50">
                                    <template x-if="form.imagePreview">
                                        <img :src="form.imagePreview" alt="Ad image" class="h-full w-full object-cover">
                                    </template>
                                    <template x-if="!form.imagePreview">
                                        <div class="flex h-full w-full flex-col items-center justify-center gap-1 text-gray-400">
                                            <x-icon name="whatsapp" class="h-7 w-7" />
                                            <span class="text-xs">No image yet</span>
                                        </div>
                                    </template>
                                    <button type="button" x-show="form.imagePreview" @click="clearImage()" class="absolute right-1.5 top-1.5 rounded-full bg-white/90 p-1 text-gray-500 shadow hover:text-red-600" aria-label="Remove image">
                                        <x-icon name="x" class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                                <div class="space-y-3">
                                    <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5" role="group" aria-label="Image source">
                                        <template x-for="option in [['upload', 'Upload'], ['ai', 'AI image'], ['url', 'Image URL']]" :key="option[0]">
                                            <button type="button" @click="setImageSource(option[0])" class="rounded-md px-3 py-1 text-xs font-semibold" :class="form.imageSource === option[0] ? 'bg-white text-gray-900 shadow-sm ring-1 ring-gray-200' : 'text-gray-500 hover:text-gray-800'" x-text="option[1]"></button>
                                        </template>
                                    </div>

                                    <div x-show="form.imageSource === 'upload'">
                                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-dashed border-gray-300 bg-white px-3 py-2 text-sm text-gray-600 hover:border-blue-400">
                                            <x-icon name="upload" class="h-4 w-4" /> Choose a JPG or PNG (max 6 MB)
                                            <input type="file" class="hidden" accept="image/png,image/jpeg,image/webp" @change="onUpload">
                                        </label>
                                        <p x-show="uploading" class="mt-1 text-xs text-gray-500">Uploading…</p>
                                        <p x-show="uploadError && uploadErrorIndex === null" x-text="uploadError" class="mt-1 text-xs text-red-600"></p>
                                    </div>

                                    <div x-show="form.imageSource === 'ai'" class="space-y-2">
                                        <textarea rows="2" x-model="ai.imagePrompt" maxlength="700" class="input-field text-sm" placeholder="Describe the image: product on a festive table, warm light, top-down shot, no text"></textarea>
                                        <div class="flex flex-wrap items-center gap-3">
                                            <button type="button" @click="generateImage()" :disabled="ai.imageLoading || !ai.imagePrompt || ai.imagePrompt.trim().length < 3 || !aiAvailable"
                                                    class="inline-flex items-center gap-2 rounded-xl bg-violet-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-violet-700 disabled:cursor-not-allowed disabled:opacity-50">
                                                <span x-show="ai.imageLoading" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                                <span x-text="ai.imageLoading ? 'Painting… (10–30 s)' : 'Generate image'"></span>
                                            </button>
                                            <p class="text-xs text-gray-500">Uses the brand asset above if you attached one{{ $aiImageCost > 0 ? ' · ≈ ₹' . number_format($aiImageCost, 2) . ' per image' : '' }}.</p>
                                        </div>
                                    </div>

                                    <div x-show="form.imageSource === 'url'">
                                        <input type="url" name="image_url" x-model="form.image_url" maxlength="500" class="input-field text-sm" placeholder="https://…/product.jpg (must be publicly reachable)">
                                        <p class="mt-1 text-xs text-gray-500">Meta downloads the image from this address when the ad is created.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Media · Video --}}
                        <div x-show="form.format === 'video'">
                            <span class="mb-2 block text-sm font-medium text-gray-700">Video <span class="text-xs font-normal text-gray-400">· MP4 or MOV, up to {{ $uploadLimits['video_mb'] }} MB · 1:1 or 4:5, 1080 px wide, under 60 s performs best</span></span>
                            <div class="grid gap-4 sm:grid-cols-[200px_minmax(0,1fr)]">
                                <div class="relative aspect-square overflow-hidden rounded-xl border border-gray-200 bg-gray-900">
                                    <template x-if="form.videoPreview">
                                        <video :src="form.videoPreview" controls muted playsinline preload="metadata" class="h-full w-full bg-black object-contain"></video>
                                    </template>
                                    <template x-if="!form.videoPreview">
                                        <div class="flex h-full w-full flex-col items-center justify-center gap-1 text-gray-400">
                                            <x-icon name="video" class="h-7 w-7" />
                                            <span class="text-xs">No video yet</span>
                                        </div>
                                    </template>
                                    <button type="button" x-show="form.videoPreview" @click="clearVideo()" class="absolute right-1.5 top-1.5 rounded-full bg-white/90 p-1 text-gray-500 shadow hover:text-red-600" aria-label="Remove video">
                                        <x-icon name="x" class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                                <div class="space-y-3">
                                    <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5" role="group" aria-label="Video source">
                                        <template x-for="option in [['upload', 'Upload'], ['url', 'Video URL']]" :key="option[0]">
                                            <button type="button" @click="setVideoSource(option[0])" class="rounded-md px-3 py-1 text-xs font-semibold" :class="form.videoSource === option[0] ? 'bg-white text-gray-900 shadow-sm ring-1 ring-gray-200' : 'text-gray-500 hover:text-gray-800'" x-text="option[1]"></button>
                                        </template>
                                    </div>

                                    <div x-show="form.videoSource === 'upload'">
                                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-dashed border-gray-300 bg-white px-3 py-2 text-sm text-gray-600 hover:border-blue-400">
                                            <x-icon name="upload" class="h-4 w-4" />
                                            <span x-text="form.videoName || 'Choose an MP4 or MOV (max {{ $uploadLimits['video_mb'] }} MB)'"></span>
                                            <input type="file" class="hidden" accept="video/mp4,video/quicktime,video/x-m4v,.mp4,.mov,.m4v" @change="onVideoUpload">
                                        </label>
                                        <p x-show="uploading && form.format === 'video'" class="mt-1 text-xs text-gray-500">Uploading… large videos can take a minute.</p>
                                        <p x-show="uploadError && uploadErrorIndex === null" x-text="uploadError" class="mt-1 text-xs text-red-600"></p>
                                        <p class="mt-1 text-xs text-gray-400">Pushed to your Meta ad account's video library when the campaign is published.</p>
                                    </div>

                                    <div x-show="form.videoSource === 'url'">
                                        <input type="url" name="video_url" x-model="form.video_url" maxlength="500" class="input-field text-sm" placeholder="https://…/promo.mp4 (publicly reachable MP4)">
                                        <p class="mt-1 text-xs text-gray-500">Meta imports the video from this address when the ad is created.</p>
                                    </div>
                                </div>
                            </div>

                            {{-- Thumbnail (optional) --}}
                            <div class="mt-4 rounded-xl border border-gray-200 p-3">
                                <span class="mb-2 block text-xs font-medium text-gray-600">Thumbnail (optional) · Meta picks a frame when left empty</span>
                                <div class="flex flex-wrap items-center gap-3">
                                    <div class="relative h-16 w-16 flex-shrink-0 overflow-hidden rounded-lg border border-gray-200 bg-gray-50">
                                        <template x-if="form.imagePreview"><img :src="form.imagePreview" alt="" class="h-full w-full object-cover"></template>
                                        <template x-if="!form.imagePreview"><div class="flex h-full w-full items-center justify-center text-gray-300"><x-icon name="popup" class="h-5 w-5" /></div></template>
                                    </div>
                                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-dashed border-gray-300 bg-white px-3 py-1.5 text-xs text-gray-600 hover:border-blue-400">
                                        <x-icon name="upload" class="h-4 w-4" /> Upload JPG/PNG
                                        <input type="file" class="hidden" accept="image/png,image/jpeg,image/webp" @change="onUpload">
                                    </label>
                                    <input type="url" name="image_url" x-model="form.image_url" maxlength="500" class="input-field w-56 py-1.5 text-xs" placeholder="…or paste an image URL">
                                    <button type="button" x-show="form.imagePreview || form.image_url" @click="clearImage()" class="text-xs font-semibold text-gray-500 hover:text-red-600">Remove</button>
                                </div>
                            </div>
                        </div>

                        {{-- Media · Carousel: 2–10 cards --}}
                        <div x-show="form.format === 'carousel'">
                            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                <span class="block text-sm font-medium text-gray-700">Cards <span class="text-xs font-normal text-gray-400">· 1:1 images, 1080×1080 px · each card opens the same WhatsApp chat</span></span>
                                <button type="button" @click="addCard()" :disabled="form.cards.length >= {{ $carouselLimits['max'] }}" class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"><x-icon name="plus" class="h-3.5 w-3.5" /> Add card (<span x-text="form.cards.length"></span>/{{ $carouselLimits['max'] }})</button>
                            </div>
                            <div class="space-y-3">
                                <template x-for="(card, index) in form.cards" :key="index">
                                    <div class="rounded-xl border border-gray-200 p-3">
                                        <div class="mb-2 flex items-center justify-between gap-2">
                                            <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Card <span x-text="index + 1"></span></span>
                                            <button type="button" @click="removeCard(index)" :disabled="form.cards.length <= {{ $carouselLimits['min'] }}" class="text-xs font-semibold text-gray-400 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-40">Remove</button>
                                        </div>
                                        <div class="grid gap-3 sm:grid-cols-[120px_minmax(0,1fr)]">
                                            <div class="relative aspect-square overflow-hidden rounded-lg border border-gray-200 bg-gray-50">
                                                <template x-if="card.imagePreview || card.image_url"><img :src="card.imagePreview || card.image_url" alt="" class="h-full w-full object-cover"></template>
                                                <template x-if="!card.imagePreview && !card.image_url"><div class="flex h-full w-full items-center justify-center text-gray-300"><x-icon name="popup" class="h-5 w-5" /></div></template>
                                            </div>
                                            <div class="space-y-2">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-dashed border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-600 hover:border-blue-400">
                                                        <x-icon name="upload" class="h-3.5 w-3.5" /> <span x-text="card.image_path ? 'Replace image' : 'Upload image'"></span>
                                                        <input type="file" class="hidden" accept="image/png,image/jpeg,image/webp" @change="onCardUpload($event, index)">
                                                    </label>
                                                    <input type="text" :name="'cards[' + index + '][image_url]'" x-model="card.image_url" maxlength="500" class="input-field w-52 py-1.5 text-xs" placeholder="…or image URL (https://…)" @input="card.image_path = ''; card.imagePreview = ''">
                                                    <input type="hidden" :name="'cards[' + index + '][image_path]'" x-model="card.image_path">
                                                </div>
                                                <input type="text" :name="'cards[' + index + '][headline]'" x-model="card.headline" maxlength="70" class="input-field py-1.5 text-sm" :placeholder="'Card ' + (index + 1) + ' headline, e.g. Kaju Katli ₹499'" required>
                                                <input type="text" :name="'cards[' + index + '][description]'" x-model="card.description" maxlength="80" class="input-field py-1.5 text-xs" placeholder="Description (optional), e.g. 500 g · ships in 24 h">
                                                <p x-show="uploadError && uploadErrorIndex === index" x-text="uploadError" class="text-xs text-red-600"></p>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Copy --}}
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2" x-show="form.format !== 'carousel'">
                                <div class="mb-1 flex items-center justify-between">
                                    <label for="headline" class="block text-sm font-medium text-gray-700">Headline <span class="text-red-500">*</span></label>
                                    <span class="text-xs" :class="form.headline.length > 40 ? 'text-amber-600' : 'text-gray-400'" x-text="form.headline.length + ' / 40 recommended'"></span>
                                </div>
                                <input id="headline" type="text" name="headline" x-model="form.headline" maxlength="70" class="input-field" placeholder="e.g. Diwali gift boxes, delivered" :required="form.format !== 'carousel'">
                            </div>
                            <div class="sm:col-span-2">
                                <div class="mb-1 flex items-center justify-between">
                                    <label for="primary_text" class="block text-sm font-medium text-gray-700">Primary text <span class="text-red-500">*</span></label>
                                    <span class="text-xs" :class="form.primary_text.length > 125 ? 'text-amber-600' : 'text-gray-400'" x-text="form.primary_text.length + ' / 125 recommended'"></span>
                                </div>
                                <textarea id="primary_text" rows="3" name="primary_text" x-model="form.primary_text" maxlength="2200" class="input-field" placeholder="One clear benefit, one soft call to action. e.g. Hand-packed Diwali boxes with dry fruits and kaju katli. Message us on WhatsApp to pre-order — free delivery in Jaipur." required></textarea>
                            </div>
                            <div x-show="form.format !== 'carousel'">
                                <label for="description" class="mb-1 block text-sm font-medium text-gray-700">Description <span class="text-xs font-normal text-gray-400">optional</span></label>
                                <input id="description" type="text" name="description" x-model="form.description" maxlength="80" class="input-field" placeholder="e.g. From ₹499 · Pre-order open">
                            </div>
                            <div>
                                <label for="welcome_message" class="mb-1 block text-sm font-medium text-gray-700">Pre-filled WhatsApp message <span class="text-xs font-normal text-gray-400">optional</span></label>
                                <input id="welcome_message" type="text" name="welcome_message" x-model="form.welcome_message" maxlength="160" class="input-field" placeholder="Hi, I'm interested in the Diwali gift boxes. Please share details.">
                                <p class="mt-1 text-xs text-gray-500">Appears in the customer's chat box after they tap the ad — they just press send.</p>
                            </div>
                            <div class="sm:col-span-2">
                                <label for="greeting" class="mb-1 block text-sm font-medium text-gray-700">Welcome screen greeting <span class="text-xs font-normal text-gray-400">optional</span></label>
                                <input id="greeting" type="text" name="greeting" x-model="form.greeting" maxlength="200" class="input-field" placeholder="Hi! Thanks for messaging Sharma Sweets. How can we help?">
                            </div>
                        </div>

                        {{-- Welcome screen: pre-filled message · quick replies (ice breakers) · call button --}}
                        <div class="mt-5 rounded-xl border border-gray-200 bg-gray-50/60 p-4">
                            <div class="mb-3">
                                <p class="text-sm font-semibold text-gray-800">What the customer can do on the welcome screen</p>
                                <p class="text-xs text-gray-500">Pick one — the pre-filled message above, tappable quick replies, or a Call button.</p>
                            </div>
                            <div class="grid gap-2 sm:grid-cols-3">
                                <label class="cursor-pointer rounded-xl border p-3 transition-colors" :class="welcomeMode === 'prefill' ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-200' : 'border-gray-200 bg-white hover:border-blue-200'">
                                    <input type="radio" name="welcome_mode" value="prefill" x-model="welcomeMode" class="sr-only">
                                    <span class="block text-sm font-semibold text-gray-800">Pre-filled message</span>
                                    <span class="block text-xs text-gray-500">The customer presses send on the message you wrote above.</span>
                                </label>
                                <label class="cursor-pointer rounded-xl border p-3 transition-colors" :class="welcomeMode === 'icebreakers' ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-200' : 'border-gray-200 bg-white hover:border-blue-200'">
                                    <input type="radio" name="welcome_mode" value="icebreakers" x-model="welcomeMode" class="sr-only">
                                    <span class="block text-sm font-semibold text-gray-800">Quick replies</span>
                                    <span class="block text-xs text-gray-500">Up to 3 tappable options — e.g. "Share price list". No typing needed.</span>
                                </label>
                                <label class="cursor-pointer rounded-xl border p-3 transition-colors" :class="welcomeMode === 'call' ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-200' : 'border-gray-200 bg-white hover:border-blue-200'">
                                    <input type="radio" name="welcome_mode" value="call" x-model="welcomeMode" class="sr-only">
                                    <span class="block text-sm font-semibold text-gray-800">Call button</span>
                                    <span class="block text-xs text-gray-500">Adds a Call button next to the greeting (Engagement objective only).</span>
                                </label>
                            </div>
                            <div x-show="welcomeMode === 'icebreakers'" class="mt-3 grid gap-2 sm:grid-cols-3">
                                <template x-for="(title, index) in form.icebreakers" :key="'icebreaker-' + index">
                                    <input type="text" :name="'icebreakers[' + index + ']'" x-model="form.icebreakers[index]" maxlength="60" class="input-field bg-white py-2 text-sm" :placeholder="['e.g. Share price list', 'e.g. Book a visit', 'e.g. Talk to sales'][index]">
                                </template>
                                <p class="text-xs text-gray-500 sm:col-span-3">Keep each option under 40 characters. Leave the third empty if you only need two.</p>
                            </div>
                            <div x-show="welcomeMode === 'call'" class="mt-3">
                                <template x-if="welcomeMode === 'call'"><input type="hidden" name="call_prompt" value="1"></template>
                                <input type="text" name="call_prompt_message" x-model="form.call_prompt_message" maxlength="160" class="input-field bg-white py-2 text-sm" placeholder="Call prompt text · e.g. Prefer to talk? Call us now and we will help you right away.">
                                <p class="mt-1 text-xs text-gray-500">Shown above the Call button. Customers call the WhatsApp Business number of this campaign.</p>
                            </div>
                        </div>

                        {{-- Advantage+ creative (optional) --}}
                        <label class="mt-4 flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-3">
                            <input type="checkbox" name="enhancements" value="1" x-model="form.enhancements" class="mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span>
                                <span class="block text-sm font-medium text-gray-800">Advantage+ creative enhancements <span class="text-xs font-normal text-gray-400">optional</span></span>
                                <span class="block text-xs text-gray-500">Meta may adjust brightness, contrast and text placement automatically to improve results. Off = the ad looks exactly as you designed it.</span>
                            </span>
                        </label>
                    </div>
                </section>

                {{-- STEP 3 · AUDIENCE --}}
                <section x-show="step === 3" class="card space-y-5 p-6">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">3 · Audience</h3>
                        <p class="text-xs text-gray-500">Keep it broad enough for Meta to find people who message — narrow audiences raise your cost per conversation. Meta optimises for <strong class="font-medium text-gray-600">conversations</strong>.</p>
                    </div>

                    {{-- Saved audiences: reuse a set of locations / interests / demographics --}}
                    <div class="flex flex-wrap items-center gap-2 rounded-xl border border-gray-200 bg-gray-50/70 px-3 py-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">Saved audiences</span>
                        <select x-model="selectedAudience" @change="loadAudience()" class="w-auto rounded-lg border-gray-300 bg-white py-1 pl-2 pr-8 text-xs font-medium text-gray-700 focus:border-blue-500 focus:ring-blue-500">
                            <option value="">— Load an audience —</option>
                            <template x-for="aud in savedAudiences" :key="aud.key">
                                <option :value="aud.key" x-text="aud.name"></option>
                            </template>
                        </select>
                        <button type="button" x-show="selectedAudience" @click="deleteAudience()" class="text-xs font-medium text-red-600 hover:text-red-700">Delete</button>
                        <span class="hidden h-4 w-px bg-gray-200 sm:block"></span>
                        <input type="text" x-model="audienceName" maxlength="60" placeholder="Name this audience" class="w-44 rounded-lg border-gray-300 bg-white py-1 px-2 text-xs focus:border-blue-500 focus:ring-blue-500">
                        <button type="button" @click="saveAudience()" :disabled="audienceSaving" class="inline-flex items-center gap-1 rounded-lg bg-gray-800 px-2.5 py-1 text-xs font-semibold text-white hover:bg-gray-700 disabled:opacity-50">
                            <x-icon name="star" class="h-3 w-3" /> <span x-text="audienceSaving ? 'Saving…' : 'Save current audience'"></span>
                        </button>
                        <p x-show="audienceMessage" x-text="audienceMessage" class="basis-full text-xs sm:basis-auto" :class="audienceError ? 'text-red-600' : 'text-emerald-600'"></p>
                    </div>

                    <div class="relative">
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <span class="text-sm font-medium text-gray-700">Locations</span>
                            <input type="search" x-model="countrySearch" placeholder="Search country…" class="input-field w-48 py-1 text-xs">
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="country in filteredCountries" :key="country.code">
                                <button type="button" @click="toggleCountry(country.code)"
                                        class="rounded-full border px-3 py-1 text-xs font-medium transition-colors"
                                        :class="form.countries.includes(country.code) ? 'border-blue-600 bg-blue-600 text-white' : 'border-gray-200 bg-white text-gray-600 hover:border-blue-300'"
                                        :aria-pressed="form.countries.includes(country.code) ? 'true' : 'false'"
                                        x-text="country.name + (form.countries.includes(country.code) ? ' <x-icon name="check" class="h-4 w-4 inline" />' : '')"></button>
                            </template>
                        </div>
                        <template x-for="code in form.countries" :key="'c-' + code">
                            <input type="hidden" name="countries[]" :value="code">
                        </template>
                        <p class="mt-2 text-xs text-gray-500"><span x-text="form.countries.length"></span> selected. Meta shows the ad only in these countries.</p>

                        {{-- Detailed locations: cities / states / pin codes from Meta's search --}}
                        <div class="mt-4 border-t border-gray-100 pt-4">
                            <span class="text-sm font-medium text-gray-700">Cities, states or pin codes <span class="text-xs font-normal text-gray-400">optional · narrows the countries above</span></span>
                            <div class="relative mt-2">
                                <input type="search" x-model="locationQuery" @input.debounce.400ms="searchTargeting('location')" @keydown.enter.prevent
                                       class="input-field py-2 text-sm" placeholder="Start typing a city, state or pin code…">
                                <span x-show="locationLoading" x-cloak class="absolute right-3 top-2.5 h-4 w-4 animate-spin rounded-full border-2 border-gray-300 border-t-blue-600"></span>
                            </div>
                            <div x-show="locationResults.length" class="absolute z-20 mt-1 w-full overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">
                                <template x-for="result in locationResults" :key="result.value">
                                    <button type="button" @click="addPlace(result)" class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-gray-50">
                                        <span class="truncate font-medium text-gray-800" x-text="result.label"></span>
                                        <span class="flex-shrink-0 text-xs text-gray-400" x-text="result.hint"></span>
                                    </button>
                                </template>
                            </div>
                            <p x-show="locationError" x-cloak x-text="locationError" class="mt-1 text-xs text-amber-700"></p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <template x-for="place in form.places" :key="place.type + '-' + place.key">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-100">
                                        <span x-text="place.name"></span>
                                        <button type="button" @click="removePlace(place)" class="text-blue-400 hover:text-blue-700" aria-label="Remove"><x-icon name="x" class="h-3 w-3" /></button>
                                    </span>
                                </template>
                            </div>
                            <input type="hidden" name="cities" x-bind:value="placesJson('city')">
                            <input type="hidden" name="regions" x-bind:value="placesJson('region')">
                            <input type="hidden" name="zips" x-bind:value="placesJson('zip')">
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="age_min" class="mb-1 block text-sm font-medium text-gray-700">Minimum age</label>
                            <select id="age_min" name="age_min" x-model.number="form.age_min" class="input-field">
                                <template x-for="age in ages" :key="'min-' + age"><option :value="age" x-text="age" :selected="form.age_min === age"></option></template>
                            </select>
                        </div>
                        <div>
                            <label for="age_max" class="mb-1 block text-sm font-medium text-gray-700">Maximum age</label>
                            <select id="age_max" name="age_max" x-model.number="form.age_max" class="input-field">
                                <template x-for="age in ages" :key="'max-' + age"><option :value="age" x-text="age === 65 ? '65+' : String(age)" :selected="form.age_max === age"></option></template>
                            </select>
                        </div>
                        <div>
                            <span class="mb-1 block text-sm font-medium text-gray-700">Gender</span>
                            <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5" role="group" aria-label="Gender">
                                <template x-for="option in [['all', 'All'], ['1', 'Men'], ['2', 'Women']]" :key="option[0]">
                                    <button type="button" @click="form.gender = option[0]" class="rounded-md px-3 py-1.5 text-xs font-semibold" :class="form.gender === option[0] ? 'bg-white text-gray-900 shadow-sm ring-1 ring-gray-200' : 'text-gray-500 hover:text-gray-800'" x-text="option[1]"></button>
                                </template>
                            </div>
                            <template x-if="form.gender !== 'all'"><input type="hidden" name="genders[]" :value="form.gender"></template>
                        </div>
                    </div>

                    {{-- Interests (detailed targeting) --}}
                    <div class="relative">
                        <span class="mb-1 block text-sm font-medium text-gray-700">Interests <span class="text-xs font-normal text-gray-400">optional · detailed targeting from Meta</span></span>
                        <div class="relative">
                            <input type="search" x-model="interestQuery" @input.debounce.400ms="searchTargeting('interest')" @keydown.enter.prevent
                                   class="input-field py-2 text-sm" placeholder="Search interests · e.g. online shopping, real estate, travel">
                            <span x-show="interestLoading" x-cloak class="absolute right-3 top-2.5 h-4 w-4 animate-spin rounded-full border-2 border-gray-300 border-t-blue-600"></span>
                        </div>
                        <div x-show="interestResults.length" class="absolute z-20 mt-1 w-full overflow-hidden rounded-xl border border-gray-200 bg-white shadow-lg">
                            <template x-for="result in interestResults" :key="result.value">
                                <button type="button" @click="addInterest(result)" class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-gray-50">
                                    <span class="truncate font-medium text-gray-800" x-text="result.label"></span>
                                    <span class="flex-shrink-0 text-xs text-gray-400" x-text="result.hint"></span>
                                </button>
                            </template>
                        </div>
                        <p x-show="interestError" x-cloak x-text="interestError" class="mt-1 text-xs text-amber-700"></p>
                        <div class="mt-2 flex min-h-[26px] flex-wrap gap-1.5">
                            <template x-for="interest in form.interests" :key="interest.id">
                                <span class="inline-flex items-center gap-1 rounded-full bg-violet-50 px-2.5 py-0.5 text-xs font-medium text-violet-700 ring-1 ring-inset ring-violet-100">
                                    <span x-text="interest.name"></span>
                                    <button type="button" @click="removeInterest(interest)" class="text-violet-400 hover:text-violet-700" aria-label="Remove"><x-icon name="x" class="h-3 w-3" /></button>
                                </span>
                            </template>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">People with any of these interests (OR). Leave empty to target everyone in the locations.</p>
                        <input type="hidden" name="interests" x-bind:value="JSON.stringify(form.interests)">
                    </div>

                    {{-- Platforms & placements --}}
                    <div>
                        <span class="mb-1 block text-sm font-medium text-gray-700">Platforms</span>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="platform in [['facebook', 'Facebook'], ['instagram', 'Instagram']]" :key="platform[0]">
                                <button type="button" @click="togglePlatform(platform[0])"
                                        class="rounded-full border px-3 py-1 text-xs font-medium transition-colors"
                                        :class="form.platforms.includes(platform[0]) ? 'border-blue-600 bg-blue-600 text-white' : 'border-gray-200 bg-white text-gray-600 hover:border-blue-300'"
                                        x-text="platform[1] + (form.platforms.includes(platform[0]) ? ' <x-icon name="check" class="h-4 w-4 inline" />' : '')"></button>
                            </template>
                        </div>
                        <template x-for="platform in form.platforms" :key="'p-' + platform"><input type="hidden" name="platforms[]" :value="platform"></template>
                        <p class="mt-1 text-xs text-gray-500">Facebook is the default. Instagram needs an Instagram account linked to your Facebook Page.</p>

                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            <span class="text-sm font-medium text-gray-700">Placements</span>
                            <div class="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5" role="group" aria-label="Placements">
                                <button type="button" @click="form.placements_mode = 'auto'" class="rounded-md px-3 py-1 text-xs font-semibold" :class="form.placements_mode === 'auto' ? 'bg-white text-gray-900 shadow-sm ring-1 ring-gray-200' : 'text-gray-500 hover:text-gray-700'">Automatic</button>
                                <button type="button" @click="form.placements_mode = 'manual'" class="rounded-md px-3 py-1 text-xs font-semibold" :class="form.placements_mode === 'manual' ? 'bg-white text-gray-900 shadow-sm ring-1 ring-gray-200' : 'text-gray-500 hover:text-gray-700'">Choose manually</button>
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-gray-500" x-text="form.placements_mode === 'auto' ? 'Meta places the ad where it performs best (Advantage+ placements) on the platforms above.' : 'Pick where the ad may appear. Feed and Stories usually give WhatsApp ads the most conversations.'"></p>
                        <div x-show="form.placements_mode === 'manual'" class="mt-3 grid gap-2 sm:grid-cols-2">
                            <template x-for="position in facebookPositions" :key="'fb-' + position.key">
                                <label class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-xs text-gray-700" x-show="form.platforms.includes('facebook')">
                                    <input type="checkbox" :value="position.key" x-model="form.placements" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span x-text="position.label"></span>
                                </label>
                            </template>
                            <template x-for="position in instagramPositions" :key="'ig-' + position.key">
                                <label class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-xs text-gray-700" x-show="form.platforms.includes('instagram')">
                                    <input type="checkbox" :value="position.key" x-model="form.placements" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    <span x-text="position.label"></span>
                                </label>
                            </template>
                        </div>
                        <input type="hidden" name="placements_mode" x-bind:value="form.placements_mode">
                        <template x-for="placement in form.placements" :key="'pl-' + placement"><input type="hidden" name="placements[]" :value="placement"></template>
                    </div>
                </section>

                {{-- STEP 4 · BUDGET --}}
                <section x-show="step === 4" class="card space-y-5 p-6">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">4 · Budget &amp; duration</h3>
                        <p class="mt-1 text-xs text-gray-500">Meta bills per impression in <span x-text="currency"></span>. The budget is a cap, not a target — you can pause any time.</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <span class="mb-1 block text-sm font-medium text-gray-700">Budget type</span>
                            <div class="grid gap-2 sm:grid-cols-2">
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3" :class="form.budget_type === 'daily' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-blue-200'">
                                    <input type="radio" name="budget_type" value="daily" x-model="form.budget_type" class="mt-1">
                                    <span><span class="block text-sm font-semibold text-gray-800">Daily budget</span><span class="block text-xs text-gray-500">Same amount every day until the end date (or until paused). Recommended.</span></span>
                                </label>
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3" :class="form.budget_type === 'lifetime' ? 'border-blue-500 bg-blue-50' : 'border-gray-200 hover:border-blue-200'">
                                    <input type="radio" name="budget_type" value="lifetime" x-model="form.budget_type" class="mt-1">
                                    <span><span class="block text-sm font-semibold text-gray-800">Lifetime budget</span><span class="block text-xs text-gray-500">One total spread over the whole run — needs an end date.</span></span>
                                </label>
                            </div>
                        </div>
                        <div>
                            <label for="budget_amount" class="mb-1 block text-sm font-medium text-gray-700"><span x-text="form.budget_type === 'daily' ? 'Daily' : 'Total'"></span> budget (<span x-text="currency"></span>) <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-gray-400" x-text="currencySymbol"></span>
                                <input id="budget_amount" type="number" name="budget_amount" min="1" step="1" x-model.number="form.budget_amount" class="input-field pl-8" required>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                <template x-for="amount in [300, 500, 1000, 2000]" :key="amount">
                                    <button type="button" @click="form.budget_amount = amount" class="rounded-full border border-gray-200 px-2.5 py-0.5 text-xs text-gray-600 hover:border-blue-400 hover:text-blue-700" x-text="currencySymbol + amount + (form.budget_type === 'daily' ? '/day' : '')"></button>
                                </template>
                            </div>
                            <p class="mt-2 text-xs text-gray-500">Meta's minimum is about ₹80/day; ₹300+ per day gives the delivery system enough data to optimise.</p>
                        </div>
                        <div class="grid gap-3">
                            <div>
                                <label for="start_date" class="mb-1 block text-sm font-medium text-gray-700">Start date <span class="text-xs font-normal text-gray-400">optional</span></label>
                                <input id="start_date" type="date" name="start_date" min="{{ $today }}" x-model="form.start_date" class="input-field">
                            </div>
                            <div>
                                <label for="end_date" class="mb-1 block text-sm font-medium text-gray-700">End date <span class="text-xs font-normal text-gray-400" x-text="form.budget_type === 'lifetime' ? '· required for lifetime budget' : '· optional, blank = until paused'"></span></label>
                                <input id="end_date" type="date" name="end_date" :min="form.start_date || '{{ $today }}'" x-model="form.end_date" class="input-field" :required="form.budget_type === 'lifetime'">
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <template x-for="days in [7, 14, 30]" :key="days">
                                        <button type="button" @click="setDuration(days)" class="rounded-full border border-gray-200 px-2.5 py-0.5 text-xs text-gray-600 hover:border-blue-400 hover:text-blue-700" x-text="days + ' days'"></button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <div class="rounded-xl border border-blue-100 bg-blue-50/60 p-4 sm:col-span-2">
                            <div class="flex flex-wrap items-end justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">Estimated total</p>
                                    <p class="mt-1 text-2xl font-bold text-gray-900" x-text="estimatedTotal === null ? '—' : currencySymbol + estimatedTotal.toLocaleString('en-IN')"></p>
                                </div>
                                <p class="text-xs text-blue-800" x-text="estimateHint"></p>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- STEP 5 · REVIEW --}}
                <section x-show="step === 5" class="card space-y-5 p-6">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">5 · Review &amp; publish</h3>
                        <p class="text-xs text-gray-500">This is what Lead365 will create on Meta: one campaign, one ad set, one creative and one ad.</p>
                    </div>
                    <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                        <div><dt class="text-xs font-medium text-gray-400">Page</dt><dd class="font-medium text-gray-800" x-text="pageName || '—'"></dd></div>
                        <div><dt class="text-xs font-medium text-gray-400">Ad account</dt><dd class="font-medium text-gray-800" x-text="accountName || '—'"></dd></div>
                        <div><dt class="text-xs font-medium text-gray-400">Campaign name</dt><dd class="font-medium text-gray-800" x-text="form.name || '—'"></dd></div>
                        <div><dt class="text-xs font-medium text-gray-400">Objective · after publishing</dt><dd class="font-medium text-gray-800" x-text="objectiveLabel + ' · ' + (form.publish_mode === 'active' ? 'live' : 'paused')"></dd></div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium text-gray-400">Audience</dt>
                            <dd class="font-medium text-gray-800" x-text="audienceSummary"></dd>
                            <dd class="mt-0.5 text-xs text-gray-500" x-text="audienceExtras"></dd>
                        </div>
                        <div><dt class="text-xs font-medium text-gray-400">WhatsApp welcome screen</dt><dd class="font-medium text-gray-800" x-text="welcomeSummary"></dd></div>
                        <div><dt class="text-xs font-medium text-gray-400">Budget</dt><dd class="font-medium text-gray-800" x-text="budgetSummary"></dd></div>
                        <div class="sm:col-span-2"><dt class="text-xs font-medium text-gray-400">Ad</dt>
                            <dd class="mt-1 grid gap-3 rounded-xl border border-gray-200 p-3 sm:grid-cols-[96px_minmax(0,1fr)]">
                                <div class="relative aspect-square overflow-hidden rounded-lg bg-gray-100">
                                    <template x-if="form.format === 'video' && form.videoPreview"><video :src="form.videoPreview" muted playsinline preload="metadata" class="h-full w-full bg-black object-contain"></video></template>
                                    <template x-if="form.format === 'video' && !form.videoPreview"><div class="flex h-full w-full items-center justify-center text-gray-400"><x-icon name="video" class="h-6 w-6" /></div></template>
                                    <template x-if="form.format === 'carousel' && form.cards[0] && (form.cards[0].imagePreview || form.cards[0].image_url)"><img :src="form.cards[0].imagePreview || form.cards[0].image_url" alt="" class="h-full w-full object-cover"><span class="absolute left-1 top-1 rounded bg-black/60 px-1.5 py-0.5 text-[10px] font-semibold text-white" x-text="form.cards.length + ' cards'"></span></template>
                                    <template x-if="form.format === 'carousel' && (!form.cards[0] || (!form.cards[0].imagePreview && !form.cards[0].image_url))"><div class="flex h-full w-full items-center justify-center text-gray-400"><x-icon name="grid" class="h-6 w-6" /></div></template>
                                    <template x-if="form.format === 'image' && form.imagePreview"><img :src="form.imagePreview" alt="" class="h-full w-full object-cover"></template>
                                    <template x-if="form.format === 'image' && !form.imagePreview"><div class="flex h-full w-full items-center justify-center text-gray-400"><x-icon name="popup" class="h-6 w-6" /></div></template>
                                </div>
                                <div class="min-w-0 text-sm">
                                    <p class="font-semibold text-gray-900" x-text="form.headline || '—'"></p>
                                    <p class="mt-1 text-xs leading-5 text-gray-600" x-text="form.primary_text || '—'"></p>
                                    <p class="mt-2 text-xs text-gray-500"><span class="font-medium text-gray-700">WhatsApp pre-fill:</span> <span x-text="form.welcome_message || 'Meta default (“Hello! Can I get more info on this?”)'"></span></p>
                                    <p class="mt-1 text-xs text-gray-500"><span class="font-medium text-gray-700">Format:</span> <span x-text="formatLabel"></span> · <span class="font-medium text-gray-700">Button:</span> Send message (WhatsApp)</p>
                                    <p class="mt-1 text-xs text-gray-500"><span class="font-medium text-gray-700" x-text="form.format === 'video' ? 'Media:' : 'Image:'"></span> <span x-text="mediaSummary"></span></p>
                                </div>
                            </dd>
                        </div>
                    </dl>
                    <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4 text-xs leading-5 text-amber-900">
                        <p><strong>After you publish:</strong> Meta reviews the ad (usually minutes, up to 24 hours). Spend is billed by Meta to the ad account's payment method, not by Lead365.
        Keep the Page's WhatsApp number connected so chats arrive in Lead365 as leads.</p>
                    </div>
                    <p x-show="!readiness.ready" class="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">Publishing is blocked until the setup checklist in step 1 is complete. You can still save this campaign as a draft and publish it later from the list.</p>
                </section>

                {{-- NAV --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <button type="button" @click="prev()" :disabled="step === 1 || submitting" class="btn-secondary btn-sm disabled:opacity-50">← Back</button>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" name="publish" value="0" :disabled="submitting" class="btn-secondary btn-sm">Save as draft</button>
                        <template x-if="step < 5">
                            <button type="button" @click="next()" class="btn-primary btn-sm">Continue →</button>
                        </template>
                        <template x-if="step === 5">
                            <button type="submit" name="publish" value="1" @click="onPublishClick" :disabled="submitting || !ready.ready" :class="{ 'opacity-50 cursor-not-allowed': !ready.ready }" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                                <span x-show="submitting" x-cloak class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                <span x-text="submitting ? 'Publishing to Meta…' : 'Publish to Meta'"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- ============================================================
                RIGHT: LIVE AD PREVIEW
            ============================================================ --}}
            <aside class="lg:sticky lg:top-6 lg:self-start">
                <div class="card overflow-hidden">
                    <div class="border-b border-gray-100 px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Preview</p>
                        <p class="text-sm font-semibold text-gray-800">Facebook / Instagram feed</p>
                    </div>
                    <div class="bg-gray-100 p-3">
                        <div class="overflow-hidden rounded-lg bg-white shadow-sm">
                            <div class="flex items-center gap-2 px-3 py-2.5">
                                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-xs font-bold text-white" x-text="(pageName || 'Y').charAt(0)"></div>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-gray-900" x-text="pageName || 'Your Page'"></p>
                                    <p class="text-[11px] text-gray-500">Sponsored · <span x-text="audienceSummary"></span></p>
                                </div>
                            </div>
                            <p class="px-3 pb-2 text-sm leading-5 text-gray-800" x-text="form.primary_text || 'Your primary text appears here.'"></p>
                            <div class="relative aspect-square bg-gray-200">
                                {{-- Normal: single image --}}
                                <template x-if="form.format === 'image' && form.imagePreview"><img :src="form.imagePreview" alt="" class="h-full w-full object-cover"></template>
                                <template x-if="form.format === 'image' && !form.imagePreview"><div class="flex h-full w-full items-center justify-center text-sm text-gray-400">Ad image</div></template>
                                {{-- Video --}}
                                <template x-if="form.format === 'video' && form.videoPreview"><video :src="form.videoPreview" muted playsinline preload="metadata" class="h-full w-full bg-black object-contain"></video></template>
                                <template x-if="form.format === 'video' && !form.videoPreview"><div class="flex h-full w-full flex-col items-center justify-center gap-1 text-sm text-gray-400"><x-icon name="video" class="h-7 w-7" /> Ad video</div></template>
                                {{-- Carousel: first card + dots --}}
                                <template x-if="form.format === 'carousel'">
                                    <div class="h-full w-full">
                                        <template x-if="form.cards[0] && (form.cards[0].imagePreview || form.cards[0].image_url)"><img :src="form.cards[0].imagePreview || form.cards[0].image_url" alt="" class="h-full w-full object-cover"></template>
                                        <template x-if="!form.cards[0] || (!form.cards[0].imagePreview && !form.cards[0].image_url)"><div class="flex h-full w-full items-center justify-center text-sm text-gray-400">Card 1 image</div></template>
                                        <span class="absolute left-2 top-2 rounded bg-black/60 px-1.5 py-0.5 text-[10px] font-semibold text-white">1 / <span x-text="form.cards.length"></span></span>
                                        <div class="absolute bottom-2 left-0 right-0 flex items-center justify-center gap-1">
                                            <template x-for="(card, index) in form.cards" :key="index"><span class="h-1.5 rounded-full" :class="index === 0 ? 'w-4 bg-white' : 'w-1.5 bg-white/60'"></span></template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div class="flex items-center justify-between gap-2 px-3 py-2.5">
                                <div class="min-w-0">
                                    <p class="text-[11px] uppercase tracking-wide text-gray-400" x-text="form.image_url ? 'example.com' : 'WhatsApp'"></p>
                                    <p class="truncate text-sm font-semibold text-gray-900" x-text="previewHeadline"></p>
                                    <p class="truncate text-xs text-gray-500" x-text="previewDescription"></p>
                                </div>
                                <span class="inline-flex flex-shrink-0 items-center gap-1 rounded-md bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white"><x-icon name="whatsapp" class="h-3.5 w-3.5" /> Send message</span>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-2 border-t border-gray-100 px-4 py-3 text-xs text-gray-500">
                        <p class="font-semibold text-gray-700">What the customer sees after tapping</p>
                        <div class="rounded-xl bg-emerald-50 p-3">
                            <p class="text-[11px] text-emerald-700" x-text="form.greeting || 'Hi! Thanks for messaging us. Send us a message and we will get back to you shortly.'"></p>
                            <p class="mt-2 rounded-lg rounded-tl-none bg-white px-2.5 py-1.5 text-emerald-900 shadow-sm" x-text="form.welcome_message || 'Hello! Can I get more info on this?'"></p>
                            <p class="mt-1 text-[11px] text-emerald-700">Ready to send → becomes a lead in Lead365</p>
                        </div>
                    </div>
                </div>
            </aside>
        </form>
    </div>

    @push('scripts')
    <script>
        // One carousel card in the wizard (image upload/path or image URL + headline + description).
        function emptyCard() { return { image_path: '', image_url: '', imagePreview: '', headline: '', description: '' }; }

        function campaignWizard() {
            return {
                step: 1,
                maxStep: 1,
                steps: ['Setup', 'Ad', 'Audience', 'Budget', 'Review'],
                ready: @json($readiness),
                aiAvailable: @json($aiAvailable),
                pages: @json($pageList),
                accountsByPage: @json($accountsByPage),
                countryOptions: @json($countryOptions),
                objectives: @json($objectives),
                whatsappPhone: @json($whatsappPhone),
                whatsappNumbers: @json($whatsappNumbers),
                walletBalance: @json($walletBalance),
                savedAudiences: @json($savedAudiences),
                facebookPositions: @json(collect($facebookPositions)->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])->values()->all()),
                instagramPositions: @json(collect($instagramPositions)->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])->values()->all()),
                urls: {
                    copy: @json($aiCopyUrl), image: @json($aiImageUrl), upload: @json($uploadUrl),
                    targetingSearch: @json($targetingSearchUrl), audienceStore: @json($audienceStoreUrl), audienceDestroy: @json($audienceDestroyUrl),
                },
                csrf: @json($csrf),
                ages: Array.from({ length: 53 }, (_, i) => i + 13),

                carouselLimits: { min: @json($carouselLimits['min']), max: @json($carouselLimits['max']) },
                form: {
                    name: '',
                    meta_integration_id: @json($pageList[0]['id'] ?? null),
                    ad_account_id: @json($firstUsableAccount['id'] ?? ''),
                    objective: 'OUTCOME_ENGAGEMENT',
                    publish_mode: 'paused',
                    whatsapp_phone: @json($whatsappPhone),
                    // Ad format: 'image' (Normal) | 'video' | 'carousel' — the CTA is always WhatsApp
                    format: 'image',
                    headline: '',
                    primary_text: '',
                    description: '',
                    welcome_message: '',
                    greeting: '',
                    image_path: '',
                    image_url: '',
                    imagePreview: '',
                    imageSource: 'upload',
                    video_path: '',
                    video_url: '',
                    videoPreview: '',
                    videoSource: 'upload',
                    videoName: '',
                    cards: [emptyCard(), emptyCard()],
                    ai_prompt: '',
                    // Welcome screen extras
                    icebreakers: ['', '', ''],
                    call_prompt_message: '',
                    enhancements: false,
                    // Audience extras
                    countries: ['IN'],
                    places: [],            // [{key, name, type: city|region|zip}] from Meta's location search
                    interests: [],         // [{id, name}] from Meta's interest search
                    platforms: ['facebook'],   // Instagram is opt-in: the Page must have an Instagram account linked
                    placements_mode: 'auto',
                    placements: [],
                    age_min: 18,
                    age_max: 65,
                    gender: 'all',
                    budget_type: 'daily',
                    budget_amount: 500,
                    start_date: '',
                    end_date: '',
                },
                ai: {
                    brand: '', product: '', audience: '', goal: '', tone: '', offer: '', language: 'English',
                    referenceFile: null, reference_path: '', loading: false, error: '', warning: '', variations: [], selected: null,
                    imagePrompt: '', imageLoading: false,
                },
                uploading: false,
                uploadError: '',
                uploadErrorIndex: null,
                submitting: false,
                error: '',
                countrySearch: '',
                welcomeMode: 'prefill',
                selectedAudience: '',
                audienceName: '',
                audienceSaving: false,
                audienceMessage: '',
                audienceError: false,
                locationQuery: '',
                locationResults: [],
                locationLoading: false,
                locationError: '',
                interestQuery: '',
                interestResults: [],
                interestLoading: false,
                interestError: '',

                get accounts() { return this.accountsByPage[this.form.meta_integration_id] || []; },
                get account() { return this.accounts.find(a => a.id === this.form.ad_account_id) || null; },
                get currency() { return this.account?.currency || @json($defaultCurrency); },
                get currencySymbol() { return this.currency === 'INR' ? '₹' : (this.currency === 'USD' ? '$' : this.currency + ' '); },
                get pageName() { return (this.pages.find(p => Number(p.id) === Number(this.form.meta_integration_id)) || {}).page_name || ''; },
                get accountName() { return this.account ? (this.account.name + ' (' + this.account.account_id + ')') : (this.form.ad_account_id || '—'); },
                get objectiveLabel() { return this.objectives[this.form.objective] ? this.objectives[this.form.objective].split(' — ')[0] : this.form.objective; },
                get filteredCountries() {
                    const q = this.countrySearch.trim().toLowerCase();
                    return this.countryOptions.filter(c => !q || c.name.toLowerCase().includes(q) || c.code.toLowerCase() === q);
                },
                get days() {
                    if (!this.form.end_date) return null;
                    const start = this.form.start_date ? new Date(this.form.start_date + 'T00:00:00') : new Date(); start.setHours(0, 0, 0, 0);
                    const end = new Date(this.form.end_date + 'T00:00:00');
                    return Math.max(1, Math.round((end - start) / 86400000) + 1);
                },
                get estimatedTotal() {
                    const amount = Number(this.form.budget_amount) || 0;
                    if (amount <= 0) return null;
                    if (this.form.budget_type === 'lifetime') return amount;
                    return this.days ? amount * Math.min(this.days, 365) : null;
                },
                get estimateHint() {
                    if (this.form.budget_type === 'lifetime') return 'One total for ' + (this.days || '—') + ' day' + (this.days === 1 ? '' : 's') + ', then the ad stops.';
                    if (!this.days) return 'No end date — ' + this.currencySymbol + (Number(this.form.budget_amount) || 0).toLocaleString('en-IN') + ' every day until you pause it.';
                    return (Number(this.form.budget_amount) || 0).toLocaleString('en-IN') + ' × ' + this.days + ' day' + (this.days === 1 ? '' : 's') + '. Meta may spend up to 75% more on a given day but never more than the daily budget × 7 in a week.';
                },
                get audienceSummary() {
                    const names = this.form.countries.map(code => (this.countryOptions.find(c => c.code === code) || {}).name || code);
                    const max = this.form.age_max >= 65 ? '65+' : String(this.form.age_max);
                    const gender = this.form.gender === 'all' ? 'All genders' : (this.form.gender === '1' ? 'Men' : 'Women');
                    return names.join(', ') + ' · ' + this.form.age_min + '–' + max + ' · ' + gender;
                },
                get audienceExtras() {
                    const f = this.form;
                    const parts = [];
                    if (f.places.length) parts.push(f.places.map(p => p.name).join(', '));
                    if (f.interests.length) parts.push('Interests: ' + f.interests.map(i => i.name).join(', '));
                    parts.push('Platforms: ' + f.platforms.map(p => p === 'facebook' ? 'Facebook' : 'Instagram').join(' + '));
                    if (f.placements_mode === 'manual') parts.push('Placements: ' + (f.placements.length ? f.placements.map(k => (this.facebookPositions.find(p => p.key === k) || this.instagramPositions.find(p => p.key === k) || {}).label || k).join(', ') : 'automatic'));
                    return parts.join(' · ');
                },
                get welcomeSummary() {
                    if (this.welcomeMode === 'call') return 'Call button' + (this.form.call_prompt_message ? ' · "' + this.form.call_prompt_message + '"' : '');
                    if (this.welcomeMode === 'icebreakers') {
                        const titles = this.form.icebreakers.filter(t => t.trim());
                        return titles.length ? 'Quick replies: ' + titles.join(' | ') : 'Quick replies (add at least one)';
                    }
                    return this.form.welcome_message ? 'Pre-filled message' : 'Meta default greeting';
                },
                get budgetSummary() {
                    const amount = this.currencySymbol + (Number(this.form.budget_amount) || 0).toLocaleString('en-IN');
                    const range = (this.form.start_date || 'Now') + ' → ' + (this.form.end_date || 'until paused');
                    return (this.form.budget_type === 'daily' ? amount + ' per day' : amount + ' lifetime') + ' · ' + range + (this.estimatedTotal ? ' · est. ' + this.currencySymbol + this.estimatedTotal.toLocaleString('en-IN') : '');
                },
                get formatLabel() { return { image: 'Normal (single image)', video: 'Video', carousel: 'Carousel' }[this.form.format] || 'Normal (single image)'; },
                get mediaSummary() {
                    const f = this.form;
                    if (f.format === 'video') {
                        const source = f.video_path ? 'Uploaded video' : (f.video_url ? 'Video from URL ' + f.video_url : 'No video yet');
                        const thumb = f.image_path ? ' · custom thumbnail' : (f.image_url ? ' · thumbnail from URL' : ' · frame picked by Meta');
                        return source + thumb;
                    }
                    if (f.format === 'carousel') {
                        const withImage = f.cards.filter(c => c.image_path || c.image_url).length;
                        return f.cards.length + ' cards (' + withImage + ' with image) — every card opens the same WhatsApp chat';
                    }
                    if (f.image_path) return (f.imageSource === 'ai' ? 'AI-generated' : 'Uploaded') + ' — uploaded to your Meta image library on publish.';
                    if (f.image_url) return 'From URL ' + f.image_url;
                    return 'No image — the ad will be text only (add one for better results).';
                },
                get previewHeadline() {
                    if (this.form.format === 'carousel') return (this.form.cards[0] && this.form.cards[0].headline) || 'Card 1 headline';
                    return this.form.headline || 'Your headline';
                },
                get previewDescription() {
                    if (this.form.format === 'carousel') return (this.form.cards[0] && this.form.cards[0].description) || 'Swipe to see more →';
                    return this.form.description || 'Description (optional)';
                },

                init() {
                    if (this.form.meta_integration_id) this.onPageChange();
                },
                onPageChange() {
                    const usable = this.accounts.filter(a => a.usable);
                    this.form.ad_account_id = usable.length ? usable[0].id : (this.accounts[0]?.id || '');
                },
                syncWelcomeMode() {
                    // Only the chosen welcome-screen option is submitted
                    if (this.welcomeMode !== 'icebreakers') this.form.icebreakers = ['', '', ''];
                    if (this.welcomeMode !== 'call') this.form.call_prompt_message = '';
                },
                placesJson(type) {
                    return JSON.stringify(this.form.places.filter(p => p.type === type).map(p => ({ key: p.key, name: p.name })));
                },
                togglePlatform(platform) {
                    const i = this.form.platforms.indexOf(platform);
                    if (i === -1) this.form.platforms.push(platform);
                    else if (this.form.platforms.length > 1) this.form.platforms.splice(i, 1);
                },
                async searchTargeting(kind) {
                    const query = (kind === 'location' ? this.locationQuery : this.interestQuery).trim();
                    if (query.length < 2) { this[kind === 'location' ? 'locationResults' : 'interestResults'] = []; return; }
                    this[kind + 'Loading'] = true;
                    this[kind + 'Error'] = '';
                    try {
                        const response = await fetch(this.urls.targetingSearch + '?type=' + kind + '&q=' + encodeURIComponent(query), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                        const json = await response.json().catch(() => ({}));
                        if (!response.ok) throw new Error(json.message || 'Search failed (' + response.status + ')');
                        this[kind + 'Results'] = kind === 'location' ? (json.items || []).filter(item => item.type !== 'country') : (json.items || []);
                    } catch (error) {
                        this[kind + 'Results'] = [];
                        this[kind + 'Error'] = error.message;
                    } finally {
                        this[kind + 'Loading'] = false;
                    }
                },
                addPlace(result) {
                    if (!this.form.places.some(p => p.key === result.value)) this.form.places.push({ key: result.value, name: result.label, type: result.type || 'city' });
                    this.locationQuery = ''; this.locationResults = [];
                },
                removePlace(place) { this.form.places = this.form.places.filter(p => p !== place); },
                addInterest(result) {
                    if (!this.form.interests.some(i => i.id === result.value)) this.form.interests.push({ id: result.value, name: result.label });
                    this.interestQuery = ''; this.interestResults = [];
                },
                removeInterest(interest) { this.form.interests = this.form.interests.filter(i => i !== interest); },
                loadAudience() {
                    const saved = this.savedAudiences.find(a => a.key === this.selectedAudience);
                    if (!saved) return;
                    const t = saved.audience || {};
                    const f = this.form;
                    f.countries = Array.isArray(t.countries) && t.countries.length ? t.countries.slice(0, 25) : f.countries;
                    f.places = [];
                    [['cities', 'city'], ['regions', 'region'], ['zips', 'zip']].forEach(([key, type]) => (t[key] || []).forEach(p => f.places.push({ key: p.key, name: p.name, type })));
                    f.interests = (t.interests || []).map(i => ({ id: i.id, name: i.name }));
                    f.age_min = t.age_min || 18;
                    f.age_max = t.age_max || 65;
                    f.gender = t.gender || 'all';
                    f.platforms = Array.isArray(t.platforms) && t.platforms.length ? t.platforms.slice() : ['facebook'];
                    f.placements_mode = t.placements_mode || 'auto';
                    f.placements = Array.isArray(t.placements) ? t.placements.slice() : [];
                    this.audienceMessage = 'Loaded "' + saved.name + '" — adjust anything and save it under a new name if needed.';
                    this.audienceError = false;
                },
                async saveAudience() {
                    if (!this.audienceName.trim()) { this.audienceMessage = 'Give the audience a name first.'; this.audienceError = true; return; }
                    this.audienceSaving = true;
                    try {
                        const body = new FormData();
                        body.append('_token', this.csrf);
                        body.append('name', this.audienceName.trim());
                        body.append('audience', JSON.stringify({
                            countries: this.form.countries,
                            cities: JSON.parse(this.placesJson('city')), regions: JSON.parse(this.placesJson('region')), zips: JSON.parse(this.placesJson('zip')),
                            interests: this.form.interests, age_min: this.form.age_min, age_max: this.form.age_max, gender: this.form.gender,
                            platforms: this.form.platforms, placements_mode: this.form.placements_mode, placements: this.form.placements,
                        }));
                        const response = await fetch(this.urls.audienceStore, { method: 'POST', body, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                        const json = await response.json().catch(() => ({}));
                        if (!response.ok) throw new Error(json.message || 'Could not save the audience (' + response.status + ')');
                        this.savedAudiences.push({ key: json.key, name: json.name, audience: json.audience });
                        this.selectedAudience = json.key;
                        this.audienceName = '';
                        this.audienceMessage = 'Audience saved — it will be available next time you create a campaign.';
                        this.audienceError = false;
                    } catch (error) {
                        this.audienceMessage = error.message;
                        this.audienceError = true;
                    } finally {
                        this.audienceSaving = false;
                    }
                },
                async deleteAudience() {
                    const key = this.selectedAudience;
                    if (!key) return;
                    if (!confirm('Delete this saved audience?')) return;
                    try {
                        const response = await fetch(this.urls.audienceDestroy.replace('__KEY__', encodeURIComponent(key)), { method: 'DELETE', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': this.csrf }, credentials: 'same-origin' });
                        if (!response.ok) throw new Error('Could not delete the audience.');
                        this.savedAudiences = this.savedAudiences.filter(a => a.key !== key);
                        this.selectedAudience = '';
                        this.audienceMessage = 'Audience deleted.';
                        this.audienceError = false;
                    } catch (error) {
                        this.audienceMessage = error.message;
                        this.audienceError = true;
                    }
                },
                toggleCountry(code) {
                    const i = this.form.countries.indexOf(code);
                    if (i === -1) { if (this.form.countries.length < 25) this.form.countries.push(code); } else if (this.form.countries.length > 1) { this.form.countries.splice(i, 1); }
                },
                setDuration(days) {
                    const start = this.form.start_date ? new Date(this.form.start_date + 'T00:00:00') : new Date();
                    start.setDate(start.getDate() + days - 1);
                    this.form.end_date = start.toISOString().slice(0, 10);
                },
                goTo(n) { if (n <= this.maxStep) { this.step = n; this.error = ''; window.scrollTo({ top: 0, behavior: 'smooth' }); } },
                validateStep(n) {
                    if (n === 1) {
                        if (!this.form.meta_integration_id) return 'Select the Facebook Page for this campaign.';
                        if (!this.form.ad_account_id) return 'Select an ad account.';
                        if (!this.form.name.trim()) return 'Give the campaign a name.';
                    }
                    if (n === 2) {
                        if (this.form.format !== 'carousel' && !this.form.headline.trim()) return 'Add a headline.';
                        if (!this.form.primary_text.trim()) return 'Add the primary text.';
                        if (this.form.format === 'image') {
                            if (this.form.imageSource === 'url' && this.form.image_url && !/^https?:\/\//i.test(this.form.image_url)) return 'The image URL must start with http:// or https://';
                            if (this.form.imageSource === 'url' && !this.form.image_url && !this.form.image_path) return 'Add an image URL, or switch to Upload / AI image.';
                            if (this.form.imageSource === 'upload' && !this.form.image_path) return 'Upload an image or pick AI image.';
                        }
                        if (this.form.format === 'video') {
                            if (this.form.videoSource === 'url') {
                                if (!this.form.video_url || !/^https?:\/\//i.test(this.form.video_url)) return 'Paste a public video URL (starts with http:// or https://), or switch to Upload.';
                            } else if (!this.form.video_path) {
                                return 'Upload a video (MP4 or MOV), or switch to Video URL.';
                            }
                            if (this.form.image_url && !/^https?:\/\//i.test(this.form.image_url)) return 'The thumbnail URL must start with http:// or https://.';
                        }
                        if (this.form.format === 'carousel') {
                            if (this.form.cards.length < this.carouselLimits.min) return 'A carousel needs at least ' + this.carouselLimits.min + ' cards.';
                            for (let i = 0; i < this.form.cards.length; i++) {
                                const card = this.form.cards[i];
                                if (!(card.image_path || card.image_url)) return 'Card ' + (i + 1) + ' needs an image (upload one or paste an image URL).';
                                if (card.image_url && !card.image_path && !/^https?:\/\//i.test(card.image_url)) return 'Card ' + (i + 1) + ': the image URL must start with http:// or https://.';
                                if (!card.headline || !card.headline.trim()) return 'Card ' + (i + 1) + ' needs a headline.';
                            }
                        }
                    }
                    if (n === 3 && this.form.countries.length === 0) return 'Pick at least one country.';
                    if (n === 4) {
                        if (!(Number(this.form.budget_amount) > 0)) return 'Enter a budget greater than zero.';
                        if (this.form.budget_type === 'lifetime' && !this.form.end_date) return 'A lifetime budget needs an end date.';
                        if (this.form.start_date && this.form.end_date && this.form.end_date < this.form.start_date) return 'The end date must be on or after the start date.';
                    }
                    return '';
                },
                next() {
                    const message = this.validateStep(this.step);
                    if (message) { this.error = message; return; }
                    this.error = '';
                    this.step = Math.min(5, this.step + 1);
                    this.maxStep = Math.max(this.maxStep, this.step);
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },
                prev() { this.step = Math.max(1, this.step - 1); this.error = ''; window.scrollTo({ top: 0, behavior: 'smooth' }); },

                onReferenceFile(event) {
                    const file = event.target.files && event.target.files[0];
                    this.ai.referenceFile = file || null;
                    if (file) this.ai.reference_path = '';
                },
                async post(url, data) {
                    const body = new FormData();
                    Object.keys(data).forEach(k => { if (data[k] !== null && data[k] !== undefined && data[k] !== '') body.append(k, data[k]); });
                    body.append('_token', this.csrf);
                    const response = await fetch(url, { method: 'POST', body, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
                    let json = {};
                    try { json = await response.json(); } catch (e) { json = {}; }
                    if (!response.ok || !json.success) { throw new Error(json.error || ('Request failed (' + response.status + ')')); }
                    return json;
                },
                async generateCopy() {
                    this.ai.loading = true; this.ai.error = ''; this.ai.warning = '';
                    try {
                        const json = await this.post(this.urls.copy, { brand: this.ai.brand, product: this.ai.product, audience: this.ai.audience, goal: this.ai.goal, tone: this.ai.tone, offer: this.ai.offer, language: this.ai.language });
                        this.ai.variations = json.variations || [];
                        this.ai.selected = null;
                        this.form.ai_prompt = this.ai.product;
                        if (json.warning) this.ai.warning = json.warning;
                        if (this.ai.variations.length) this.applyVariation(0);
                    } catch (e) { this.ai.error = e.message; } finally { this.ai.loading = false; }
                },
                applyVariation(index) {
                    const v = this.ai.variations[index];
                    if (!v) return;
                    this.ai.selected = index;
                    this.form.headline = v.headline;
                    this.form.primary_text = v.primary_text;
                    this.form.description = v.description || '';
                    this.form.welcome_message = v.welcome_message || '';
                    if (this.form.format === 'carousel') {
                        // Cards keep their own headlines; fill only the ones still empty.
                        this.form.cards.forEach(card => { if (!card.headline) card.headline = v.headline; });
                    }
                    if (v.image_prompt && (!this.ai.imagePrompt || !this.form.image_path || this.form.imageSource === 'ai')) { this.ai.imagePrompt = v.image_prompt; if (!this.form.image_path) this.form.imageSource = 'ai'; }
                },
                setFormat(format) {
                    this.form.format = format;
                    this.error = '';
                    if (format === 'carousel') { while (this.form.cards.length < this.carouselLimits.min) this.form.cards.push(emptyCard()); }
                },
                setVideoSource(source) {
                    if (source === 'url') { this.form.video_path = ''; this.form.videoPreview = ''; this.form.videoName = ''; }
                    else { this.form.video_url = ''; }
                    this.form.videoSource = source;
                    this.uploadError = '';
                },
                clearVideo() { this.form.video_path = ''; this.form.video_url = ''; this.form.videoPreview = ''; this.form.videoName = ''; },
                async onVideoUpload(event) {
                    const file = event.target.files && event.target.files[0];
                    if (!file) return;
                    const maxBytes = @json($uploadLimits['video_mb']) * 1024 * 1024;
                    if (file.size > maxBytes) { this.uploadError = 'That video is ' + Math.round(file.size / 1024 / 1024) + ' MB — the server accepts up to ' + @json($uploadLimits['video_mb']) + ' MB. Compress it or use a video URL.'; return; }
                    this.uploading = true; this.uploadError = '';
                    try {
                        const json = await this.post(this.urls.upload, { video: file });
                        this.form.video_path = json.path; this.form.videoPreview = json.url; this.form.video_url = ''; this.form.videoName = file.name; this.form.videoSource = 'upload';
                    } catch (e) { this.uploadError = e.message; } finally { this.uploading = false; event.target.value = ''; }
                },
                addCard() { if (this.form.cards.length < this.carouselLimits.max) this.form.cards.push(emptyCard()); },
                removeCard(index) { if (this.form.cards.length > this.carouselLimits.min) this.form.cards.splice(index, 1); },
                async onCardUpload(event, index) {
                    const file = event.target.files && event.target.files[0];
                    if (!file) return;
                    const card = this.form.cards[index];
                    if (!card) return;
                    this.uploading = true; this.uploadError = ''; this.uploadErrorIndex = index;
                    try {
                        const json = await this.post(this.urls.upload, { image: file });
                        card.image_path = json.path; card.imagePreview = json.url; card.image_url = '';
                    } catch (e) { this.uploadError = e.message; } finally { this.uploading = false; event.target.value = ''; }
                },
                async generateImage() {
                    this.ai.imageLoading = true; this.ai.error = ''; this.ai.warning = '';
                    try {
                        const json = await this.post(this.urls.image, { prompt: this.ai.imagePrompt, reference: this.ai.referenceFile, reference_path: this.ai.reference_path });
                        this.form.image_path = json.path; this.form.imagePreview = json.url; this.form.image_url = ''; this.form.imageSource = 'ai';
                        this.ai.reference_path = json.reference_path || '';
                        if (json.warning) this.ai.warning = json.warning;
                    } catch (e) { this.ai.error = e.message; } finally { this.ai.imageLoading = false; }
                },
                async onUpload(event) {
                    const file = event.target.files && event.target.files[0];
                    if (!file) return;
                    this.uploading = true; this.uploadError = ''; this.uploadErrorIndex = null;
                    try {
                        const json = await this.post(this.urls.upload, { image: file });
                        this.form.image_path = json.path; this.form.imagePreview = json.url; this.form.image_url = ''; this.form.imageSource = 'upload';
                    } catch (e) { this.uploadError = e.message; } finally { this.uploading = false; }
                },
                setImageSource(source) {
                    if (source === 'url') { this.form.image_path = ''; this.form.imagePreview = ''; }
                    else { this.form.image_url = ''; }
                    this.form.imageSource = source;
                },
                clearImage() { this.form.image_path = ''; this.form.imagePreview = ''; this.form.image_url = ''; },

                onPublishClick(event) {
                    if (!this.ready.ready) { event.preventDefault(); this.error = 'Complete the setup checklist in step 1 before publishing.'; this.step = 1; return; }
                    for (let n = 1; n <= 4; n++) { const message = this.validateStep(n); if (message) { event.preventDefault(); this.error = message; this.step = n; return; } }
                    this.submitting = true;
                },
                onSubmit() { this.syncWelcomeMode(); if (this.submitting) return; this.submitting = true; },
            };
        }
    </script>
    @endpush
</x-app-layout>
