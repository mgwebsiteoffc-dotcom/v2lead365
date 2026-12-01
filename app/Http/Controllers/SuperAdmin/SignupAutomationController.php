<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SignupAutomation;
use App\Models\SignupAutomationLog;
use App\Models\SignupJourney;
use App\Services\WhatifyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SignupAutomationController extends Controller
{
    public function __construct(protected WhatifyService $whatifyService) {}

    public function index(): View
    {
        $automations = SignupAutomation::withCount('logs')
            ->orderBy('trigger_event')
            ->orderByDesc('id')
            ->get()
            ->groupBy('trigger_event');

        $since = now()->subDays(30);
        $funnel = [
            'started' => SignupJourney::where('created_at', '>=', $since)->where('status', 'started')->count(),
            'payment_pending' => SignupJourney::where('created_at', '>=', $since)->where('status', 'payment_pending')->count(),
            'completed' => SignupJourney::where('completed_at', '>=', $since)->count(),
            'abandoned' => SignupJourney::where('abandoned_at', '>=', $since)->count(),
        ];

        $recentLogs = SignupAutomationLog::with(['automation', 'journey', 'organization'])
            ->latest('id')
            ->limit(25)
            ->get();

        $events = config('leadflow.signup_automation.events', []);

        return view('super-admin.signup-automations.index', compact(
            'automations', 'funnel', 'recentLogs', 'events'
        ));
    }

    public function create(): View
    {
        return view('super-admin.signup-automations.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        SignupAutomation::create($data);

        return redirect()->route('super.signup-automations.index')
            ->with('success', 'Signup automation created.');
    }

    public function edit(SignupAutomation $signupAutomation): View
    {
        return view('super-admin.signup-automations.edit', array_merge(
            $this->formData(),
            ['automation' => $signupAutomation]
        ));
    }

    public function update(Request $request, SignupAutomation $signupAutomation): RedirectResponse
    {
        $signupAutomation->update($this->validated($request));

        return redirect()->route('super.signup-automations.index')
            ->with('success', 'Signup automation updated.');
    }

    public function toggle(SignupAutomation $signupAutomation): RedirectResponse
    {
        $signupAutomation->update(['is_active' => !$signupAutomation->is_active]);

        return back()->with('success', $signupAutomation->is_active
            ? 'Automation activated.'
            : 'Automation paused.');
    }

    public function destroy(SignupAutomation $signupAutomation): RedirectResponse
    {
        $signupAutomation->delete();

        return redirect()->route('super.signup-automations.index')
            ->with('success', 'Signup automation deleted.');
    }

    public function test(Request $request, SignupAutomation $signupAutomation): JsonResponse
    {
        $request->validate(['phone' => 'required|string|max:20']);

        $apiKey = config('leadflow.whatsapp.whatify_api_key');
        if (!$apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'Platform Whatify API key (WHATIFY_API_KEY) is not configured.',
            ], 422);
        }

        $digits = preg_replace('/[^0-9]/', '', $request->phone);
        $phone = strlen($digits) === 10 ? '91' . $digits : $digits;

        $params = array_map(
            fn ($p) => str_replace(
                ['{{name}}', '{{first_name}}', '{{business_name}}', '{{company}}'],
                ['Test User', 'Test', 'Test Business', config('leadflow.signup_automation.from_name', 'Lead365')],
                (string) $p
            ),
            $signupAutomation->body_params ?? []
        );

        $result = $this->whatifyService->sendTemplate($apiKey, $phone, $signupAutomation->template_name, $params);

        return response()->json($result, $result['success'] ? 200 : 422);
    }

    /**
     * Shared data for the create/edit forms.
     */
    protected function formData(): array
    {
        $events = config('leadflow.signup_automation.events', []);

        $templates = [];
        $templatesError = null;

        $apiKey = config('leadflow.whatsapp.whatify_api_key');
        if ($apiKey) {
            $result = $this->whatifyService->listTemplates($apiKey, status: 'approved');
            $templatesError = $result['success'] ? null : $result['message'];

            // Whatify returns one row per template *per language* — collapse to
            // unique template names so the picker doesn't repeat entries.
            $templates = collect($result['templates'])
                ->filter(fn ($t) => !empty($t['name'] ?? null))
                ->unique('name')
                ->sortBy('name')
                ->values()
                ->all();
        } else {
            $templatesError = 'Platform Whatify API key (WHATIFY_API_KEY) is not configured.';
        }

        return compact('events', 'templates', 'templatesError');
    }

    protected function validated(Request $request): array
    {
        $events = array_keys(config('leadflow.signup_automation.events', []));

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'trigger_event' => ['required', Rule::in($events)],
            'delay_minutes' => 'nullable|integer|min:0|max:20160',
            'abandon_after_hours' => 'nullable|integer|min:0|max:720',
            'trial_days_before' => 'nullable|integer|min:0|max:60',
            'template_name' => 'required|string|max:255',
            'body_params' => 'nullable|json',
            'conditions' => 'nullable|json',
            'is_active' => 'boolean',
        ]);

        return [
            'name' => $validated['name'],
            'trigger_event' => $validated['trigger_event'],
            'delay_minutes' => (int) ($validated['delay_minutes'] ?? 0),
            'abandon_after_hours' => $validated['trigger_event'] === 'signup_abandoned'
                ? (int) ($validated['abandon_after_hours'] ?? 5)
                : null,
            'trial_days_before' => $validated['trigger_event'] === 'trial_ending'
                ? (int) ($validated['trial_days_before'] ?? 3)
                : null,
            'template_name' => $validated['template_name'],
            // Positional template params — keep order, only drop trailing blanks.
            'body_params' => $this->trimTrailingBlanks(
                array_map(
                    fn ($v) => is_scalar($v) ? (string) $v : '',
                    json_decode($validated['body_params'] ?? '[]', true) ?: []
                )
            ),
            'conditions' => array_values(array_filter(
                json_decode($validated['conditions'] ?? '[]', true) ?: [],
                fn ($c) => !empty($c['field'])
            )),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    protected function trimTrailingBlanks(array $values): array
    {
        while (!empty($values) && end($values) === '') {
            array_pop($values);
        }

        return array_values($values);
    }
}
