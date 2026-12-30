@php
    /** @var \App\Models\SubscriptionPlan|null $plan */
    $plan = $plan ?? null;
    $isEdit = (bool) $plan;
    $field = fn ($name, $default = '') => old($name, $plan?->{$name} ?? $default);
    $input = 'w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400';
    // NULL on an existing plan = unrestricted, so show everything ticked
    $selected = old('integrations', $plan && $plan->integrations !== null ? $plan->integrations : ($plan ? array_keys($catalog) : array_keys($catalog)));
    if (!is_array($selected)) $selected = [];
    $selectedAddons = old('addons', $plan ? ($plan->includedAddons() ?? []) : []);
    if (!is_array($selectedAddons)) $selectedAddons = [];
@endphp

<form method="POST" action="{{ $isEdit ? route('super.plans.update', $plan) : route('super.plans.store') }}"
      x-data="{ name: @js($field('name')), autoSlug: {{ $isEdit ? 'false' : 'true' }}, slug: @js($field('slug')), key: @js($field('plan_key')) }">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 space-y-5 mb-6">
        <h3 class="font-semibold text-white">Plan details</h3>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Name *</label>
                <input type="text" name="name" x-model="name" required class="{{ $input }}" placeholder="e.g. Growth"
                       @input="if (autoSlug) { slug = name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''); key = slug.replace(/-/g, '_'); }">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Slug * <span class="text-gray-500 font-normal">(checkout URL)</span></label>
                <input type="text" name="slug" x-model="slug" required class="{{ $input }}" @input="autoSlug = false">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Plan key * <span class="text-gray-500 font-normal">(stored on orgs)</span></label>
                <input type="text" name="plan_key" x-model="key" required class="{{ $input }}" @input="autoSlug = false">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1">Description</label>
            <input type="text" name="description" value="{{ $field('description') }}" class="{{ $input }}" placeholder="Shown on the pricing page">
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Monthly price (₹) *</label>
                <input type="number" step="0.01" min="0" name="monthly_price" value="{{ $field('monthly_price', 0) }}" required class="{{ $input }}">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Annual price (₹) *</label>
                <input type="number" step="0.01" min="0" name="annual_price" value="{{ $field('annual_price', 0) }}" required class="{{ $input }}">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Sort order</label>
                <input type="number" min="0" name="sort_order" value="{{ $field('sort_order', 0) }}" class="{{ $input }}">
            </div>
            <div class="flex items-end pb-2">
                <label class="flex items-center gap-2 text-sm text-gray-300 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" class="rounded" {{ old('is_active', $plan?->is_active ?? true) ? 'checked' : '' }}>
                    Visible to customers
                </label>
            </div>
        </div>
    </div>

    <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 mb-6">
        <h3 class="font-semibold text-white mb-1">Usage limits</h3>
        <p class="text-xs text-gray-500 mb-4">Use <b>-1</b> for unlimited.</p>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            @foreach(['leads_limit' => ['Leads', 100], 'users_limit' => ['Team members', 1], 'forms_limit' => ['Forms', 1], 'widgets_limit' => ['Widgets', 1], 'meta_pages_limit' => ['Facebook Pages', 1]] as $name => [$label, $default])
                <div>
                    <label class="block text-sm font-medium text-gray-300 mb-1">{{ $label }} *</label>
                    <input type="number" min="-1" name="{{ $name }}" value="{{ $field($name, $default) }}" required class="{{ $input }}">
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 mb-6" x-data="{ trial: {{ old('trial_enabled', $plan?->trial_enabled) ? 'true' : 'false' }} }">
        <div class="flex items-center justify-between mb-1">
            <h3 class="font-semibold text-white">Paid trial offer</h3>
            <label class="flex items-center gap-2 text-sm text-gray-300 cursor-pointer">
                <input type="checkbox" name="trial_enabled" value="1" class="rounded" x-model="trial">
                Offer this plan as the website trial
            </label>
        </div>
        <p class="text-xs text-gray-500 mb-4">Customers pay the trial price on the signup page and get this plan for the trial period. Only one plan can run the trial; enabling it here turns it off on the others. With no trial plan, the signup page is closed.</p>
        <div class="grid grid-cols-2 gap-4" x-show="trial" x-cloak>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Trial price (₹, incl. GST)</label>
                <input type="number" step="0.01" min="1" name="trial_price" value="{{ $field('trial_price', 99) }}" class="{{ $input }}">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Trial length (days)</label>
                <input type="number" min="1" max="365" name="trial_days" value="{{ $field('trial_days', 30) }}" class="{{ $input }}">
            </div>
        </div>
    </div>

    <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 mb-6" x-data="{ all: false }">
        <div class="flex items-center justify-between mb-1">
            <h3 class="font-semibold text-white">Integrations included</h3>
            <div class="text-xs space-x-3">
                <button type="button" class="text-blue-400 hover:text-blue-300" @click="$root.querySelectorAll('input[name=\'integrations[]\']').forEach(c => c.checked = true)">Select all</button>
                <button type="button" class="text-gray-400 hover:text-gray-300" @click="$root.querySelectorAll('input[name=\'integrations[]\']').forEach(c => c.checked = false)">Clear</button>
            </div>
        </div>
        <p class="text-xs text-gray-500 mb-4">Organizations on this plan can only connect the ticked integrations. Unticked ones show as locked and their pages and webhooks are blocked.</p>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach($catalog as $key => $item)
                <label class="flex items-start gap-3 p-3 bg-gray-700/40 border border-gray-700 rounded-xl cursor-pointer hover:bg-gray-700/70">
                    <input type="checkbox" name="integrations[]" value="{{ $key }}" class="mt-0.5 rounded" {{ in_array($key, $selected, true) ? 'checked' : '' }}>
                    <span class="text-sm text-gray-200"><span class="mr-1 inline-flex align-middle"><x-icon :name="$item['icon']" class="h-4 w-4" /></span>{{ $item['label'] }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 mb-6" x-data="{ all: false }">
        <div class="flex items-center justify-between mb-1">
            <h3 class="font-semibold text-white">Add-ons included in this plan</h3>
            <div class="text-xs space-x-3">
                <button type="button" class="text-blue-400 hover:text-blue-300" @click="$root.querySelectorAll('input[name=\'addons[]\']').forEach(c => c.checked = true)">All</button>
                <button type="button" class="text-gray-400 hover:text-gray-300" @click="$root.querySelectorAll('input[name=\'addons[]\']').forEach(c => c.checked = false)">None</button>
            </div>
        </div>
        <p class="text-xs text-gray-500 mb-4">Ticked add-ons come with the plan — customers on it don't need to buy them separately. Manage the catalogue under <a href="{{ route('super.addons.index') }}" class="text-blue-400 hover:underline">Add-ons</a>.</p>
        @if($addonCatalog === [])
            <p class="text-xs text-gray-500">No add-ons in the catalogue yet.</p>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($addonCatalog as $key => $item)
                    <label class="flex items-start gap-3 p-3 bg-gray-700/40 border border-gray-700 rounded-xl cursor-pointer hover:bg-gray-700/70">
                        <input type="checkbox" name="addons[]" value="{{ $key }}" class="mt-0.5 rounded" {{ in_array($key, $selectedAddons, true) ? 'checked' : '' }}>
                        <span class="text-sm text-gray-200"><span class="mr-1 inline-flex align-middle"><x-icon :name="$item['icon'] ?? 'package'" class="h-4 w-4" /></span>{{ $item['label'] ?? $key }} <span class="text-xs text-gray-500">· ₹{{ number_format((float) ($item['price'] ?? 0)) }}/{{ $item['period'] ?? 'month' }}</span></span>
                    </label>
                @endforeach
            </div>
        @endif
    </div>

    <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 mb-6">
        <h3 class="font-semibold text-white mb-4">Razorpay (optional)</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Monthly plan ID</label>
                <input type="text" name="razorpay_monthly_plan_id" value="{{ $field('razorpay_monthly_plan_id') }}" class="{{ $input }}" placeholder="plan_xxxxx">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Annual plan ID</label>
                <input type="text" name="razorpay_annual_plan_id" value="{{ $field('razorpay_annual_plan_id') }}" class="{{ $input }}" placeholder="plan_xxxxx">
            </div>
        </div>
    </div>

    <div class="flex gap-3">
        <button type="submit" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-medium">{{ $isEdit ? 'Save Plan' : 'Create Plan' }}</button>
        <a href="{{ route('super.plans.index') }}" class="px-6 py-2.5 bg-gray-700 hover:bg-gray-600 text-gray-200 rounded-xl">Cancel</a>
    </div>
</form>
