<?php

namespace App\Http\Controllers;

use App\Support\AiQualificationSettingsStarter;

use App\Jobs\IngestKnowledgeSourceJob;
use App\Models\AiKnowledgeSource;
use App\Models\AiQualificationQuestion;
use App\Models\Lead;
use App\Models\User;
use App\Services\AiProviderService;
use App\Services\IndustryService;
use App\Services\QualificationAgentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * "AI Agent — Qualification Settings" (prototype V3): triggers, knowledge
 * base, questions, tone / language / handover and the live simulator.
 */
class AiQualificationController extends Controller
{
    public function __construct(protected QualificationAgentService $qualification) {}

    public function index(Request $request): View
    {
        $owner = $this->owner();
        $settings = $this->qualification->settings($owner);
        $agent = $settings->agent;
        $sources = $agent ? $agent->knowledgeSources()->latest()->get() : collect();

        $recentLeads = Lead::query()
            ->when($owner->organization_id, fn ($q) => $q->where('organization_id', $owner->organization_id))
            ->latest()->limit(8)->get();

        $organization = $owner->organization_id ? \App\Models\Organization::find($owner->organization_id) : null;

        // ?tab= from the link, or the tab a save came from (flashed by the store/destroy actions).
        $tabs = ['qualification', 'knowledge', 'questions', 'tone', 'simulator'];
        $tab = (string) $request->query('tab', session('tab', 'qualification'));
        if (! in_array($tab, $tabs, true)) {
            $tab = 'qualification';
        }

        return view('ai-qualification.index', [
            'aiReady' => app(AiProviderService::class)->isConfigured(),
            'industryKey' => app(IndustryService::class)->industryKey($organization),
            'settings' => $settings,
            'sources' => $sources,
            'knowledge' => $this->qualification->knowledgeSummary($owner),
            'recentLeads' => $recentLeads,
            'tab' => $tab,
            'starters' => collect(array_keys(config('leadflow.industries')))
                ->filter(fn ($key) => AiQualificationSettingsStarter::for($key) !== null)
                ->mapWithKeys(fn ($key) => [$key => ['label' => config('leadflow.industries.' . $key), 'questions' => AiQualificationSettingsStarter::for($key)]])
                ->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $owner = $this->owner();
        $settings = $this->qualification->settings($owner);

        $validated = $request->validate([
            'language' => 'required|in:auto,en,hi,hinglish',
            'tone' => 'required|in:friendly,professional,sales',
            'hot_threshold' => 'required|integer|min:40,max:95',
            'booking_url' => 'nullable|url|max:2048',
            'handover_phrases' => 'nullable|string|max:1000',
            'trigger_meta_ads' => 'sometimes|boolean',
            'trigger_website' => 'sometimes|boolean',
            'trigger_whatsapp_ads' => 'sometimes|boolean',
            'trigger_imported' => 'sometimes|boolean',
            'status' => 'sometimes|boolean',
        ]);

        $phrases = collect(preg_split('/[\n,]+/', $validated['handover_phrases'] ?? ''))
            ->map(fn ($p) => trim($p))
            ->filter()
            ->values()
            ->all();

        $settings->fill([
            'language' => $validated['language'],
            'tone' => $validated['tone'],
            'hot_threshold' => (int) $validated['hot_threshold'],
            'booking_url' => $validated['booking_url'] ?: null,
            'handover_phrases' => $phrases ?: AiQualificationSettingsStarter::DEFAULT_HANDOVER,
            'trigger_meta_ads' => $request->boolean('trigger_meta_ads'),
            'trigger_website' => $request->boolean('trigger_website'),
            'trigger_whatsapp_ads' => $request->boolean('trigger_whatsapp_ads'),
            'trigger_imported' => $request->boolean('trigger_imported'),
            'status' => $request->boolean('status'),
        ])->save();

        $this->qualification->syncPrompt($settings);

        return back()->with('success', 'AI qualification settings saved. The agent uses them on its next conversation.');
    }

    public function storeQuestion(Request $request): RedirectResponse
    {
        $settings = $this->qualification->settings($this->owner());

        $validated = $request->validate([
            'type' => 'required|in:choice,text,number',
            'question' => 'required|string|max:255',
            'options' => 'nullable|string|max:1000',
        ]);

        AiQualificationQuestion::create([
            'ai_qualification_setting_id' => $settings->id,
            'type' => $validated['type'],
            'question' => $validated['question'],
            'options' => $validated['type'] === 'choice'
                ? collect(preg_split('/[\n,]+/', $validated['options'] ?? ''))->map(fn ($o) => trim($o))->filter()->values()->all()
                : null,
            'sort' => (int) $settings->questions()->max('sort') + 1,
        ]);

        $this->qualification->syncPrompt($settings);

        return back()->with('success', 'Question added.')->with('tab', 'questions');
    }

    public function destroyQuestion(AiQualificationQuestion $question): RedirectResponse
    {
        $settings = $this->qualification->settings($this->owner());
        abort_if($question->ai_qualification_setting_id !== $settings->id, 403);

        $question->delete();
        $this->qualification->syncPrompt($settings);

        return back()->with('success', 'Question removed.')->with('tab', 'questions');
    }

    public function applyStarter(string $starter): RedirectResponse
    {
        $settings = $this->qualification->settings($this->owner());
        $questions = AiQualificationSettingsStarter::for($starter);

        if ($questions === null) {
            return back()->with('error', 'Unknown starter set.');
        }

        $settings->questions()->delete();

        foreach ($questions as $i => $q) {
            AiQualificationQuestion::create([
                'ai_qualification_setting_id' => $settings->id,
                'type' => $q['type'],
                'question' => $q['question'],
                'options' => $q['options'] ?? null,
                'sort' => $i,
            ]);
        }

        $this->qualification->syncPrompt($settings);

        return back()->with('success', 'Starter questions applied — edit them to match your business.')->with('tab', 'questions');
    }

    public function storeSource(Request $request): RedirectResponse
    {
        $owner = $this->owner();
        $agent = $this->qualification->agent($owner);
        $type = $request->input('type');

        $data = ['ai_agent_id' => $agent->id, 'type' => $type, 'status' => 'pending'];

        if ($type === 'pdf') {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'file' => 'required|file|mimes:pdf,txt,doc,docx|max:' . config('whatify.upload.max_file_size', 16384),
            ]);
            $data['title'] = $validated['title'];
            $data['file_path'] = $request->file('file')->store("ai-knowledge/{$agent->id}", 'local');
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

        return back()->with('success', 'Knowledge source added. Indexing in the background — usually a minute or two.')->with('tab', 'knowledge');
    }

    public function retrySource(AiKnowledgeSource $source): RedirectResponse
    {
        $agent = $this->qualification->agent($this->owner());
        abort_if($source->ai_agent_id !== $agent->id, 403);

        $source->update(['status' => 'pending', 'error_message' => null]);
        IngestKnowledgeSourceJob::dispatch($source)->onQueue('ai');

        return back()->with('success', 'Retrying indexing for "' . $source->title . '".')->with('tab', 'knowledge');
    }

    public function destroySource(AiKnowledgeSource $source): RedirectResponse
    {
        $agent = $this->qualification->agent($this->owner());
        abort_if($source->ai_agent_id !== $agent->id, 403);

        if ($source->file_path) {
            Storage::disk('local')->delete($source->file_path);
        }
        $source->delete();

        return back()->with('success', 'Knowledge source removed.')->with('tab', 'knowledge');
    }

    /** Live simulator: chat as a lead; same retrieval + model + wallet as production. */
    public function simulate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:2000',
            'history' => 'array',
            'history.*.from' => 'string',
            'history.*.text' => 'string',
        ]);

        $result = $this->qualification->simulate($this->owner(), $validated['history'], $validated['message']);

        return response()->json($result, $result['ok'] ? 200 : 402);
    }

    protected function owner(): User
    {
        return auth()->user()->getBusinessOwner() ?? auth()->user();
    }
}
