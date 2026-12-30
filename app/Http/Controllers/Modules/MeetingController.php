<?php

namespace App\Http\Controllers\Modules;

use App\Models\Lead;
use App\Models\Meeting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MeetingController extends ModuleController
{
    public function index(Request $request): View
    {
        $upcoming = Meeting::with('lead:id,name,phone')->where('organization_id', $this->orgId())->when($request->filled('lead'), fn ($q) => $q->where('lead_id', (int) $request->input('lead')))->where('starts_at', '>=', now()->startOfDay())->where('status', 'scheduled')->orderBy('starts_at')->limit(50)->get();
        $past = Meeting::with('lead:id,name,phone')->where('organization_id', $this->orgId())->when($request->filled('lead'), fn ($q) => $q->where('lead_id', (int) $request->input('lead')))->where(fn ($q) => $q->where('starts_at', '<', now()->startOfDay())->orWhere('status', '!=', 'scheduled'))->orderByDesc('starts_at')->limit(30)->get();

        return view('modules.meetings.index', ['upcoming' => $upcoming, 'past' => $past, 'statuses' => Meeting::STATUSES]);
    }

    public function create(): View
    {
        return $this->form(new Meeting(['status' => 'scheduled', 'starts_at' => now()->addDay()->setTime(11, 0), 'ends_at' => now()->addDay()->setTime(11, 30)]));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        unset($data['reminder']);
        $data['contact_phone'] = preg_replace('/\D+/', '', (string) ($data['contact_phone'] ?? '')) ?: null;
        $data['lead_id'] = $this->leadIdForPhone($data['lead_id'] ?? null, $data['contact_phone']);
        Meeting::create($data + ['organization_id' => $this->orgId(), 'created_by' => $request->user()?->id]);

        return redirect()->route('meetings.index')->with('success', 'Meeting scheduled. A reminder appears in your Calendar and Follow-ups.');
    }

    public function edit(Meeting $meeting): View
    {
        $this->guard($meeting);

        return $this->form($meeting);
    }

    public function update(Request $request, Meeting $meeting): RedirectResponse
    {
        $this->guard($meeting);
        $data = $this->validated($request);
        unset($data['reminder']);
        $data['contact_phone'] = preg_replace('/\D+/', '', (string) ($data['contact_phone'] ?? '')) ?: null;
        $data['lead_id'] = $this->leadIdForPhone($data['lead_id'] ?? null, $data['contact_phone']);
        $meeting->update($data);

        return redirect()->route('meetings.index')->with('success', 'Meeting updated.');
    }

    public function status(Request $request, Meeting $meeting): RedirectResponse
    {
        $this->guard($meeting);
        $meeting->update(['status' => in_array($request->input('status'), ['scheduled', 'done', 'cancelled'], true) ? $request->input('status') : 'scheduled']);

        return back()->with('success', 'Meeting updated.');
    }

    public function destroy(Meeting $meeting): RedirectResponse
    {
        $this->guard($meeting);
        $meeting->delete();

        return back()->with('success', 'Meeting deleted.');
    }

    protected function form(Meeting $meeting): View
    {
        return view('modules.meetings.form', ['meeting' => $meeting, 'statuses' => Meeting::STATUSES, 'leads' => Lead::where('organization_id', $this->orgId())->latest('id')->limit(200)->get(['id', 'name'])]);
    }

    /**
     * No lead picked? If the contact's phone number belongs to a lead in this
     * workspace, link that lead so the meeting shows on the lead's page.
     */
    protected function leadIdForPhone(mixed $leadId, ?string $phone): ?int
    {
        if ($leadId) {
            return (int) $leadId;
        }

        $digits = substr(preg_replace('/\D+/', '', (string) $phone) ?? '', -10);
        if (strlen($digits) < 8) {
            return null;
        }

        return Lead::where('organization_id', $this->orgId())
            ->where('phone', 'like', '%' . $digits)
            ->orderByDesc('id')
            ->value('id');
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'contact_name' => ['nullable', 'string', 'max:160'],
            'contact_phone' => ['nullable', 'string', 'max:24'],
            'location' => ['nullable', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'in:scheduled,done,cancelled'],
            'reminder' => ['nullable', 'boolean'],
            'lead_id' => ['nullable', 'integer', Rule::exists('leads', 'id')->where('organization_id', $this->orgId())],
        ]);
    }
}
