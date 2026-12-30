@php
    /** @var \App\Models\Addon $addon */
    $isEdit = $addon->exists;
    $field = fn ($name, $default = '') => old($name, $addon->{$name} ?? $default);
    $features = old('features', is_array($addon->features) ? $addon->features : []);
    $features = array_values(array_filter(is_array($features) ? $features : [], fn ($f) => $f !== null && $f !== ''));
    while (count($features) < 4) { $features[] = ''; }
    $input = 'w-full px-4 py-2.5 bg-gray-700 border border-gray-600 rounded-xl text-white placeholder-gray-400';
@endphp

<form method="POST" action="{{ $isEdit ? route('super.addons.update', $addon) : route('super.addons.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <div class="bg-gray-800 border border-gray-700 rounded-xl p-6 space-y-5 mb-6">
        <h3 class="font-semibold text-white">Add-on details</h3>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-300 mb-1">Name</label>
                <input type="text" name="name" value="{{ $field('name') }}" required maxlength="120" class="{{ $input }}" placeholder="WhatsApp Ads">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Key <span class="text-xs font-normal text-gray-500">code identifier</span></label>
                <input type="text" name="key" value="{{ $field('key') }}" maxlength="60" class="{{ $input }}" placeholder="whatsapp_ads">
                <p class="text-xs text-gray-500 mt-1">Lowercase letters, digits and underscores. Used by plan packages and the access rules — don't change it on a live add-on.</p>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1">Tagline <span class="text-xs font-normal text-gray-500">one line under the name on the card</span></label>
            <input type="text" name="tagline" value="{{ $field('tagline') }}" maxlength="180" class="{{ $input }}" placeholder="Run click-to-WhatsApp ads from Lead365">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1">Description</label>
            <textarea name="description" rows="3" maxlength="2000" class="{{ $input }}">{{ $field('description') }}</textarea>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Price (₹)</label>
                <input type="number" name="price" value="{{ $field('price', 0) }}" step="0.01" min="0" required class="{{ $input }}">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Currency</label>
                <input type="text" name="currency" value="{{ $field('currency', 'INR') }}" maxlength="8" class="{{ $input }}">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Billed</label>
                <select name="period" class="{{ $input }}">
                    @foreach(\App\Models\Addon::PERIODS as $value => $label)
                        <option value="{{ $value }}" {{ $field('period', 'month') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Icon</label>
                <input type="text" name="icon" value="{{ $field('icon', 'package') }}" maxlength="60" class="{{ $input }}" placeholder="package">
            </div>
        </div>

        <div class="md:w-1/2">
            <label class="block text-sm font-medium text-gray-300 mb-1">Unlocks module <span class="text-xs font-normal text-gray-500">optional</span></label>
            <select name="gates_module" class="{{ $input }}">
                <option value="">— Nothing (sold as a service) —</option>
                @foreach((array) config('leadflow.modules', []) as $moduleKey => $module)
                    @if(($module['status'] ?? 'live') === 'live')
                        <option value="{{ $moduleKey }}" {{ $field('gates_module') === $moduleKey ? 'selected' : '' }}>{{ $module['label'] ?? $moduleKey }}</option>
                    @endif
                @endforeach
            </select>
            <p class="text-xs text-gray-500 mt-1">Customers without this add-on (and without a plan that includes it) can't open that module; their sidebar shows it as locked and the marketplace sells it.</p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-300 mb-1">What's included <span class="text-xs font-normal text-gray-500">one bullet per line, shown on the marketplace card</span></label>
            <div class="space-y-2">
                @foreach($features as $i => $feature)
                    <input type="text" name="features[{{ $i }}]" value="{{ $feature }}" maxlength="200" class="{{ $input }}" placeholder="{{ $loop->first ? 'Campaign builder with AI creative' : 'Another included capability' }}">
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <label class="flex items-center gap-3 text-sm text-gray-200">
                <input type="checkbox" name="popular" value="1" {{ old('popular', $addon->popular) ? 'checked' : '' }} class="rounded"> Highlight as popular
            </label>
            <label class="flex items-center gap-3 text-sm text-gray-200">
                <input type="checkbox" name="status" value="live" {{ $field('status', 'live') === 'live' ? 'checked' : '' }} class="rounded"> Visible in the marketplace
            </label>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Sort order</label>
                <input type="number" name="sort_order" value="{{ $field('sort_order', 0) }}" min="0" max="9999" class="{{ $input }}">
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="mb-6 p-3 rounded-xl bg-red-900/30 border border-red-800 text-sm text-red-300">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="flex items-center gap-3">
        <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-sm font-medium">{{ $isEdit ? 'Save changes' : 'Create add-on' }}</button>
        <a href="{{ route('super.addons.index') }}" class="text-sm text-gray-400 hover:text-white">Cancel</a>
    </div>
</form>
