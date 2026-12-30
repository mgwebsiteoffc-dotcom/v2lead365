<?php

namespace App\Http\Controllers\Modules;

use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoteController extends ModuleController
{
    public function index(Request $request): View
    {
        $query = Note::query()->where('organization_id', $this->orgId())->with(['user', 'lead:id,name,phone'])->latest('id');
        if ($request->filled('lead')) {
            $query->where('lead_id', (int) $request->input('lead'));
        }
        if ($search = trim((string) $request->get('q'))) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('body', 'like', "%{$search}%"));
        }

        return view('modules.notes.index', [
            'notes' => $query->paginate(30)->withQueryString(),
            'pinned' => $request->filled('q') ? collect() : Note::with('lead:id,name,phone')->where('organization_id', $this->orgId())->where('pinned', true)->latest('updated_at')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'body' => ['nullable', 'string', 'max:10000']]);
        Note::create($data + ['organization_id' => $this->orgId(), 'user_id' => $request->user()?->id]);

        return back()->with('success', 'Note saved.');
    }

    public function update(Request $request, Note $note): RedirectResponse
    {
        $this->guard($note);
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'body' => ['nullable', 'string', 'max:10000']]);
        $note->update($data);

        return back()->with('success', 'Note updated.');
    }

    public function togglePin(Note $note): RedirectResponse
    {
        $this->guard($note);
        $note->update(['pinned' => !$note->pinned]);

        return back()->with('success', $note->pinned ? 'Note pinned.' : 'Note unpinned.');
    }

    public function destroy(Note $note): RedirectResponse
    {
        $this->guard($note);
        $note->delete();

        return back()->with('success', 'Note deleted.');
    }
}
