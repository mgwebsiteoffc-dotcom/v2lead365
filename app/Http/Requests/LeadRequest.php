<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255', 'min:2'],
            'phone' => ['nullable', 'string', 'max:15'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'string', Rule::in([
                'meta_ad', 'facebook_ad', 'instagram_ad',
                'entry_popup', 'exit_popup', 'floating_widget',
                'lead_form', 'manual', 'import', 'api', 'other', 'google_ad', 'magicbricks', 'justdial', 'whatsapp',
            ])],
            'pipeline_stage_id' => ['nullable', 'exists:pipeline_stages,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'priority' => ['nullable', Rule::in(['hot', 'warm', 'cold', 'normal'])],
            'deal_value' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
            'lost_reason' => ['nullable', 'string', 'max:255'],
            'next_follow_up_at' => ['nullable', 'date', 'after:now'],
            'custom_fields' => ['nullable', 'array'],
            'custom_fields.*' => ['nullable', 'string', 'max:2000'],
        ];

        // Require at least phone or email
        if ($this->isMethod('post')) {
            $rules['phone'][] = 'required_without:email';
            $rules['email'][] = 'required_without:phone';
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Lead name is required.',
            'phone.required_without' => 'Phone or email is required.',
            'email.required_without' => 'Email or phone is required.',
        ];
    }
}