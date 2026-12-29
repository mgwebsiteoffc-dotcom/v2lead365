@extends('layouts.app')
@section('title', 'AI Agents')
@section('page-title', 'AI Agents')

@section('content')
<div class="space-y-6">
    @include('partials.ai-not-enabled', ['aiFeature' => 'AI agents and knowledge-base answers'])
    @include('partials.ai-low-balance', ['aiFeature' => 'AI agents and knowledge-base answers'])
    <div class="flex justify-between items-center">
        <p class="text-sm text-gray-500">AI agents that auto-reply to WhatsApp conversations using your own content — powered by the AI provider Lead365 has enabled (Gemini, OpenRouter or ChatGPT), or your own key.</p>
        @if($hasAiAgentAccess)
            <a href="{{ route('ai-agents.create') }}" class="px-4 py-2 bg-emerald-600 text-white rounded-md text-sm font-medium hover:bg-emerald-700">
                <i class="fas fa-plus mr-2"></i>New AI Agent
            </a>
        @else
            <a href="{{ route('billing.plans') }}" class="px-4 py-2 bg-gray-100 text-gray-500 rounded-md text-sm font-medium hover:bg-gray-200">
                <i class="fas fa-lock mr-2"></i>Upgrade to Unlock
            </a>
        @endif
    </div>

    @unless($hasAiAgentAccess)
        <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-lg px-4 py-3 text-sm">
            <i class="fas fa-lock mr-1"></i> AI Agents aren't available on your current plan.
            <a href="{{ route('billing.plans') }}" class="font-medium underline">Upgrade your plan</a> to create and activate one.
        </div>
    @endunless

    @if($agents->isEmpty())
        <div class="bg-white rounded-lg shadow p-12 text-center">
            <i class="fas fa-brain text-5xl text-gray-300 mb-4"></i>
            <h3 class="text-base font-semibold mb-2 text-gray-800">No AI Agents Yet</h3>
            <p class="text-gray-500 mb-6">Create an agent, train it on your content, and let it answer customers automatically.</p>
            @if($hasAiAgentAccess)
                <a href="{{ route('ai-agents.create') }}" class="px-4 py-2 bg-emerald-600 text-white rounded-md text-sm">
                    <i class="fas fa-plus mr-1"></i> Create AI Agent
                </a>
            @endif
        </div>
    @else
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Agent</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Knowledge Sources</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Replies Sent</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($agents as $agent)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <a href="{{ route('ai-agents.show', $agent) }}" class="text-sm font-medium text-gray-900 hover:text-emerald-600">{{ $agent->name }}</a>
                                <p class="text-xs text-gray-500 mt-0.5">{{ $agent->whatsappAccount?->phone_number ?? 'All accounts' }}</p>
                            </td>
                            <td class="px-6 py-4 text-center text-sm">{{ $agent->knowledge_sources_count }}</td>
                            <td class="px-6 py-4 text-center text-sm font-medium">{{ number_format($agent->execution_count) }}</td>
                            <td class="px-6 py-4 text-center">
                                <form method="POST" action="{{ route('ai-agents.toggle', $agent) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium cursor-pointer
                                        {{ $agent->status === 'active' ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                                        <span class="mr-1 h-1.5 w-1.5 rounded-full {{ $agent->status === 'active' ? 'bg-green-500' : 'bg-gray-400' }}"></span>
                                        {{ ucfirst($agent->status) }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('ai-agents.show', $agent) }}" class="text-gray-400 hover:text-gray-600 p-1" title="View"><i class="fas fa-eye"></i></a>
                                    <form method="POST" action="{{ route('ai-agents.destroy', $agent) }}" onsubmit="return confirm('Delete this AI agent?')">@csrf @method('DELETE')
                                        <button class="text-gray-400 hover:text-red-600 p-1" title="Delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div>{{ $agents->links() }}</div>
    @endif
</div>
@endsection
