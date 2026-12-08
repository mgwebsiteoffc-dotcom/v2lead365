<?php

namespace App\Http\Controllers\Modules;

use App\Models\Greeting;
use App\Models\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GreetingController extends ModuleController
{
    public function index(): View
    {
        $greetings = Greeting::where('organization_id', $this->orgId())->latest('id')->paginate(30);

        return view('modules.greetings.index', ['greetings' => $greetings, 'statuses' => ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'sent' => 'Sent']]);
    }

    public function create(): View
    {
        return $this->form(new Greeting(['status' => 'draft', 'audience' => 'all_leads', 'occasion' => 'festival']));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['status'] = !empty($data['scheduled_at']) ? 'scheduled' : 'draft';
        Greeting::create($data + ['organization_id' => $this->orgId(), 'created_by' => $request->user()?->id]);

        return redirect()->route('greetings.index')->with('success', 'Greeting saved.');
    }

    public function edit(Greeting $greeting): View
    {
        $this->guard($greeting);

        return $this->form($greeting);
    }

    public function update(Request $request, Greeting $greeting): RedirectResponse
    {
        $this->guard($greeting);
        $data = $this->validated($request);
        $data['status'] = $greeting->status === 'sent' ? 'sent' : (!empty($data['scheduled_at']) ? 'scheduled' : 'draft');
        $greeting->update($data);

        return redirect()->route('greetings.index')->with('success', 'Greeting updated.');
    }

    /** Send page: one WhatsApp link per lead so the message goes out with one tap. */
    public function sendPage(Greeting $greeting): View
    {
        $this->guard($greeting);

        $leads = Lead::query()->where('organization_id', $this->orgId())->whereNotNull('phone')->where('phone', '!=', '')->with('stage');
        if ($greeting->audience === 'won_leads') {
            $leads->whereHas('stage', fn ($q) => $q->where('is_won', true));
        } elseif ($greeting->audience === 'pipeline_leads') {
            $leads->whereHas('stage', fn ($q) => $q->where('is_won', false));
        }
        $leads = $leads->orderBy('name')->limit(500)->get();

        return view('modules.greetings.send', ['greeting' => $greeting, 'leads' => $leads]);
    }

    public function markSent(Greeting $greeting): RedirectResponse
    {
        $this->guard($greeting);
        $greeting->update(['status' => 'sent', 'sent_at' => now()]);

        return redirect()->route('greetings.index')->with('success', 'Greeting marked as sent.');
    }

    public function destroy(Greeting $greeting): RedirectResponse
    {
        $this->guard($greeting);
        $greeting->delete();

        return back()->with('success', 'Greeting deleted.');
    }

    protected function form(Greeting $greeting): View
    {
        return view('modules.greetings.form', [
            'greeting' => $greeting,
            'occasions' => Greeting::OCCASIONS,
            'audiences' => Greeting::AUDIENCES,
            'isEdit' => $greeting->exists,
        ]);
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'occasion' => ['required', 'in:' . implode(',', array_keys(Greeting::OCCASIONS))],
            'message' => ['required', 'string', 'max:1000'],
            'audience' => ['required', 'in:' . implode(',', array_keys(Greeting::AUDIENCES))],
            'scheduled_at' => ['nullable', 'date'],
        ]);
    }
}
