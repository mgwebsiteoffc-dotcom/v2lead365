<?php

namespace App\Http\Controllers;

use App\Jobs\IngestKnowledgeSourceJob;
use App\Models\AiAgent;
use App\Models\AiConversationLog;
use App\Models\AiKnowledgeSource;
use App\Models\Conversation;
use App\Models\WhatsappAccount;
use App\Services\AiAutoresponderService;
use App\Services\AiBillingService;
use App\Services\AiProviderService;
use App\Services\AiRetrievalService;
use App\Services\GeminiService;
use App\Services\OpenRouterService;
use Illuminate\Http\Request;

class AiAgentController extends Controller
{
    public function index()
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();

        $agents = AiAgent::where('user_id', $owner->id)
            ->withCount('knowledgeSources')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $hasAiAgentAccess = $owner->getActiveSubscription()?->plan?->ai_agents ?? false;

        return view('ai-agents.index', compact('agents', 'hasAiAgentAccess', 'aiReady') + ['aiReady' => app(AiProviderService::class)->isConfigured()]);
    }

    public function create()
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        $this->checkPlanAccess($owner);

        $accounts = WhatsappAccount::where('user_id', $owner->id)
            ->where('status', 'connected')
            ->get();

        return view('ai-agents.create', compact('accounts'));
    }

    public function openRouterModels(OpenRouterService $openRouter)
    {
        return response()->json(['models' => $openRouter->listModels()]);
    }

    public function store(Request $request)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        $this->checkPlanAccess($owner);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'whatsapp_account_id' => 'nullable|exists:whatsapp_accounts,id',
            'system_prompt' => 'nullable|string|max:5000',
            'temperature' => 'nullable|numeric|min:0|max:1',
            'fallback_to_human' => 'nullable|boolean',
            'handoff_keywords' => 'nullable|string|max:500',
            'provider' => 'nullable|in:gemini,openrouter',
            'use_own_key' => 'nullable|boolean',
            'gemini_model' => 'nullable|string|max:255',
            'gemini_api_key' => 'nullable|string|max:500',
            'openrouter_model' => 'nullable|string|max:255',
            'openrouter_api_key' => 'required_if:provider,openrouter|nullable|string|max:500',
        ]);

        $provider = $validated['provider'] ?? 'gemini';
        $useOwnKey = $provider === 'gemini' && $request->boolean('use_own_key');

        if ($useOwnKey && empty($validated['gemini_api_key'])) {
            return back()->withErrors(['gemini_api_key' => 'Add your own Gemini API key, or switch to the platform\'s built-in AI.'])->withInput();
        }

        $agent = AiAgent::create([
            'user_id' => $owner->id,
            'whatsapp_account_id' => $validated['whatsapp_account_id'] ?? null,
            'name' => $validated['name'],
            'system_prompt' => $validated['system_prompt'] ?? 'You are a helpful, friendly customer support assistant. Answer briefly and only from the knowledge base provided.',
            'temperature' => $validated['temperature'] ?? 0.3,
            'fallback_to_human' => $request->boolean('fallback_to_human', true),
            'handoff_keywords' => $this->parseKeywords($validated['handoff_keywords'] ?? ''),
            'status' => 'inactive',
            'provider' => $provider,
            'use_own_key' => $useOwnKey,
            'gemini_model' => $validated['gemini_model'] ?: config('whatify.gemini.generation_model'),
            'gemini_api_key' => $useOwnKey ? $validated['gemini_api_key'] : null,
            'openrouter_model' => $validated['openrouter_model'] ?? null,
            'openrouter_api_key' => $validated['openrouter_api_key'] ?? null,
        ]);

        return redirect()->route('ai-agents.show', $agent)
            ->with('success', 'AI agent created. Add some knowledge sources, then activate it.');
    }

    public function show(AiAgent $aiAgent)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($aiAgent->user_id !== $owner->id, 403);

        $aiAgent->load(['knowledgeSources' => fn ($q) => $q->orderBy('created_at', 'desc')]);

        $recentLogs = AiConversationLog::where('ai_agent_id', $aiAgent->id)
            ->with('conversation.contact:id,name,phone')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return view('ai-agents.show', compact('aiAgent', 'recentLogs'));
    }

    public function update(Request $request, AiAgent $aiAgent)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($aiAgent->user_id !== $owner->id, 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'whatsapp_account_id' => 'nullable|exists:whatsapp_accounts,id',
            'system_prompt' => 'nullable|string|max:5000',
            'temperature' => 'nullable|numeric|min:0|max:1',
            'fallback_to_human' => 'nullable|boolean',
            'handoff_keywords' => 'nullable|string|max:500',
            'provider' => 'nullable|in:gemini,openrouter',
            'use_own_key' => 'nullable|boolean',
            'gemini_model' => 'nullable|string|max:255',
            'gemini_api_key' => 'nullable|string|max:500',
            'openrouter_model' => 'nullable|string|max:255',
            'openrouter_api_key' => 'nullable|string|max:500',
        ]);

        $provider = $validated['provider'] ?? 'gemini';
        $useOwnKey = $provider === 'gemini' && $request->boolean('use_own_key');

        if ($provider === 'openrouter' && empty($validated['openrouter_api_key']) && !$aiAgent->openrouter_api_key) {
            return back()->withErrors(['openrouter_api_key' => 'Add your OpenRouter API key to use this provider.'])->withInput();
        }

        if ($useOwnKey && empty($validated['gemini_api_key']) && !$aiAgent->gemini_api_key) {
            return back()->withErrors(['gemini_api_key' => 'Add your own Gemini API key, or switch to the platform\'s built-in AI.'])->withInput();
        }

        $aiAgent->update([
            'name' => $validated['name'],
            'whatsapp_account_id' => $validated['whatsapp_account_id'] ?? null,
            'system_prompt' => $validated['system_prompt'] ?? $aiAgent->system_prompt,
            'temperature' => $validated['temperature'] ?? $aiAgent->temperature,
            'fallback_to_human' => $request->boolean('fallback_to_human', true),
            'handoff_keywords' => $this->parseKeywords($validated['handoff_keywords'] ?? ''),
            'provider' => $provider,
            'use_own_key' => $useOwnKey,
            'gemini_model' => $validated['gemini_model'] ?: $aiAgent->gemini_model,
            // Blank means "keep the existing key" so the form never needs to redisplay the secret.
            'gemini_api_key' => $useOwnKey ? ($validated['gemini_api_key'] ?: $aiAgent->gemini_api_key) : null,
            'openrouter_model' => $validated['openrouter_model'] ?? null,
            'openrouter_api_key' => $validated['openrouter_api_key'] ?: $aiAgent->openrouter_api_key,
        ]);

        return back()->with('success', 'AI agent updated.');
    }

    public function toggle(AiAgent $aiAgent)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($aiAgent->user_id !== $owner->id, 403);

        if ($aiAgent->status === 'active') {
            $aiAgent->update(['status' => 'inactive']);

            Conversation::where('user_id', $aiAgent->user_id)
                ->where('current_handler', 'ai_agent')
                ->update(['current_handler' => 'human']);

            return back()->with('success', 'AI agent deactivated.');
        }

        if ($aiAgent->knowledgeSources()->where('status', 'indexed')->count() === 0) {
            return back()->with('error', 'Add at least one indexed knowledge source before activating.');
        }

        if ($aiAgent->provider === 'openrouter' && !$aiAgent->openrouter_api_key) {
            return back()->with('error', 'Add your OpenRouter API key in Settings before activating this agent.');
        }

        if ($aiAgent->provider === 'gemini' && $aiAgent->use_own_key && !$aiAgent->gemini_api_key) {
            return back()->with('error', 'Add your Gemini API key in Settings before activating this agent.');
        }

        $aiBalance = app(\App\Services\AiBillingService::class)->balance($owner);
        $threshold = (float) config('whatify.ai.low_balance_alert', 10);

        if ($aiBalance < $threshold) {
            $currency = config('whatify.wallet.currency', 'INR');
            return back()->with('error', "Your AI balance is below {$currency} {$threshold} (currently {$currency} " . number_format($aiBalance, 2) . "). Top up your AI wallet before activating the AI agent.");
        }

        $aiAgent->update(['status' => 'active']);
        return back()->with('success', 'AI agent activated!');
    }

    public function destroy(AiAgent $aiAgent)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($aiAgent->user_id !== $owner->id, 403);

        $aiAgent->delete();
        return redirect()->route('ai-agents.index')->with('success', 'AI agent deleted.');
    }

    public function storeSource(Request $request, AiAgent $aiAgent)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($aiAgent->user_id !== $owner->id, 403);

        $type = $request->input('type');

        $data = [
            'ai_agent_id' => $aiAgent->id,
            'type' => $type,
            'status' => 'pending',
        ];

        if ($type === 'pdf') {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'file' => 'required|file|mimes:pdf|max:' . config('whatify.upload.max_file_size', 16384),
            ]);

            $path = $request->file('file')->store("ai-knowledge/{$aiAgent->id}", 'local');

            $data['title'] = $validated['title'];
            $data['file_path'] = $path;
        } elseif ($type === 'website') {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'source_url' => 'required|url|max:2048',
            ]);

            $data['title'] = $validated['title'];
            $data['source_url'] = $validated['source_url'];
        } else {
            $validated = $request->validate([
                'type' => 'required|in:text,faq',
                'title' => 'required|string|max:255',
                'content' => 'required|string|max:200000',
            ]);

            $data['title'] = $validated['title'];
            $data['content'] = $validated['content'];
        }

        $source = AiKnowledgeSource::create($data);

        IngestKnowledgeSourceJob::dispatch($source)->onQueue('ai');

        return back()->with('success', 'Knowledge source added. Indexing in the background.');
    }

    public function retrySource(AiAgent $aiAgent, AiKnowledgeSource $source)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($aiAgent->user_id !== $owner->id, 403);
        abort_if($source->ai_agent_id !== $aiAgent->id, 403);

        $source->update(['status' => 'pending', 'error_message' => null]);

        IngestKnowledgeSourceJob::dispatch($source)->onQueue('ai');

        return back()->with('success', 'Retrying indexing for "' . $source->title . '".');
    }

    public function destroySource(AiAgent $aiAgent, AiKnowledgeSource $source)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($aiAgent->user_id !== $owner->id, 403);
        abort_if($source->ai_agent_id !== $aiAgent->id, 403);

        $source->delete();

        return back()->with('success', 'Knowledge source removed.');
    }

    public function testReply(Request $request, AiAgent $aiAgent, AiRetrievalService $retrieval, AiProviderService $aiProvider, OpenRouterService $openRouter, AiBillingService $billing)
    {
        $owner = auth()->user()->getBusinessOwner() ?? auth()->user();
        abort_if($aiAgent->user_id !== $owner->id, 403);
        $this->checkPlanAccess($owner);

        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $chunks = $retrieval->retrieve($aiAgent, $validated['message']);
        $topScore = $chunks->first()->relevance_score ?? 0.0;

        if ($chunks->isEmpty() || $topScore < config('whatify.gemini.min_relevance_score', 0.55)) {
            return response()->json([
                'reply' => "{$aiAgent->name} can't help with this — handing the chat over to our support team.",
                'handed_off' => true,
            ]);
        }

        $usesOpenRouter = $aiAgent->usesOpenRouter();
        $usesOwnGeminiKey = $aiAgent->usesOwnGeminiKey();
        $isBYOK = $usesOpenRouter || $usesOwnGeminiKey;

        // Rough pre-flight estimate (input side only, ~4 chars/token) so an
        // empty wallet is caught before spending an AI call, not after.
        $preCheckCost = $isBYOK
            ? (float) config('whatify.ai_byok_flat_fee_per_reply', 0.20)
            : $billing->estimateGenerationCost(
                (int) ceil(mb_strlen(($aiAgent->system_prompt ?? '') . $validated['message'] . $chunks->pluck('content')->implode(' ')) / 4),
                0
            );

        if (!$billing->hasBalance($owner, $preCheckCost)) {
            return response()->json([
                'reply' => 'Your AI balance is too low to run this test. Top up your AI wallet (AI Wallet in the sidebar).',
                'handed_off' => true,
            ], 402);
        }

        if ($usesOpenRouter) {
            $result = $openRouter->generateReply(
                $aiAgent->openrouter_api_key,
                $aiAgent->openrouter_model ?: config('whatify.openrouter.default_model'),
                $aiAgent->system_prompt ?? 'You are a helpful customer support assistant.',
                $chunks->toArray(),
                [],
                $validated['message'],
                (float) $aiAgent->temperature
            );
        } else {
            $result = $aiProvider->generateReply(
                $aiAgent->system_prompt ?? 'You are a helpful customer support assistant.',
                $chunks->toArray(),
                [],
                $validated['message'],
                (float) $aiAgent->temperature,
                $usesOwnGeminiKey ? $aiAgent->gemini_api_key : null,
                $aiAgent->gemini_model
            );
        }

        if (! $usesOpenRouter && ! $usesOwnGeminiKey && ! ($result['success'] ?? false) && ($result['provider'] ?? '') === 'none') {
            return response()->json(['reply' => AiProviderService::NOT_CONFIGURED, 'handed_off' => true, 'not_configured' => true], 422);
        }

        if (!$result['success'] || !$result['text'] || trim($result['text']) === 'I_DONT_KNOW') {
            return response()->json([
                'reply' => "{$aiAgent->name} can't help with this — handing the chat over to our support team.",
                'handed_off' => true,
            ]);
        }

        if ($isBYOK) {
            $cost = (float) config('whatify.ai_byok_flat_fee_per_reply', 0.20);
            $description = $usesOpenRouter
                ? "AI playground test via OpenRouter ({$aiAgent->name}) — flat platform fee, client's own API key"
                : "AI playground test via own Gemini key ({$aiAgent->name}) — flat platform fee, client's own API key";
        } else {
            $cost = $billing->estimateGenerationCost($result['prompt_tokens'], $result['completion_tokens']);
            $markup = (float) config('whatify.gemini.markup_percentage', 50);
            $description = "AI playground test ({$aiAgent->name}) — {$result['prompt_tokens']} prompt + {$result['completion_tokens']} completion tokens, incl. {$markup}% platform markup";
        }

        if ($cost > 0) {
            $billing->charge($owner, $cost, $description, 'ai_test', $aiAgent->id, ['provider' => $result['provider'] ?? ($usesOpenRouter ? 'openrouter' : 'gemini'), 'model' => $usesOpenRouter ? $aiAgent->openrouter_model : $aiAgent->gemini_model, 'prompt_tokens' => (int) $result['prompt_tokens'], 'completion_tokens' => (int) $result['completion_tokens'], 'byok' => $isBYOK, 'agent_id' => $aiAgent->id]);
        }

        return response()->json([
            'reply' => $result['text'],
            'handed_off' => false,
        ]);
    }

    protected function checkPlanAccess($owner): void
    {
        $hasAccess = $owner->getActiveSubscription()?->plan?->ai_agents ?? false;

        if (!$hasAccess) {
            abort(403, 'AI Agents are not available on your plan. Please upgrade.');
        }
    }

    protected function parseKeywords(string $raw): array
    {
        return collect(explode(',', $raw))
            ->map(fn ($k) => trim($k))
            ->filter()
            ->values()
            ->all();
    }
}
