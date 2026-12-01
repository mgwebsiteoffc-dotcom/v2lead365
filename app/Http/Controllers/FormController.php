<?php

namespace App\Http\Controllers;

use App\Models\LeadForm;
use App\Services\FormService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FormController extends Controller
{
    public function __construct(
        protected FormService $formService
    ) {}

    /**
     * List all forms
     */
    public function index(): View
    {
        $forms = LeadForm::where('organization_id', $this->organizationId())
            ->withCount('leads')
            ->latest()
            ->paginate(20);

        return view('forms.index', compact('forms'));
    }

    /**
     * Show create form page
     */
    public function create(Request $request): View
    {
        $template = $request->get('template', 'contact');
        $templates = $this->formService->getFormTemplates();
        $fieldTypes = $this->formService->getFieldTypes();

        $selectedTemplate = $templates[$template] ?? $templates['contact'];
        $defaultFields = $selectedTemplate['fields'];

        return view('forms.create', compact('templates', 'fieldTypes', 'defaultFields', 'template'));
    }

    /**
     * Store new form
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'fields' => 'required|json',
            'submit_button_text' => 'nullable|string|max:100',
            'thank_you_message' => 'nullable|string|max:500',
            'redirect_url' => 'nullable|url|max:500',
            'background_color' => 'nullable|string|max:7',
            'button_color' => 'nullable|string|max:7',
            'text_color' => 'nullable|string|max:7',
        ]);

        try {
            $data = $request->all();
            $data['fields'] = json_decode($request->fields, true);

            $form = $this->formService->createForm($this->organizationId(), $data);

            return redirect()->route('forms.show', $form)
                ->with('success', 'Form created successfully!');
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Show form details with embed codes
     */
    public function show(LeadForm $form): View
    {
        $this->authorizeForm($form);

        $form->loadCount('leads');

        return view('forms.show', compact('form'));
    }

    /**
     * Edit form
     */
    public function edit(LeadForm $form): View
    {
        $this->authorizeForm($form);

        $fieldTypes = $this->formService->getFieldTypes();

        return view('forms.edit', compact('form', 'fieldTypes'));
    }

    /**
     * Update form
     */
    public function update(Request $request, LeadForm $form): RedirectResponse
    {
        $this->authorizeForm($form);

        $request->validate([
            'name' => 'required|string|max:255',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'fields' => 'required|json',
            'submit_button_text' => 'nullable|string|max:100',
            'thank_you_message' => 'nullable|string|max:500',
            'redirect_url' => 'nullable|url|max:500',
            'background_color' => 'nullable|string|max:7',
            'button_color' => 'nullable|string|max:7',
            'text_color' => 'nullable|string|max:7',
        ]);

        $data = $request->all();
        $data['fields'] = json_decode($request->fields, true);

        $this->formService->updateForm($form, $data);

        return redirect()->route('forms.show', $form)
            ->with('success', 'Form updated!');
    }

    /**
     * Toggle form active status
     */
    public function toggleStatus(LeadForm $form): RedirectResponse
    {
        $this->authorizeForm($form);

        $form->update(['is_active' => !$form->is_active]);

        return back()->with('success', $form->is_active ? 'Form activated.' : 'Form deactivated.');
    }

    /**
     * Delete form
     */
    public function destroy(LeadForm $form): RedirectResponse
    {
        $this->authorizeForm($form);

        $form->delete();

        return redirect()->route('forms.index')
            ->with('success', 'Form deleted.');
    }

    protected function authorizeForm(LeadForm $form): void
    {
        if ($form->organization_id !== $this->organizationId()) {
            abort(403);
        }
    }
}