<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\LeadForm;
use App\Services\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicFormController extends Controller
{
    public function __construct(
        protected LeadService $leadService
    ) {}

    /**
     * Show public form page
     */
    public function show(string $slug): View
    {
        $form = LeadForm::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return view('public.forms.show', compact('form'));
    }

     /**
     * Handle form submission
     */
    public function submit(Request $request, string $slug): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $form = LeadForm::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        // Build validation rules from form fields
        $rules = [];
        $customFieldsData = [];
        $leadData = [];

        foreach ($form->fields as $field) {
            $fieldRules = [];

            if ($field['required'] ?? false) {
                $fieldRules[] = 'required';
            } else {
                $fieldRules[] = 'nullable';
            }

            switch ($field['type']) {
                case 'email':
                    $fieldRules[] = 'email';
                    break;
                case 'phone':
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:15';
                    break;
                case 'number':
                    $fieldRules[] = 'numeric';
                    break;
                case 'date':
                    $fieldRules[] = 'date';
                    break;
                default:
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:2000';
                    break;
            }

            $rules[$field['name']] = $fieldRules;
        }

        $validated = $request->validate($rules);

        // Map standard fields
        $standardFields = ['name', 'phone', 'email', 'city', 'state'];
        foreach ($validated as $key => $value) {
            if (in_array($key, $standardFields)) {
                $leadData[$key] = $value;
            } else {
                $customFieldsData[$key] = $value;
            }
        }

        // Ensure we have a name
        if (empty($leadData['name'])) {
            $leadData['name'] = $leadData['email'] ?? $leadData['phone'] ?? 'Unknown';
        }

        $leadData['source'] = 'lead_form';
        $leadData['source_form_name'] = $form->name;
        $leadData['form_id'] = $form->id;
        $leadData['custom_fields'] = !empty($customFieldsData) ? $customFieldsData : null;

        // Capture tracking
        $leadData['ip_address'] = $request->ip();
        $leadData['user_agent'] = $request->userAgent();
        $leadData['fbclid'] = $request->input('fbclid') ?? $request->query('fbclid');
        $leadData['gclid'] = $request->input('gclid') ?? $request->query('gclid');
        $leadData['utm_source'] = $request->input('utm_source') ?? $request->query('utm_source');
        $leadData['utm_medium'] = $request->input('utm_medium') ?? $request->query('utm_medium');
        $leadData['utm_campaign'] = $request->input('utm_campaign') ?? $request->query('utm_campaign');
        $leadData['landing_page_url'] = $request->headers->get('referer');

        try {
            $lead = $this->leadService->createLead($form->organization_id, $leadData);
            $form->increment('submissions_count');

            // AJAX response
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => $form->thank_you_message ?? 'Thank you! We\'ll get back to you soon.',
                    'redirect_url' => $form->redirect_url,
                ])->header('Access-Control-Allow-Origin', '*');
            }

            // Normal form submit
            if ($form->redirect_url) {
                return redirect($form->redirect_url);
            }

            return back()->with('submitted', true)->with('thank_you', $form->thank_you_message);
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Something went wrong. Please try again.',
                ], 500)->header('Access-Control-Allow-Origin', '*');
            }

            return back()->withInput()->withErrors(['error' => 'Something went wrong.']);
        }
    }
}