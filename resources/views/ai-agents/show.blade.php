@extends('layouts.app')
@section('title', $aiAgent->name)
@section('page-title', $aiAgent->name)

@section('content')
<div class="space-y-6" x-data="aiAgentPlayground()">
    <div class="flex justify-between items-center">
        <div>
            <a href="{{ route('ai-agents.index') }}" class="text-sm text-gray-500 hover:text-gray-700"><i class="fas fa-arrow-left mr-1"></i>Back to AI Agents</a>
        </div>
        <form method="POST" action="{{ route('ai-agents.toggle', $aiAgent) }}">
            @csrf
            <button type="submit" class="inline-flex items-center rounded-full px-4 py-1.5 text-sm font-medium cursor-pointer
                {{ $aiAgent->status === 'active' ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                <span class="mr-1.5 h-2 w-2 rounded-full {{ $aiAgent->status === 'active' ? 'bg-green-500' : 'bg-gray-400' }}"></span>
                {{ $aiAgent->status === 'active' ? 'Active — click to deactivate' : 'Inactive — click to activate' }}
            </button>
        </form>
    </div>

    @if(session('success'))
        <div class="bg-green-50 text-green-700 text-sm px-4 py-3 rounded-md">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-50 text-red-700 text-sm px-4 py-3 rounded-md">{{ session('error') }}</div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Settings -->
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-sm font-semibold text-gray-900 mb-4">Agent Settings</h3>
            <form method="POST" action="{{ route('ai-agents.update', $aiAgent) }}" class="space-y-4"
                  x-data="{
                      provider: '{{ old('provider', $aiAgent->provider) }}',
                      useOwnKey: '{{ old('use_own_key', $aiAgent->use_own_key ? '1' : '0') }}',
                      openRouterModels: [],
                      openRouterModelsError: false,
                      openRouterModelsLoaded: false,
                      loadOpenRouterModels() {
                          if (this.openRouterModelsLoaded) return;
                          this.openRouterModelsLoaded = true;
                          fetch('{{ route('ai-agents.openrouterModels') }}')
                              .then(r => r.json())
                              .then(data => { this.openRouterModels = data.models || []; })
                              .catch(() => { this.openRouterModelsError = true; });
                      }
                  }"
                  x-init="if (provider === 'openrouter') loadOpenRouterModels()">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Name</label>
                    <input type="text" name="name" value="{{ $aiAgent->name }}" required
                        class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">AI Provider</label>
                    <select name="provider" x-model="provider" @change="if (provider === 'openrouter') loadOpenRouterModels()" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                        <option value="gemini">Gemini</option>
                        <option value="openrouter">OpenRouter (bring your own key)</option>
                    </select>
                    @error('provider')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div x-show="provider === 'gemini'" x-cloak class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Gemini Model</label>
                        <select name="gemini_model" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                            @php $currentModel = old('gemini_model', $aiAgent->gemini_model); @endphp
                            @if($currentModel && !array_key_exists($currentModel, config('whatify.gemini.available_models', [])))
                                <option value="{{ $currentModel }}" selected>{{ $currentModel }} (current)</option>
                            @endif
                            @foreach(config('whatify.gemini.available_models', []) as $modelId => $modelLabel)
                                <option value="{{ $modelId }}" {{ $currentModel === $modelId ? 'selected' : '' }}>
                                    {{ $modelLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <label class="block text-xs font-medium text-gray-700">Gemini API Key</label>
                    <div class="space-y-2">
                        <label class="flex items-start gap-2 text-xs text-gray-700 border rounded-md p-2.5 cursor-pointer" :class="useOwnKey === '0' ? 'border-emerald-400 bg-emerald-50' : 'border-gray-200'">
                            <input type="radio" name="use_own_key" value="0" x-model="useOwnKey" class="mt-0.5">
                            <span>Use the platform's built-in AI (configured by Lead365: Gemini, OpenRouter or ChatGPT) <span class="text-gray-400">— billed per token + markup</span></span>
                        </label>
                        <label class="flex items-start gap-2 text-xs text-gray-700 border rounded-md p-2.5 cursor-pointer" :class="useOwnKey === '1' ? 'border-emerald-400 bg-emerald-50' : 'border-gray-200'">
                            <input type="radio" name="use_own_key" value="1" x-model="useOwnKey" class="mt-0.5">
                            <span>Use my own Gemini API key <span class="text-gray-400">— flat ₹0.20 per reply</span></span>
                        </label>
                    </div>
                    <div x-show="useOwnKey === '1'" x-cloak>
                        <input type="password" name="gemini_api_key" autocomplete="off"
                            class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border"
                            placeholder="{{ $aiAgent->gemini_api_key ? '•••••••••• (leave blank to keep current key)' : 'AIza...' }}">
                        @error('gemini_api_key')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div x-show="provider === 'openrouter'" x-cloak class="space-y-4 p-3 bg-purple-50 rounded-md border border-purple-100">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">OpenRouter API Key</label>
                        <input type="password" name="openrouter_api_key" autocomplete="off"
                            class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border"
                            placeholder="{{ $aiAgent->openrouter_api_key ? '•••••••••• (leave blank to keep current key)' : 'sk-or-v1-...' }}">
                        @error('openrouter_api_key')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">OpenRouter Model</label>
                        <input type="text" name="openrouter_model" value="{{ $aiAgent->openrouter_model }}"
                            list="openrouterModelsListEdit" autocomplete="off"
                            class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border"
                            placeholder="e.g. openai/gpt-4o-mini">
                        <datalist id="openrouterModelsListEdit">
                            <template x-for="m in openRouterModels" :key="m.id">
                                <option :value="m.id" x-text="m.label"></option>
                            </template>
                        </datalist>
                        <p class="text-[11px] text-gray-400 mt-1" x-show="!openRouterModelsError">
                            Start typing to search <span x-text="openRouterModels.length || '...'"></span> live models.
                        </p>
                        <p class="text-[11px] text-red-500 mt-1" x-show="openRouterModelsError" x-cloak>
                            Couldn't load the live model list — you can still type a model id manually.
                        </p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">System Prompt</label>
                    <textarea name="system_prompt" rows="4" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">{{ $aiAgent->system_prompt }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Handoff Keywords</label>
                    <input type="text" name="handoff_keywords" value="{{ implode(', ', $aiAgent->handoff_keywords ?? []) }}"
                        class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border" placeholder="agent, human">
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" name="fallback_to_human" value="1" {{ $aiAgent->fallback_to_human ? 'checked' : '' }} id="fallback"
                        class="rounded border-gray-300 text-emerald-600">
                    <label for="fallback" class="text-sm text-gray-700">Hand off to a human when unsure</label>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-md text-sm font-medium hover:bg-emerald-700">
                        Save Settings
                    </button>
                </div>
            </form>
        </div>

        <!-- Test Playground -->
        <div class="bg-white rounded-lg shadow p-6 flex flex-col">
            <h3 class="text-sm font-semibold text-gray-900 mb-4">Test Playground</h3>
            <p class="text-xs text-gray-500 mb-3">Try a question here — it won't be sent to WhatsApp, just run against this agent's knowledge base.</p>

            <div class="flex-1 overflow-y-auto border border-gray-100 rounded-md p-3 mb-3 space-y-3 min-h-[200px] max-h-[320px]" x-ref="log">
                <template x-for="entry in messages" :key="entry.id">
                    <div :class="entry.role === 'user' ? 'text-right' : 'text-left'">
                        <span class="inline-block rounded-lg px-3 py-2 text-sm max-w-[85%]"
                            :class="entry.role === 'user' ? 'bg-emerald-600 text-white' : (entry.handedOff ? 'bg-amber-50 text-amber-800' : 'bg-gray-100 text-gray-800')"
                            x-text="entry.text"></span>
                    </div>
                </template>
                <div x-show="loading" x-cloak class="text-xs text-gray-400">Thinking…</div>
            </div>

            <form @submit.prevent="sendTest" class="flex gap-2">
                <input type="text" x-model="input" placeholder="Ask a question…"
                    class="flex-1 rounded-md border-gray-300 text-sm px-3 py-2 border">
                <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-md text-sm font-medium hover:bg-emerald-700" :disabled="loading">
                    Send
                </button>
            </form>
        </div>
    </div>

    <!-- Knowledge Sources -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-sm font-semibold text-gray-900">Knowledge Sources</h3>
            <button type="button" @click="showAddSource = !showAddSource" class="text-sm text-emerald-600 hover:text-emerald-700 font-medium">
                <i class="fas fa-plus mr-1"></i>Add Source
            </button>
        </div>

        <form method="POST" action="{{ route('ai-agents.sources.store', $aiAgent) }}" enctype="multipart/form-data"
            x-show="showAddSource" x-cloak x-data="{ sourceType: 'text' }" class="space-y-3 mb-6 border border-gray-100 rounded-md p-4">
            @csrf
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Type</label>
                    <select name="type" x-model="sourceType" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                        <option value="text">Plain Text</option>
                        <option value="faq">FAQ (Q: / A: format)</option>
                        <option value="pdf">PDF Upload</option>
                        <option value="website">Website URL</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">Title</label>
                    <input type="text" name="title" required placeholder="e.g. Return Policy"
                        class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                </div>
            </div>

            <div x-show="sourceType === 'text' || sourceType === 'faq'">
                <label class="block text-xs font-medium text-gray-700 mb-1">Content</label>
                <textarea name="content" rows="6" :required="sourceType === 'text' || sourceType === 'faq'"
                    class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border"
                    placeholder="For FAQ, use repeated blocks like:&#10;Q: What are your business hours?&#10;A: We're open 9am-6pm Monday to Saturday."></textarea>
            </div>

            <div x-show="sourceType === 'pdf'">
                <label class="block text-xs font-medium text-gray-700 mb-1">PDF File</label>
                <input type="file" name="file" accept=".pdf" :required="sourceType === 'pdf'"
                    class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                <p class="text-xs text-gray-400 mt-1">Up to 16MB.</p>
            </div>

            <div x-show="sourceType === 'website'">
                <label class="block text-xs font-medium text-gray-700 mb-1">Website URL</label>
                <input type="url" name="source_url" placeholder="https://example.com" :required="sourceType === 'website'"
                    class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                <p class="text-xs text-gray-400 mt-1">Crawls this page and up to 14 more same-domain pages linked from it.</p>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-md text-sm font-medium hover:bg-emerald-700">
                    Add &amp; Index
                </button>
            </div>
        </form>

        @if($aiAgent->knowledgeSources->isEmpty())
            <p class="text-sm text-gray-500 text-center py-8">No knowledge sources yet. Add text, FAQ, a PDF, or a website above to train this agent.</p>
        @else
            <div class="divide-y divide-gray-100">
                @foreach($aiAgent->knowledgeSources as $source)
                    <div class="py-3 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ $source->title }}
                                <span class="ml-2 inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-medium bg-blue-100 text-blue-700">{{ strtoupper($source->type) }}</span>
                            </p>
                            @if($source->type === 'website' && $source->source_url)
                                <p class="text-xs text-gray-400 mt-0.5"><a href="{{ $source->source_url }}" target="_blank" class="hover:underline">{{ $source->source_url }}</a></p>
                            @endif
                            <p class="text-xs text-gray-500 mt-0.5">
                                @if($source->status === 'indexed')
                                    <span class="text-green-600"><i class="fas fa-check-circle"></i> Indexed — {{ $source->chunk_count }} chunks</span>
                                @elseif($source->status === 'failed')
                                    <span class="text-red-600"><i class="fas fa-times-circle"></i> Failed: {{ $source->error_message }}</span>
                                @else
                                    <span class="text-gray-400"><i class="fas fa-clock"></i> {{ ucfirst($source->status) }}</span>
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-1">
                            @if($source->status === 'failed')
                                <form method="POST" action="{{ route('ai-agents.sources.retry', [$aiAgent, $source]) }}">
                                    @csrf
                                    <button class="text-gray-400 hover:text-emerald-600 p-1" title="Retry indexing"><i class="fas fa-redo"></i></button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('ai-agents.sources.destroy', [$aiAgent, $source]) }}" onsubmit="return confirm('Remove this source?')">
                                @csrf @method('DELETE')
                                <button class="text-gray-400 hover:text-red-600 p-1" title="Delete"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Recent Activity -->
    <div class="bg-white rounded-lg shadow p-6">
        <h3 class="text-sm font-semibold text-gray-900 mb-4">Recent Replies</h3>
        @if($recentLogs->isEmpty())
            <p class="text-sm text-gray-500 text-center py-6">No conversations handled yet.</p>
        @else
            <div class="divide-y divide-gray-100">
                @foreach($recentLogs as $log)
                    <div class="py-2.5 flex items-center justify-between text-sm">
                        <span class="text-gray-700">{{ $log->conversation?->contact?->name ?? $log->conversation?->contact?->phone ?? 'Unknown contact' }}</span>
                        <span class="{{ $log->handed_off ? 'text-amber-600' : 'text-green-600' }} text-xs">
                            {{ $log->handed_off ? 'Handed off to human' : 'Answered automatically' }}
                        </span>
                        <span class="text-gray-400 text-xs">{{ $log->created_at->diffForHumans() }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<script>
function aiAgentPlayground() {
    return {
        showAddSource: false,
        input: '',
        loading: false,
        messages: [],
        sendTest() {
            if (!this.input.trim() || this.loading) return;

            const text = this.input;
            this.messages.push({ id: Date.now(), role: 'user', text });
            this.input = '';
            this.loading = true;

            fetch(@json(route('ai-agents.test', $aiAgent)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({ message: text }),
            })
                .then(res => res.json())
                .then(data => {
                    this.messages.push({ id: Date.now() + 1, role: 'agent', text: data.reply, handedOff: data.handed_off });
                })
                .catch(() => {
                    this.messages.push({ id: Date.now() + 1, role: 'agent', text: 'Something went wrong.', handedOff: true });
                })
                .finally(() => {
                    this.loading = false;
                    this.$nextTick(() => { this.$refs.log.scrollTop = this.$refs.log.scrollHeight; });
                });
        },
    };
}
</script>
@endsection
