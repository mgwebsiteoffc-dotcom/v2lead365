<x-app-layout>
    <x-slot:title>Widgets</x-slot:title>

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-gray-800">🖼️ Popup Widgets</h2>
            <p class="text-gray-500 text-sm">Create entry/exit popups for your website</p>
        </div>
        <a href="{{ route('widgets.create') }}" class="btn-primary btn-sm">➕ Create Widget</a>
    </div>

    @if($widgets->isNotEmpty())
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($widgets as $widget)
                <div class="card p-5 hover:shadow-md transition-shadow">
                    <div class="flex items-start justify-between mb-3">
                        <div>
                            <h3 class="font-semibold text-gray-800">{{ $widget->name }}</h3>
                            <p class="text-xs text-gray-400 capitalize">{{ str_replace('_', ' ', $widget->type) }}</p>
                        </div>
                        <span class="badge {{ $widget->is_active ? 'badge-green' : 'badge-gray' }} text-xs">
                            {{ $widget->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    <div class="flex items-center gap-4 text-sm text-gray-500 mb-4">
                        <span>👁️ {{ number_format($widget->impressions) }} views</span>
                        <span>📥 {{ number_format($widget->conversions) }} leads</span>
                        <span>📊 {{ $widget->conversion_rate }}%</span>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('widgets.show', $widget) }}" class="btn-primary btn-sm flex-1 text-center text-xs">View & Embed</a>
                        <a href="{{ route('widgets.edit', $widget) }}" class="btn-secondary btn-sm text-xs">Edit</a>
                        <form method="POST" action="{{ route('widgets.toggle', $widget) }}" class="inline">
                            @csrf @method('PATCH')
                            <button class="btn-sm text-xs {{ $widget->is_active ? 'text-red-500' : 'text-green-500' }} border border-gray-200 rounded-xl px-2 py-1.5">
                                {{ $widget->is_active ? '⏸️' : '▶️' }}
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $widgets->links() }}</div>
    @else
        <div class="card p-12 text-center">
            <div class="text-5xl mb-4">🖼️</div>
            <h3 class="text-lg font-semibold text-gray-800 mb-2">No Widgets Yet</h3>
            <p class="text-gray-500 text-sm mb-6">Create popups to capture leads from your website visitors</p>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 max-w-xl mx-auto mb-6">
                @foreach(['entry_popup' => '🎉 Entry Popup', 'exit_popup' => '🚪 Exit Popup', 'floating_button' => '💬 Floating Button', 'slide_in_bar' => '📢 Slide-in Bar'] as $type => $label)
                    <a href="{{ route('widgets.create', ['type' => $type]) }}"
                       class="p-4 bg-gray-50 rounded-xl hover:bg-blue-50 hover:border-blue-200 border-2 border-transparent transition-colors text-center">
                        <div class="text-2xl mb-1">{{ explode(' ', $label)[0] }}</div>
                        <p class="text-xs font-medium text-gray-700">{{ implode(' ', array_slice(explode(' ', $label), 1)) }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</x-app-layout>