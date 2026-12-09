<x-app-layout>
    <x-slot:title>{{ $widget->name }}</x-slot:title>

    <a href="{{ route('widgets.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-4">
        ← Back to Widgets
    </a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <!-- Header -->
            <div class="card p-6">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="text-xl font-bold text-gray-800">{{ $widget->name }}</h2>
                        <p class="text-gray-500 text-sm capitalize">{{ str_replace('_', ' ', $widget->type) }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="badge {{ $widget->is_active ? 'badge-green' : 'badge-red' }}">
                            {{ $widget->is_active ? 'Active' : 'Inactive' }}
                        </span>
                        <a href="{{ route('widgets.edit', $widget) }}" class="btn-secondary btn-sm"><x-icon name="edit" class="h-4 w-4 inline" /> Edit</a>
                    </div>
                </div>
                <div class="flex items-center gap-4 mt-4 text-sm text-gray-500">
                    <span><x-icon name="eye" class="h-4 w-4 inline" /> {{ number_format($widget->impressions) }} impressions</span>
                    <span><x-icon name="download" class="h-4 w-4 inline" /> {{ number_format($widget->conversions) }} conversions</span>
                    <span><x-icon name="chart" class="h-4 w-4 inline" /> {{ $widget->conversion_rate }}% rate</span>
                </div>
            </div>

            <!-- Embed Code -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-800 mb-4"><x-icon name="package" class="h-4 w-4 inline" /> Embed Code</h3>
                <p class="text-sm text-gray-500 mb-3">Copy this code and paste it before <code class="bg-gray-100 px-1 rounded">&lt;/body&gt;</code> in your website's HTML.</p>

                <div class="relative" x-data="{ copied: false }">
                    <pre class="bg-gray-900 text-green-400 p-4 rounded-xl text-sm overflow-x-auto font-mono" id="embed-code">&lt;!-- Lead365 Widget --&gt;
&lt;script src="{{ route('public.widget.script', $widget->embed_key) }}"&gt;&lt;/script&gt;</pre>
                    <button @click="navigator.clipboard.writeText(document.getElementById('embed-code').textContent); copied = true; setTimeout(() => copied = false, 2000)"
                            class="absolute top-3 right-3 px-3 py-1 bg-gray-700 hover:bg-gray-600 text-white text-xs rounded-lg">
                        <span x-show="!copied"><x-icon name="file-text" class="h-4 w-4 inline" /> Copy</span>
                        <span x-show="copied"><x-icon name="check-circle" class="h-4 w-4 inline" /> Copied!</span>
                    </button>
                </div>

                <div class="mt-4 bg-yellow-50 border border-yellow-200 rounded-xl p-3">
                    <p class="text-sm text-yellow-700">
                        <x-icon name="lightbulb" class="h-4 w-4 inline" /> <strong>Tip:</strong> Add this to your website builder (WordPress, Shopify, Wix) in the custom HTML/scripts section.
                    </p>
                </div>
            </div>

            <!-- Testing -->
            <div class="card p-6">
                <h3 class="font-semibold text-gray-800 mb-3"><x-icon name="sliders" class="h-4 w-4 inline" /> Test Your Widget</h3>
                <p class="text-sm text-gray-500 mb-3">Click below to preview how your widget looks:</p>
                <button onclick="testWidget()" class="btn-primary btn-sm">Preview Widget</button>
            </div>
        </div>

        <!-- Right: Preview -->
        <div>
            <div class="card p-6 lg:sticky lg:top-24">
                <h3 class="text-sm font-semibold text-gray-500 uppercase mb-4">Preview</h3>
                @php $config = $widget->config; @endphp
                <div class="border rounded-xl p-6 text-center" style="background-color: {{ $config['background_color'] ?? '#FFF' }}">
                    <h4 class="text-lg font-bold mb-1" style="color: {{ $config['text_color'] ?? '#1F2937' }}">
                        {{ $config['headline'] ?? '' }}
                    </h4>
                    <p class="text-sm mb-4" style="color: {{ $config['text_color'] ?? '#1F2937' }}80">
                        {{ $config['description'] ?? '' }}
                    </p>
                    @foreach($config['fields'] ?? [] as $field)
                        <input type="text" class="w-full px-3 py-2 border rounded-lg mb-2 text-sm"
                               placeholder="{{ $field['placeholder'] ?? $field['label'] ?? '' }}" disabled>
                    @endforeach
                    <button class="w-full py-2.5 rounded-lg font-medium text-sm mt-1" disabled
                            style="background-color: {{ $config['button_color'] ?? '#3B82F6' }}; color: {{ $config['button_text_color'] ?? '#FFF' }}">
                        {{ $config['submit_text'] ?? 'Submit' }}
                    </button>
                </div>

                <div class="mt-4 flex gap-2">
                    <form method="POST" action="{{ route('widgets.toggle', $widget) }}" class="flex-1">
                        @csrf @method('PATCH')
                        <button class="w-full btn-sm {{ $widget->is_active ? 'btn-danger' : 'bg-green-500 text-white rounded-xl px-3 py-1.5 font-medium' }} text-xs">
                            {{ $widget->is_active ? 'Deactivate': 'Activate' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('widgets.destroy', $widget) }}" onsubmit="return confirm('Delete widget?')">
                        @csrf @method('DELETE')
                        <button class="btn-sm text-red-500 border border-red-200 rounded-xl px-3 py-1.5 text-xs hover:bg-red-50"><x-icon name="trash" class="h-4 w-4 inline" /></button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function testWidget() {
            const config = @json($widget->config);
            const embedKey = '{{ $widget->embed_key }}';

            // Create overlay
            const overlay = document.createElement('div');
            overlay.style.cssText = 'position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;';
            overlay.onclick = (e) => { if (e.target === overlay) overlay.remove(); };

            const popup = document.createElement('div');
            popup.style.cssText = `background:${config.background_color || '#FFF'};border-radius:16px;padding:32px;max-width:420px;width:90%;position:relative;`;

            let fieldsHtml = '';
            (config.fields || []).forEach(f => {
                fieldsHtml += `<input type="${f.type === 'phone' ? 'tel' : 'text'}" placeholder="${f.placeholder || f.label}" style="width:100%;padding:10px 14px;border:1px solid #d1d5db;border-radius:10px;margin-bottom:8px;font-size:14px;" />`;
            });

            popup.innerHTML = `
                <button onclick="this.closest('[style]').parentElement.remove()" style="position:absolute;top:12px;right:12px;background:none;border:none;font-size:20px;cursor:pointer;color:#999;"></button>
                <h3 style="font-size:20px;font-weight:700;margin-bottom:4px;color:${config.text_color || '#1F2937'}">${config.headline || ''}</h3>
                <p style="font-size:14px;color:${config.text_color || '#1F2937'}80;margin-bottom:16px;">${config.description || ''}</p>
                ${fieldsHtml}
                <button style="width:100%;padding:12px;background:${config.button_color || '#3B82F6'};color:${config.button_text_color || '#FFF'};border:none;border-radius:10px;font-weight:600;font-size:14px;cursor:pointer;margin-top:4px;">
                    ${config.submit_text || 'Submit'}
                </button>
                <p style="text-align:center;font-size:11px;color:#d1d5db;margin-top:12px;">Powered by Lead365</p>
            `;

            overlay.appendChild(popup);
            document.body.appendChild(overlay);
        }
    </script>
    @endpush
</x-app-layout>