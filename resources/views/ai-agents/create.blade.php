@extends('layouts.app')
@section('title', 'New AI Agent')
@section('page-title', 'New AI Agent')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="bg-white rounded-lg shadow p-6">
        <form method="POST" action="{{ route('ai-agents.store') }}" class="space-y-5"
              x-data="{
                  provider: '{{ old('provider', 'gemini') }}',
                  useOwnKey: '{{ old('use_own_key', '0') }}',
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

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Agent Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                    class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border"
                    placeholder="e.g. Support Assistant">
                @error('name')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">WhatsApp Number</label>
                <select name="whatsapp_account_id" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                    <option value="">All connected numbers</option>
                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}" {{ old('whatsapp_account_id') == $account->id ? 'selected' : '' }}>
                            {{ $account->display_name }} ({{ $account->phone_number }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">AI Provider</label>
                <select name="provider" x-model="provider" @change="if (provider === 'openrouter') loadOpenRouterModels()" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                    <option value="gemini">Gemini</option>
                    <option value="openrouter">OpenRouter (bring your own key)</option>
                </select>
                @error('provider')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div x-show="provider === 'gemini'" x-cloak class="space-y-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Gemini Model</label>
                    <select name="gemini_model" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border">
                        @foreach(config('whatify.gemini.available_models', []) as $modelId => $modelLabel)
                            <option value="{{ $modelId }}" {{ old('gemini_model', config('whatify.gemini.generation_model')) === $modelId ? 'selected' : '' }}>
                                {{ $modelLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <label class="block text-sm font-medium text-gray-700">Gemini API Key</label>
                <div class="space-y-2">
                    <label class="flex items-start gap-2 text-sm text-gray-700 border rounded-md p-2.5 cursor-pointer" :class="useOwnKey === '0' ? 'border-emerald-400 bg-emerald-50' : 'border-gray-200'">
                        <input type="radio" name="use_own_key" value="0" x-model="useOwnKey" class="mt-0.5">
                        <span>Use the platform's built-in AI (configured by Lead365: Gemini, OpenRouter or ChatGPT) <span class="text-gray-400">— billed per token used, plus platform markup</span></span>
                    </label>
                    <label class="flex items-start gap-2 text-sm text-gray-700 border rounded-md p-2.5 cursor-pointer" :class="useOwnKey === '1' ? 'border-emerald-400 bg-emerald-50' : 'border-gray-200'">
                        <input type="radio" name="use_own_key" value="1" x-model="useOwnKey" class="mt-0.5">
                        <span>Use my own Gemini API key <span class="text-gray-400">— flat ₹0.20 per reply, you pay Google directly for tokens</span></span>
                    </label>
                </div>
                <div x-show="useOwnKey === '1'" x-cloak>
                    <input type="password" name="gemini_api_key" value="{{ old('gemini_api_key') }}"
                        class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border" autocomplete="off"
                        placeholder="AIza...">
                    @error('gemini_api_key')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            <div x-show="provider === 'openrouter'" x-cloak class="space-y-4 p-3 bg-purple-50 rounded-md border border-purple-100">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">OpenRouter API Key</label>
                    <input type="password" name="openrouter_api_key" value="{{ old('openrouter_api_key') }}"
                        class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border" autocomplete="off"
                        placeholder="sk-or-v1-...">
                    <p class="text-xs text-gray-400 mt-1">Your own OpenRouter key — required for this provider. You're billed by OpenRouter directly for tokens; we only charge a flat ₹0.20 platform fee per reply.</p>
                    @error('openrouter_api_key')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">OpenRouter Model</label>
                    <input type="text" name="openrouter_model" value="{{ old('openrouter_model') }}"
                        list="openrouterModelsList" autocomplete="off"
                        class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border"
                        placeholder="e.g. openai/gpt-4o-mini, meta-llama/llama-3.1-8b-instruct:free">
                    <datalist id="openrouterModelsList">
                        <template x-for="m in openRouterModels" :key="m.id">
                            <option :value="m.id" x-text="m.label"></option>
                        </template>
                    </datalist>
                    <p class="text-xs text-gray-400 mt-1" x-show="!openRouterModelsError">
                        Start typing to search <span x-text="openRouterModels.length || '...'"></span> live models from openrouter.ai/models. Leave blank to use the default.
                    </p>
                    <p class="text-xs text-red-500 mt-1" x-show="openRouterModelsError" x-cloak>
                        Couldn't load the live model list — you can still type a model id manually.
                    </p>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">System Prompt</label>
                <textarea name="system_prompt" rows="4" class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border"
                    placeholder="You are a helpful, friendly customer support assistant for [business]. Keep replies short and answer only from the knowledge base provided.">{{ old('system_prompt') }}</textarea>
                <p class="text-xs text-gray-400 mt-1">Sets the tone and persona. Leave blank for a sensible default.</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Handoff Keywords</label>
                <input type="text" name="handoff_keywords" value="{{ old('handoff_keywords') }}"
                    class="w-full rounded-md border-gray-300 text-sm px-3 py-2 border"
                    placeholder="agent, human, talk to someone">
                <p class="text-xs text-gray-400 mt-1">Comma-separated. If a customer's message contains any of these, the agent hands off to a human immediately.</p>
            </div>

            <div class="flex items-center gap-2">
                <input type="checkbox" name="fallback_to_human" value="1" checked id="fallback"
                    class="rounded border-gray-300 text-emerald-600">
                <label for="fallback" class="text-sm text-gray-700">Pause bot &amp; notify a human agent when the AI can't confidently answer</label>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('ai-agents.index') }}" class="px-4 py-2 rounded-md text-sm text-gray-600 hover:bg-gray-100">Cancel</a>
                <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-md text-sm font-medium hover:bg-emerald-700">
                    Create Agent
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
